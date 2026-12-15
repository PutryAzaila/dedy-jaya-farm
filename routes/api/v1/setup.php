<?php

use App\Http\Controllers\Api\V1\Setup\SetupController;
use Illuminate\Support\Facades\Route;

/*
| Setup wizard API (reachable before setup is complete).
|
| Loaded inside the /api/v1 prefix group with route name prefix "api.v1.".
*/

Route::get('setup', [SetupController::class, 'show'])->middleware('throttle:public-api')->name('setup.show');
Route::post('setup', [SetupController::class, 'store'])->middleware('throttle:login')->name('setup.store');
