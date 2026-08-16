<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Mail\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class SendVerificationCodeOnRegistration
{
    private const CODE_TTL_MINUTES = 60;
    private const RESEND_COOLDOWN_SECONDS = 60;

    public function handle(UserRegistered $event): void
    {
        $user = $event->user;

        if ($user->hasVerifiedEmail()) {
            return;
        }

        EmailVerificationCode::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        EmailVerificationCode::create([
            'user_id'    => $user->id,
            'code'       => hash('sha256', $code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        Mail::to($user->email)->send(
            new VerificationCodeMail($user, $code, app()->getLocale())
        );

        Cache::put('otp-send:' . $user->id, true, self::RESEND_COOLDOWN_SECONDS);
    }
}