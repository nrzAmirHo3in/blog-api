<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(rand(3, 7));
        $status = fake()->randomElement(PostStatus::cases());

        return [
            'user_id'      => User::factory(),
            'title'        => $title,
            'slug'         => Str::slug($title) . '-' . Str::lower(Str::random(5)),
            'content'      => fake()->paragraphs(rand(3, 8), true),
            'excerpt'      => fake()->optional(0.7)->text(300),
            'image'        => null,
            'status'       => $status,
            'published_at' => $status === PostStatus::Published
                ? fake()->dateTimeBetween('-3 months', 'now')
                : null,
        ];
    }

    /**
     * پست منتشرشده
     */
    public function published(): static
    {
        return $this->state(fn () => [
            'status'       => PostStatus::Published,
            'published_at' => fake()->dateTimeBetween('-3 months', 'now'),
        ]);
    }

    /**
     * پست پیش‌نویس
     */
    public function draft(): static
    {
        return $this->state(fn () => [
            'status'       => PostStatus::Draft,
            'published_at' => null,
        ]);
    }
}
