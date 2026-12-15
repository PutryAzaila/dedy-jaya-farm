<?php

namespace App\Http\Controllers\Web\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\LlmsTxtService;
use App\Services\Seo\RobotsTxtService;
use App\Services\Seo\SitemapService;
use Illuminate\Http\Response;

/**
 * Dynamic robots.txt, XML sitemaps and llms.txt files.
 */
class SeoFileController extends Controller
{
    private const string XML = 'application/xml; charset=UTF-8';

    private const string TEXT = 'text/plain; charset=UTF-8';

    public function robots(RobotsTxtService $robots): Response
    {
        return $this->file($robots->render(app()->isProduction()), self::TEXT);
    }

    public function sitemapIndex(SitemapService $sitemaps): Response
    {
        return $this->file($sitemaps->index(), self::XML);
    }

    public function sitemapPages(SitemapService $sitemaps): Response
    {
        return $this->file($sitemaps->pages(), self::XML);
    }

    public function sitemapAnimals(SitemapService $sitemaps): Response
    {
        return $this->file($sitemaps->animals(), self::XML);
    }

    public function llms(LlmsTxtService $llms): Response
    {
        return $this->file($llms->summary(), self::TEXT);
    }

    public function llmsFull(LlmsTxtService $llms): Response
    {
        return $this->file($llms->full(), self::TEXT);
    }

    private function file(string $content, string $type): Response
    {
        return response($content, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
