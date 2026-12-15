<?php

use App\Http\Controllers\Web\Public\AnimalPageController;
use App\Http\Controllers\Web\Public\CatalogController;
use App\Http\Controllers\Web\Public\HomeController;
use App\Http\Controllers\Web\Public\SoldGalleryController;
use Illuminate\Support\Facades\Route;

/*
| Public pages (PUBLIC-SEO module): home, catalogs (/katalog, /sapi, /kambing), animal pages
| (/sapi/{slug}, /kambing/{slug}) and the sold gallery (/terjual). /cari is SEARCH's, /q/{code} is QR's.
| Loaded last, so the {species} patterns never shadow other modules' routes.
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/terjual', SoldGalleryController::class)->name('sold.index');
Route::get('/{species}', [CatalogController::class, 'species'])->whereIn('species', ['sapi', 'kambing'])->name('catalog.species');
Route::get('/{species}/{slug}', AnimalPageController::class)
    ->whereIn('species', ['sapi', 'kambing'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('animals.show');

/*
| Local-only design system style guide (never registered outside APP_ENV=local).
*/
if (app()->isLocal()) {
    Route::view('/dev/styleguide', 'dev.styleguide')->name('dev.styleguide');
}
