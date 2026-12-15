<?php

use App\Http\Controllers\Web\Setup\SetupPageController;
use Illuminate\Support\Facades\Route;

/*
| Setup wizard shell at /setup (404 once setup is complete).
*/

Route::get('/setup', SetupPageController::class)->name('setup');
