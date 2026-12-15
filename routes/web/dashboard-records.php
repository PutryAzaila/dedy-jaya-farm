<?php

use App\Http\Controllers\Web\Records\RecordPageController;
use Illuminate\Support\Facades\Route;

/*
| /dashboard/kesehatan overview, /dashboard/catat/timbang, /dashboard/catat/kesehatan (records module).
*/

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->controller(RecordPageController::class)->group(function (): void {
    Route::get('kesehatan', 'healthOverview')->middleware('can:health.manage')->name('health.index');
    Route::get('catat/timbang', 'weigh')->middleware('can:weights.manage')->name('records.weigh');
    Route::get('catat/kesehatan', 'health')->middleware('can:health.manage')->name('records.health');
});
