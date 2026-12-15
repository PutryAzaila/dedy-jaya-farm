<?php

use App\Http\Controllers\Web\Auth\LogoutController;
use App\Http\Controllers\Web\Auth\ResetPasswordPageController;
use Illuminate\Support\Facades\Route;

/*
| Login /dashboard/masuk (route "login"), logout POST /dashboard/keluar (route "logout"),
| password reset pages under /dashboard/lupa-sandi, profile page, and legacy redirects.
| All data goes through /api/v1 (routes/api/v1/auth.php).
*/

Route::redirect('/login', '/dashboard/masuk');
Route::redirect('/admin', '/dashboard/masuk');

Route::middleware('guest')->group(function (): void {
    Route::view('/dashboard/masuk', 'auth.login')->name('login');
    Route::view('/dashboard/lupa-sandi', 'auth.forgot-password')->name('password.request');
    Route::get('/dashboard/lupa-sandi/{token}', ResetPasswordPageController::class)->name('password.reset');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/dashboard/keluar', LogoutController::class)->name('logout');
    Route::view('/dashboard/profil', 'dashboard.profile')->name('dashboard.profile');
});
