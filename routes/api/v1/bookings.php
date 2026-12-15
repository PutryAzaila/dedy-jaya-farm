<?php

use App\Http\Controllers\Api\V1\Sales\BookingController;
use App\Http\Controllers\Api\V1\Sales\BookingRequestController;
use App\Http\Controllers\Api\V1\Sales\SaleController;
use App\Http\Controllers\Api\V1\Sales\SaleCorrectionController;
use App\Http\Controllers\Api\V1\Sales\SalesLookupController;
use App\Http\Controllers\Api\V1\Sales\SalesOverviewController;
use Illuminate\Support\Facades\Route;

/*
| Bookings, booking requests (public submit + staff side) and sales incl. corrections.
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
| Permissions are checked in the FormRequests (bookings.manage, sales.manage, sales.correct).
*/

Route::post('booking-requests', [BookingRequestController::class, 'submit'])
    ->middleware('throttle:booking-requests')
    ->name('booking-requests.store');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::get('sales-overview', [SalesOverviewController::class, 'overview'])->name('sales-overview');
    Route::get('animals/{animal}/commerce', [SalesOverviewController::class, 'animal'])->name('animals.commerce');

    Route::get('booking-requests', [BookingRequestController::class, 'index'])->name('booking-requests.index');
    Route::post('booking-requests/{bookingRequest}/confirm', [BookingRequestController::class, 'confirm'])->name('booking-requests.confirm');
    Route::post('booking-requests/{bookingRequest}/reject', [BookingRequestController::class, 'reject'])->name('booking-requests.reject');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('animals/{animal}/bookings', [BookingController::class, 'store'])->name('animals.bookings.store');
    Route::patch('bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('sales/buyers', [SalesLookupController::class, 'buyers'])->name('sales.buyers');
    Route::get('sales/animal-options', [SalesLookupController::class, 'animals'])->name('sales.animal-options');
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
    Route::post('animals/{animal}/sale', [SaleController::class, 'store'])->name('animals.sale.store');
    Route::post('sales/{sale}/correction', [SaleCorrectionController::class, 'store'])->name('sales.correction.store');
    Route::get('sale-corrections', [SaleCorrectionController::class, 'index'])->name('sale-corrections.index');
});
