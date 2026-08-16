<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- کاربر اصلی تست ----------
        User::factory()->create([
            'name'              => 'Test User',
            'email'             => 'test@example.com',
            'password'          => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // ---------- کاربر تأیید نشده ----------
        User::factory()->unverified()->create([
            'name'     => 'Unverified User',
            'email'    => 'unverified@example.com',
            'password' => Hash::make('password'),
        ]);

        // ---------- کاربران تصادفی ----------
        User::factory()
            ->count(8)
            ->create();
    }
}
