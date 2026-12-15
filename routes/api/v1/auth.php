<?php

use App\Http\Controllers\Api\V1\Auth\CurrentUserController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use Illuminate\Support\Facades\Route;

/*
| Authentication: login/logout (Sanctum SPA session), current user, profile, password change/reset.
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::post('auth/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('auth.login');
Route::post('auth/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset')->name('auth.password.email');
Route::post('auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('auth.password.reset');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::post('auth/logout', [SessionController::class, 'destroy'])->name('auth.logout');
    Route::get('me', [CurrentUserController::class, 'show'])->name('me');
    Route::put('me/profile', [CurrentUserController::class, 'updateProfile'])->name('me.profile');
    Route::put('me/password', [CurrentUserController::class, 'updatePassword'])->name('me.password');
});
