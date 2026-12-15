<?php

use Illuminate\Support\Facades\Route;

/*
| /dashboard home "Hari ini" and /dashboard/laporan (dashboard module). Shells only:
| data comes from /api/v1/dashboard/*. /dashboard/profil belongs to the auth module.
*/

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::view('/', 'dashboard.home')->name('home');
    Route::view('laporan', 'dashboard.reports')->middleware('can:dashboard.finance')->name('reports');
});
