<?php

use App\Http\Controllers\Api\V1\Qr\AnimalQrTagController;
use App\Http\Controllers\Api\V1\Qr\QrTagAssignmentController;
use App\Http\Controllers\Api\V1\Qr\QrTagController;
use App\Http\Controllers\Api\V1\Qr\QrTagImageController;
use Illuminate\Support\Facades\Route;

/*
| QR tags: create, assign, release, SVG, scan statistics.
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::middleware('can:qr.manage')->prefix('qr-tags')->name('qr-tags.')->group(function (): void {
        Route::get('/', [QrTagController::class, 'index'])->name('index');
        Route::get('/stats', [QrTagController::class, 'stats'])->name('stats');
        Route::get('/animal-options', [QrTagController::class, 'animalOptions'])->name('animal-options');
        Route::post('/', [QrTagController::class, 'store'])->name('store');
        Route::post('/bulk', [QrTagController::class, 'bulkStore'])->name('bulk');
        Route::get('/{qrTag}', [QrTagController::class, 'show'])->whereNumber('qrTag')->name('show');
        Route::patch('/{qrTag}', [QrTagController::class, 'update'])->whereNumber('qrTag')->name('update');
        Route::delete('/{qrTag}', [QrTagController::class, 'destroy'])->whereNumber('qrTag')->name('destroy');
        Route::post('/{qrTag}/assign', [QrTagAssignmentController::class, 'store'])->whereNumber('qrTag')->name('assign');
        Route::post('/{qrTag}/release', [QrTagAssignmentController::class, 'destroy'])->whereNumber('qrTag')->name('release');
    });

    Route::prefix('animals/{animal}/qr-tag')->whereNumber('animal')->name('animals.qr-tag.')->group(function (): void {
        Route::get('/', [AnimalQrTagController::class, 'show'])->middleware('can:animals.view')->name('show');
        Route::post('/', [AnimalQrTagController::class, 'store'])->middleware('can:qr.manage')->name('store');
        Route::delete('/', [AnimalQrTagController::class, 'destroy'])->middleware('can:qr.manage')->name('destroy');
    });
});

/*
| QR images are not rate limited: the QR page shows one thumbnail per tag (cached server-side).
*/
Route::middleware(['auth:sanctum', 'can:qr.manage'])->prefix('qr-tags')->name('qr-tags.')->group(function (): void {
    Route::get('/{qrTag}/svg', [QrTagImageController::class, 'svg'])->whereNumber('qrTag')->name('svg');
    Route::get('/{qrTag}/png', [QrTagImageController::class, 'png'])->whereNumber('qrTag')->name('png');
});
