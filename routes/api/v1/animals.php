<?php

use App\Http\Controllers\Api\V1\Animals\AnimalArchiveController;
use App\Http\Controllers\Api\V1\Animals\AnimalController;
use App\Http\Controllers\Api\V1\Animals\AnimalPhotoController;
use App\Http\Controllers\Api\V1\Animals\AnimalTrashController;
use App\Http\Controllers\Api\V1\Animals\AnimalVisibilityController;
use App\Http\Controllers\Api\V1\Animals\BreedController;
use Illuminate\Support\Facades\Route;

/*
| Dashboard animal CRUD, archive/restore, photos, status transitions.
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::get('breeds', [BreedController::class, 'index'])->name('breeds.index');
    Route::post('breeds', [BreedController::class, 'store'])->name('breeds.store');

    Route::get('animals/trash', [AnimalTrashController::class, 'index'])->name('animals.trash');
    Route::post('animals/{animal}/restore', [AnimalTrashController::class, 'restore'])
        ->withTrashed()
        ->whereNumber('animal')
        ->name('animals.restore');

    Route::apiResource('animals', AnimalController::class)->whereNumber('animal');

    Route::prefix('animals/{animal}')->whereNumber('animal')->name('animals.')->group(function (): void {
        Route::post('archive', [AnimalArchiveController::class, 'store'])->name('archive');
        Route::post('unarchive', [AnimalArchiveController::class, 'destroy'])->name('unarchive');
        Route::patch('publish', [AnimalVisibilityController::class, 'publish'])->name('publish');
        Route::patch('qurban', [AnimalVisibilityController::class, 'qurban'])->name('qurban');

        Route::get('photos', [AnimalPhotoController::class, 'index'])->name('photos.index');
        Route::post('photos', [AnimalPhotoController::class, 'store'])->name('photos.store');
        Route::patch('photos/order', [AnimalPhotoController::class, 'reorder'])->name('photos.order');

        Route::scopeBindings()->whereNumber('photo')->group(function (): void {
            Route::patch('photos/{photo}/cover', [AnimalPhotoController::class, 'cover'])->name('photos.cover');
            Route::delete('photos/{photo}', [AnimalPhotoController::class, 'destroy'])->name('photos.destroy');
        });
    });
});
