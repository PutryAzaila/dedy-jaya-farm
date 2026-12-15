<?php

use App\Http\Controllers\Api\V1\Settings\FeaturedAnimalController;
use App\Http\Controllers\Api\V1\Settings\SettingsController;
use App\Http\Controllers\Api\V1\Settings\SettingsLogoController;
use Illuminate\Support\Facades\Route;

/*
| Site settings for the dashboard (settings.manage). Public settings live in the
| public module (GET /api/v1/public/settings).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware(['auth:sanctum', 'throttle:api', 'can:settings.manage'])
    ->prefix('settings')
    ->name('settings.')
    ->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::get('featured-animals', FeaturedAnimalController::class)->name('featured-animals');
        Route::post('logo', [SettingsLogoController::class, 'store'])->name('logo.store');
        Route::delete('logo', [SettingsLogoController::class, 'destroy'])->name('logo.destroy');
        Route::put('{group}', [SettingsController::class, 'update'])->name('update');
    });
