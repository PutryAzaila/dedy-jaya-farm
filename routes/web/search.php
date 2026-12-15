<?php

use App\Http\Controllers\Web\Search\SearchPageController;
use App\Providers\SearchServiceProvider;
use Illuminate\Support\Facades\Route;

/*
| /cari search results page (search module). Server-renders the first page for sharing and
| crawlers (results are noindex); "Muat lagi" and typeahead use /api/v1/search.
*/

Route::get('/cari', SearchPageController::class)
    ->middleware('throttle:'.SearchServiceProvider::PAGE_RATE_LIMITER)
    ->name('search');
