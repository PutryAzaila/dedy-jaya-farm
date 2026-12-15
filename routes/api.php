<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (/api/v1, route names "api.v1.*")
|--------------------------------------------------------------------------
|
| Each module owns one file in routes/api/v1. Dashboard endpoints use
| Sanctum SPA cookie auth (auth:sanctum); public endpoints use the
| "public-api" / "search" / "booking-requests" rate limiters.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    foreach (['public', 'search', 'auth', 'setup', 'dashboard', 'animals', 'records', 'bookings', 'qr', 'settings', 'rbac'] as $module) {
        require __DIR__."/api/v1/{$module}.php";
    }
});
