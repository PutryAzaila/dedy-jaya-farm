<?php

use App\Http\Controllers\Api\V1\Dashboard\ReportController;
use App\Http\Controllers\Api\V1\Dashboard\StatsController;
use App\Http\Controllers\Api\V1\Dashboard\TodayController;
use Illuminate\Support\Facades\Route;

/*
| Dashboard summary, tasks and statistics.
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware(['auth:sanctum', 'throttle:api'])
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function (): void {
        Route::get('today', TodayController::class)->middleware('can:dashboard.view')->name('today');
        Route::get('stats', StatsController::class)->middleware('can:dashboard.view')->name('stats');
        Route::get('reports', ReportController::class)->middleware('can:dashboard.finance')->name('reports');
    });
