<?php

use App\Http\Controllers\Api\V1\Search\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Public search (throttle:search).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::middleware('throttle:search')->group(function (): void {
    Route::get('search', [SearchController::class, 'index'])->name('search');
    Route::get('search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');
});
