<?php

use App\Enums\PermissionKey;
use App\Http\Controllers\Web\Animals\AnimalPageController as DashboardAnimalPageController;
use App\Http\Controllers\Web\Auth\LogoutController;
use App\Http\Controllers\Web\Public\AnimalPageController;
use App\Http\Controllers\Web\Public\CatalogController;
use App\Http\Controllers\Web\Public\ContactPageController;
use App\Http\Controllers\Web\Public\HomeController;
use App\Http\Controllers\Web\Public\LegacyCatalogRedirectController;
use App\Http\Controllers\Web\Public\LowercasePathRedirectController;
use App\Http\Controllers\Web\Public\SoldGalleryController;
use App\Http\Controllers\Web\Qr\QrDashboardController;
use App\Http\Controllers\Web\Qr\QrResolveController;
use App\Http\Controllers\Web\Records\RecordPageController;
use App\Http\Controllers\Web\Sales\SalesPageController;
use App\Http\Controllers\Web\Seo\SeoFileController;
use App\Http\Controllers\Web\Setup\SetupPageController;
use App\Http\Middleware\AuthorizeAny;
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
| SEO files: robots.txt, sitemaps and llms.txt. Stateless (no session or cookies) so the
| public Cache-Control lets proxies and CDNs cache them.
*/
Route::controller(SeoFileController::class)->name('seo.')->withoutMiddleware(SeoFileController::STATEFUL_MIDDLEWARE)->group(function (): void {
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

Route::view('dashboard/masuk', 'pages.auth.login')->middleware('guest')->name('login');

/*
| Dashboard shells (/dashboard/*). Data comes from /api/v1. Every page names the
| permission it needs; the same keys hide menus and buttons in the views.
*/
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::view('/', 'pages.dashboard.home')->can(PermissionKey::HomeView)->name('home');
    Route::view('profil', 'pages.dashboard.profile')->can(PermissionKey::ProfileView)->name('profile');
    Route::view('laporan', 'pages.dashboard.reports')->can(PermissionKey::ReportsView)->name('reports');

    Route::controller(DashboardAnimalPageController::class)->prefix('ternak')->name('animals.')->group(function (): void {
        Route::get('/', 'index')->can(PermissionKey::AnimalsView)->name('index');
        Route::get('baru', 'create')->can(PermissionKey::AnimalsCreate)->name('create');
        Route::get('sampah', 'trash')->can(PermissionKey::AnimalsRestore)->name('trash');
        Route::get('{animal}', 'show')->whereNumber('animal')->can(PermissionKey::AnimalsView)->name('show');
        Route::get('{animal}/ubah', 'edit')->whereNumber('animal')->can(PermissionKey::AnimalsUpdate)->name('edit');
    });

    Route::view('ras', 'pages.dashboard.breeds.index')->can(PermissionKey::BreedsView)->name('breeds.index');

    Route::controller(RecordPageController::class)->group(function (): void {
        Route::get('kesehatan', 'healthOverview')->can(PermissionKey::HealthView)->name('health.index');
        Route::get('catat/timbang', 'weigh')->can(PermissionKey::WeightsCreate)->name('records.weigh');
        Route::get('catat/kesehatan', 'health')->can(PermissionKey::HealthCreate)->name('records.health');
    });

    Route::get('penjualan', SalesPageController::class)
        ->middleware(AuthorizeAny::using(...PermissionKey::salesArea()))
        ->name('sales.index');

    Route::controller(QrDashboardController::class)->prefix('qr')->name('qr.')->group(function (): void {
        Route::get('/', 'index')->can(PermissionKey::QrView)->name('index');
        Route::get('cetak', 'print')->can(PermissionKey::QrPrint)->name('print');
    });

    Route::view('pengaturan', 'pages.dashboard.settings.index')->can(PermissionKey::SettingsView)->name('settings');
    Route::view('pengguna', 'pages.dashboard.rbac.users')->can(PermissionKey::UsersView)->name('users.index');
    Route::view('peran', 'pages.dashboard.rbac.roles')->can(PermissionKey::RolesView)->name('roles.index');
});

Route::post('dashboard/keluar', LogoutController::class)->middleware('auth')->name('logout');

/*
| Old /katalog and /cari pages redirect to the species catalogs (/cari picks the species from
| the words). The no-JS hero search form still submits to /cari.
*/
Route::controller(LegacyCatalogRedirectController::class)->group(function (): void {
    Route::get('katalog', 'catalog')->name('catalog.index');
    Route::get('cari', 'search')->middleware('throttle:'.SearchServiceProvider::PAGE_RATE_LIMITER)->name('search');
});

/*
| Public pages: home, contact, sold gallery, species catalogs (smart search + filters; the
| search runs on the server, hence the rate limit) and animal pages.
*/
Route::get('/', HomeController::class)->name('home');
Route::get('kontak', ContactPageController::class)->name('contact');
Route::get('terjual', SoldGalleryController::class)->name('sold.index');

Route::whereIn('species', ['sapi', 'kambing'])->group(function (): void {
    Route::get('{species}', CatalogController::class)->middleware('throttle:'.SearchServiceProvider::PAGE_RATE_LIMITER)->name('catalog.species');
    Route::get('{species}/{slug}', AnimalPageController::class)->where('slug', '[A-Za-z0-9-]+')->name('animals.show');
});

/*
| Mixed-case public paths (/Sapi, /KAMBING, /Kontak/...) 301 to the lowercase path. Last of the
| public routes, so it only sees paths the lowercase routes above did not match.
*/
Route::get('{path}', LowercasePathRedirectController::class)->where('path', LowercasePathRedirectController::PATH_PATTERN)->name('public.lowercase');

/*
| Local-only design system style guide.
*/
if (app()->isLocal()) {
    Route::view('dev/styleguide', 'pages.dev.styleguide')->name('dev.styleguide');
}
