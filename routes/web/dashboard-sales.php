<?php

use App\Http\Controllers\Web\Sales\SalesPageController;
use Illuminate\Support\Facades\Route;

/*
| /dashboard/penjualan bookings, booking requests, sales (bookings module).
*/

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::get('penjualan', SalesPageController::class)->name('sales.index');
});
