<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use Illuminate\Support\Facades\Log;

class LogUserRegistration
{
    public function handle(UserRegistered $event): void
    {
        Log::info('User registered', [
            'user_id' => $event->user->id,
            'email'   => $event->user->email,
            'name'    => $event->user->name,
            'ip'      => request()->ip(),
        ]);
    }
}