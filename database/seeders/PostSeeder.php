<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        // اگر کاربری وجود ندارد، ابتدا یک کاربر بساز
        if ($users->isEmpty()) {
            $users = collect([User::factory()->create()]);
        }

        foreach ($users as $user) {
            // ۳ تا ۶ پست منتشرشده برای هر کاربر
            Post::factory()
                ->count(rand(3, 6))
                ->published()
                ->for($user)
                ->create();

            // ۱ تا ۳ پیش‌نویس برای هر کاربر
            Post::factory()
                ->count(rand(1, 3))
                ->draft()
                ->for($user)
                ->create();
        }
    }
}
