<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Http\Requests\Post\ListPostsRequest;

class PostController extends Controller
{

    /**
     * GET /api/v1/posts?page=1&search=laravel — لیست عمومی + جستجو
     */
    public function index(ListPostsRequest $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->validated('search', ''));
        $perPage = (int) $request->validated('per_page', 15);

        $posts = $search !== ''
            ? Post::search($search)
                ->query(fn($query) => $query->published()->with('user')->latest('published_at'))
                ->paginate($perPage)
            : Post::query()
                ->published()
                ->with('user')
                ->latest('published_at')
                ->paginate($perPage);

        return PostResource::collection($posts);
    }

    /**
     * GET /api/v1/posts/{post:slug} — نمایش عمومی یک پست با اسلاگ
     */
    public function show(Request $request, Post $post): JsonResponse|PostResource
    {
        // پست پیش‌نویس نباید عمومی دیده شود
        if ($post->isDraft()) {
            return (new MessageResource(__('messages.post_not_found')))
                ->response()
                ->setStatusCode(404);
        }

        $post->load('user');

        return new PostResource($post);
    }

    /**
     * GET /api/v1/posts/me — پست‌های خود کاربر (همان index قبلی)
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $posts = $request->user()
            ->posts()
            ->latest()
            ->paginate(15);

        return PostResource::collection($posts);
    }

    /**
     * GET /api/v1/posts/published — پست‌های منتشرشده کاربر
     */
    public function published(Request $request): AnonymousResourceCollection
    {
        $posts = $request->user()
            ->posts()
            ->published()
            ->latest('published_at')
            ->paginate(15);

        return PostResource::collection($posts);
    }

    /**
     * GET /api/v1/posts/draft — پیش‌نویس‌های کاربر
     */
    public function drafts(Request $request): AnonymousResourceCollection
    {
        $posts = $request->user()
            ->posts()
            ->draft()
            ->latest()
            ->paginate(15);

        return PostResource::collection($posts);
    }

    /**
     * POST /api/v1/posts — ایجاد پست جدید
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = isset($data['status'])
            ? PostStatus::from($data['status'])
            : PostStatus::Draft;

        $post = new Post([
            'title' => $data['title'],
            'slug' => $this->generateUniqueSlug($data['title']),
            'content' => $data['content'],
            'excerpt' => $data['excerpt'] ?? null,
            'status' => $status,
        ]);

        if ($status === PostStatus::Published) {
            $post->published_at = now();
        }

        if ($request->hasFile('image')) {
            $post->image = $request->file('image')->store('posts', 'public');
        }

        $request->user()->posts()->save($post);

        return (new PostResource($post))
            ->additional(['message' => __('messages.post_created')])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/v1/posts/{post} — ویرایش پست
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $data = $request->validated();

        if (isset($data['title'])) {
            $post->title = $data['title'];
            $post->slug = $this->generateUniqueSlug($data['title'], $post->id);
        }

        if (isset($data['content'])) {
            $post->content = $data['content'];
        }

        if (array_key_exists('excerpt', $data)) {
            $post->excerpt = $data['excerpt'];
        }

        // آپلود تصویر جدید (جایگزین تصویر قبلی می‌شود)
        if ($request->hasFile('image')) {
            if ($post->image) {
                Storage::disk('public')->delete($post->image);
            }
            $post->image = $request->file('image')->store('posts', 'public');
        }

        // حذف تصویر با پرچم remove_image
        if (($data['remove_image'] ?? false) && $post->image) {
            Storage::disk('public')->delete($post->image);
            $post->image = null;
        }

        $post->save();

        return (new PostResource($post))
            ->additional(['message' => __('messages.post_updated')])
            ->response();
    }

    /**
     * DELETE /api/v1/posts/{post} — حذف پست
     */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }

        $post->delete();

        return (new MessageResource(__('messages.post_deleted')))->response();
    }

    /**
     * POST /api/v1/posts/{post}/publish — انتشار پست
     */
    public function publish(Request $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        if ($post->isPublished()) {
            return (new MessageResource(__('messages.post_already_published')))
                ->response()
                ->setStatusCode(409);
        }

        $post->markAsPublished();

        return (new PostResource($post))
            ->additional(['message' => __('messages.post_published')])
            ->response();
    }

    /**
     * POST /api/v1/posts/{post}/draft — برگرداندن به پیش‌نویس
     */
    public function unpublish(Request $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        if ($post->isDraft()) {
            return (new MessageResource(__('messages.post_already_draft')))
                ->response()
                ->setStatusCode(409);
        }

        $post->markAsDraft();

        return (new PostResource($post))
            ->additional(['message' => __('messages.post_unpublished')])
            ->response();
    }

    /**
     * ساخت slug یکتا (سازگار با عناوین فارسی — اگر slug خالی شد، fallback دارد)
     */
    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);

        if ($base === '' || in_array($base, ['me', 'published', 'draft'], true)) {
            $base = ($base === '' ? 'post' : $base) . '-' . Str::lower(Str::random(6));
        }

        $slug = $base;
        $suffix = 2;

        while (
            Post::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
