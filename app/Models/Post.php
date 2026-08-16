<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

class Post extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'content',
        'excerpt',
        'image',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /* ---------------- Relations ---------------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ---------------- Scopes ---------------- */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Published);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Draft);
    }

    /* ---------------- Helpers ---------------- */

    public function isPublished(): bool
    {
        return $this->status === PostStatus::Published;
    }

    public function isDraft(): bool
    {
        return $this->status === PostStatus::Draft;
    }

    public function markAsPublished(): void
    {
        $this->forceFill([
            'status' => PostStatus::Published,
            'published_at' => $this->published_at ?? now(), // تاریخ اولین انتشار حفظ می‌شود
        ])->save();
    }

    public function markAsDraft(): void
    {
        $this->forceFill([
            'status' => PostStatus::Draft,
            'published_at' => null,
        ])->save();
    }

    public function shouldBeSearchable(): bool
    {
        return $this->isPublished();
    }

    /**
     * فیلدهایی که جستجو روی آن‌ها انجام می‌شود
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt ?? '',
            'content' => $this->content,
        ];
    }
}
