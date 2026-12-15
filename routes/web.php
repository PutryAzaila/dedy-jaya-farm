<?php

use App\Http\Controllers\Web\Animals\AnimalPageController as DashboardAnimalPageController;
use App\Http\Controllers\Web\Auth\LogoutController;
use App\Http\Controllers\Web\Auth\ResetPasswordPageController;
use App\Http\Controllers\Web\Public\AnimalPageController;
use App\Http\Controllers\Web\Public\CatalogController;
use App\Http\Controllers\Web\Public\HomeController;
use App\Http\Controllers\Web\Public\SoldGalleryController;
use App\Http\Controllers\Web\Qr\QrDashboardController;
use App\Http\Controllers\Web\Qr\QrResolveController;
use App\Http\Controllers\Web\Records\RecordPageController;
use App\Http\Controllers\Web\Sales\SalesPageController;
use App\Http\Controllers\Web\Search\SearchPageController;
use App\Http\Controllers\Web\Seo\SeoFileController;
use App\Http\Controllers\Web\Setup\SetupPageController;
use App\Providers\SearchServiceProvider;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Web routes only render Blade shells, SEO files, the QR resolver and print
| pages: every dashboard read/write goes through /api/v1 (routes/api.php).
| Fixed paths come first so the public {species} patterns never shadow them.
|
*/

/*
| SEO files: robots.txt, sitemaps and llms.txt.
*/
Route::controller(SeoFileController::class)->name('seo.')->group(function (): void {
    Route::get('robots.txt', 'robots')->name('robots');
    Route::get('sitemap.xml', 'sitemapIndex')->name('sitemap');
    Route::get('sitemaps/pages.xml', 'sitemapPages')->name('sitemap.pages');
    Route::get('sitemaps/animals.xml', 'sitemapAnimals')->name('sitemap.animals');
    Route::get('llms.txt', 'llms')->name('llms');
    Route::get('llms-full.txt', 'llmsFull')->name('llms-full');
});

/*
| QR resolver /q/{code}: case-insensitive codes, rate limited per IP so scripted
| code guessing cannot flood qr_scans.
*/
Route::get('q/{code}', QrResolveController::class)
    ->where('code', '[A-Za-z0-9-]{1,20}')
    ->middleware('throttle:public-api')
    ->name('qr.resolve');

/*
| Setup wizard shell (404 once setup is complete).
*/
Route::get('setup', SetupPageController::class)->name('setup');

/*
| Authentication pages and legacy login redirects.
*/
Route::redirect('login', '/dashboard/masuk');
Route::redirect('admin', '/dashboard/masuk');

Route::middleware('guest')->prefix('dashboard')->group(function (): void {
    Route::view('masuk', 'auth.login')->name('login');
    Route::view('lupa-sandi', 'auth.forgot-password')->name('password.request');
    Route::get('lupa-sandi/{token}', ResetPasswordPageController::class)->name('password.reset');
});

/*
| Dashboard shells (/dashboard/*). Data comes from /api/v1.
*/
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::view('/', 'dashboard.home')->name('home');
    Route::view('laporan', 'dashboard.reports')->middleware('can:dashboard.finance')->name('reports');
    Route::view('profil', 'dashboard.profile')->name('profile');

    Route::controller(DashboardAnimalPageController::class)->prefix('ternak')->name('animals.')->group(function (): void {
        Route::get('/', 'index')->middleware('can:animals.view')->name('index');
        Route::get('baru', 'create')->middleware('can:animals.create')->name('create');
        Route::get('sampah', 'trash')->middleware('can:animals.delete')->name('trash');
        Route::get('{animal}', 'show')->whereNumber('animal')->middleware('can:animals.view')->name('show');
        Route::get('{animal}/ubah', 'edit')->whereNumber('animal')->middleware('can:animals.update')->name('edit');
    });

    Route::controller(RecordPageController::class)->group(function (): void {
        Route::get('kesehatan', 'healthOverview')->middleware('can:health.manage')->name('health.index');
        Route::get('catat/timbang', 'weigh')->middleware('can:weights.manage')->name('records.weigh');
        Route::get('catat/kesehatan', 'health')->middleware('can:health.manage')->name('records.health');
    });

    Route::get('penjualan', SalesPageController::class)->name('sales.index');

    Route::controller(QrDashboardController::class)->prefix('qr')->name('qr.')->middleware('can:qr.manage')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('cetak', 'print')->name('print');
    });

    Route::view('pengaturan', 'dashboard.settings.index')->middleware('can:settings.manage')->name('settings');
    Route::view('pengguna', 'dashboard.rbac.users')->middleware('can:users.manage')->name('users.index');
    Route::view('peran', 'dashboard.rbac.roles')->middleware('can:roles.manage')->name('roles.index');
});

Route::post('dashboard/keluar', LogoutController::class)->middleware('auth')->name('logout');

/*
| Search results page: server-renders the first page (results are noindex);
| "Muat lagi" and typeahead use /api/v1/search.
*/
Route::get('cari', SearchPageController::class)
    ->middleware('throttle:'.SearchServiceProvider::PAGE_RATE_LIMITER)
    ->name('search');

/*
| Public pages: home, catalogs, sold gallery and animal pages.
*/
Route::get('/', HomeController::class)->name('home');
Route::get('katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('terjual', SoldGalleryController::class)->name('sold.index');

Route::whereIn('species', ['sapi', 'kambing'])->group(function (): void {
    Route::get('{species}', [CatalogController::class, 'species'])->name('catalog.species');
    Route::get('{species}/{slug}', AnimalPageController::class)->where('slug', '[A-Za-z0-9-]+')->name('animals.show');
});

/*
| Local-only design system style guide.
*/
if (app()->isLocal()) {
    Route::view('dev/styleguide', 'dev.styleguide')->name('dev.styleguide');
}
