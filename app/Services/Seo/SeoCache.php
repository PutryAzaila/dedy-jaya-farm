<?php

namespace App\Services\Seo;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;

/**
 * Cache keys of generated public/SEO documents. Content built from settings carries a
 * settings fingerprint in its key, so renaming the farm never serves an outdated file.
 */
class SeoCache
{
    public const string SITEMAP_PAGES = 'seo.sitemap.pages';

    public const string SITEMAP_ANIMALS = 'seo.sitemap.animals';

    public const string LLMS = 'seo.llms';

    public const string LLMS_FULL = 'seo.llms-full';

    public const string HOME_STATS = 'public.home.stats';

    /** Fresh for 10 minutes, then served stale (refreshed after the response) up to 1 hour. */
    public const array TTL = [600, 3600];

    public function __construct(private readonly SettingsService $settings) {}

    /**
     * Key including a short fingerprint of the current settings.
     */
    public function key(string $base): string
    {
        return $base.'.'.substr(md5(serialize($this->settings->all())), 0, 10);
    }

    /**
     * Forget every generated document (called by model observers).
     */
    public function flush(): void
    {
        foreach ([self::SITEMAP_PAGES, self::SITEMAP_ANIMALS, self::LLMS, self::LLMS_FULL] as $base) {
            Cache::forget($base);
            Cache::forget($this->key($base));
        }

        Cache::forget(self::HOME_STATS);
    }
}
