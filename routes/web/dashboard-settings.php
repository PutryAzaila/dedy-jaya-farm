<?php

use Illuminate\Support\Facades\Route;

/*
| /dashboard/pengaturan (settings module). Shell only: data via /api/v1/settings.
*/

Route::middleware(['auth', 'can:settings.manage'])->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::view('pengaturan', 'dashboard.settings.index')->name('settings');
});
