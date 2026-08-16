<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Auth routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // ---------- Public Posts ----------
    Route::prefix('posts')->group(function () {
        Route::get('/', [PostController::class, 'index']);            // ?page=1&search=laravel
        Route::get('/{post:slug}', [PostController::class, 'show']);  // نمایش با اسلاگ
    });

    // ---------- Private Routes ----------
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile/email', [AuthController::class, 'updateEmail']);

        // Email verification
        Route::prefix('email-verification')->group(function () {
            Route::post('/send', [EmailVerificationController::class, 'sendCode']);
            Route::post('/verify', [EmailVerificationController::class, 'verify']);
        });

        // ---------- My Posts ----------
        Route::prefix('posts')->group(function () {
            Route::get('/me', [PostController::class, 'mine']);
            Route::get('/published', [PostController::class, 'published']);
            Route::get('/draft', [PostController::class, 'drafts']);

            Route::post('/', [PostController::class, 'store']);
            Route::put('/{post}', [PostController::class, 'update']);
            Route::delete('/{post}', [PostController::class, 'destroy']);
            Route::post('/{post}/publish', [PostController::class, 'publish']);
            Route::post('/{post}/draft', [PostController::class, 'unpublish']);
        });
    });
});
