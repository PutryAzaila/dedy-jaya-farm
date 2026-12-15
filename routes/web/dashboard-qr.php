<?php

use App\Http\Controllers\Web\Qr\QrDashboardController;
use Illuminate\Support\Facades\Route;

/*
| /dashboard/qr, /dashboard/qr/cetak print page (QR module).
*/

Route::middleware(['auth', 'can:qr.manage'])
    ->prefix('dashboard/qr')
    ->name('dashboard.qr.')
    ->controller(QrDashboardController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/cetak', 'print')->name('print');
    });
