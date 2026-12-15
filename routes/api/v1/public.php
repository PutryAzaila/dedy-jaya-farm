<?php

use App\Http\Controllers\Api\V1\Public\PublicAnimalController;
use App\Http\Controllers\Api\V1\Public\PublicBreedController;
use App\Http\Controllers\Api\V1\Public\PublicSettingsController;
use Illuminate\Support\Facades\Route;

/*
| Public catalog, animal detail, breeds and settings (throttle:public-api, no auth).
| Public booking requests (POST /booking-requests) live in bookings.php (BOOKINGS module).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::prefix('public')->name('public.')->middleware('throttle:public-api')->group(function (): void {
    Route::get('animals', [PublicAnimalController::class, 'index'])->name('animals.index');
    Route::get('animals/{slug}', [PublicAnimalController::class, 'show'])->name('animals.show');
    Route::get('animals/{slug}/weights', [PublicAnimalController::class, 'weights'])->name('animals.weights');
    Route::get('animals/{slug}/health', [PublicAnimalController::class, 'health'])->name('animals.health');
    Route::get('breeds', [PublicBreedController::class, 'index'])->name('breeds.index');
    Route::get('settings', PublicSettingsController::class)->name('settings.show');
});
