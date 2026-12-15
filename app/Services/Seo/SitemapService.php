<?php

namespace App\Services\Seo;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Repositories\Contracts\PublicCatalogRepository;
use App\Services\Public\PhotoPresenter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * XML sitemaps: an index, the public pages, and every publicly visible animal
 * (available, booked, sold) with image tags and an accurate lastmod.
 */
class SitemapService
{
    public function __construct(
        private readonly PublicCatalogRepository $catalog,
        private readonly PhotoPresenter $photos,
    ) {}

    public function index(): string
    {
        $lastmod = $this->catalog->latestChange()?->toAtomString();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach (['/sitemaps/pages.xml', '/sitemaps/animals.xml'] as $path) {
            $xml .= '  <sitemap><loc>'.$this->escape(url($path)).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '')."</sitemap>\n";
        }

        return $xml.'</sitemapindex>'."\n";
    }

    public function pages(): string
    {
        return Cache::flexible(SeoCache::SITEMAP_PAGES, SeoCache::TTL, function (): string {
            $lastmod = $this->catalog->latestChange()?->toAtomString();
            $xml = $this->urlsetOpen(false);

            foreach (['/', '/katalog', '/sapi', '/kambing', '/terjual'] as $path) {
                $xml .= '  <url><loc>'.$this->escape(url($path)).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '')."</url>\n";
            }

            return $xml.'</urlset>'."\n";
        });
    }

    public function animals(): string
    {
        return Cache::flexible(SeoCache::SITEMAP_ANIMALS, SeoCache::TTL, function (): string {
            $xml = $this->urlsetOpen(true);

            foreach ($this->catalog->sitemapAnimals() as $animal) {
                $xml .= $this->animalEntry($animal);
            }

            return $xml.'</urlset>'."\n";
        });
    }

    private function animalEntry(Animal $animal): string
    {
        $lastmod = collect([
            $animal->updated_at,
            $animal->getAttribute('weight_records_max_updated_at'),
            $animal->getAttribute('health_records_max_updated_at'),
        ])->filter()->map(fn (mixed $value): Carbon => Carbon::parse($value))->max();

        $entry = '  <url><loc>'.$this->escape($animal->public_url).'</loc>';

        if ($lastmod !== null) {
            $entry .= '<lastmod>'.$lastmod->toAtomString().'</lastmod>';
        }

        foreach ($this->photos->ready($animal->photos) as $photo) {
            /** @var AnimalPhoto $photo */
            $image = $this->photos->full($photo, $animal->display_name);
            $entry .= '<image:image><image:loc>'.$this->escape($image['url']).'</image:loc></image:image>';
        }

        return $entry."</url>\n";
    }

    private function urlsetOpen(bool $withImages): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
            .($withImages ? ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' : '')
            .">\n";
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
