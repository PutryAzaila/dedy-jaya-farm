<?php

use App\Http\Controllers\Web\Seo\SeoFileController;
use Illuminate\Support\Facades\Route;

/*
| robots.txt, sitemap.xml, sitemaps/*.xml, llms.txt, llms-full.txt (PUBLIC-SEO module).
*/

Route::controller(SeoFileController::class)->name('seo.')->group(function (): void {
    Route::get('robots.txt', 'robots')->name('robots');
    Route::get('sitemap.xml', 'sitemapIndex')->name('sitemap');
    Route::get('sitemaps/pages.xml', 'sitemapPages')->name('sitemap.pages');
    Route::get('sitemaps/animals.xml', 'sitemapAnimals')->name('sitemap.animals');
    Route::get('llms.txt', 'llms')->name('llms');
    Route::get('llms-full.txt', 'llmsFull')->name('llms-full');
});
