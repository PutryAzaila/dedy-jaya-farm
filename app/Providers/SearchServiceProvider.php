<?php

namespace App\Providers;

use App\Models\Animal;
use App\Models\Breed;
use App\Services\Search\SearchVocabulary;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Search module wiring (no model is edited):
 * - keeps the cached search vocabulary (breeds, aliases, listed animal names used for typo
 *   suggestions) fresh by forgetting it whenever an animal or breed changes;
 * - defines the "search-page" rate limiter for the server-rendered species catalogs (/sapi,
 *   /kambing) and the /cari redirect, which run the same (possibly relaxed, many-query) search
 *   as the API.
 */
class SearchServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    public const array WATCHED_MODELS = [Animal::class, Breed::class];

    public const string PAGE_RATE_LIMITER = 'search-page';

    public const int PAGE_REQUESTS_PER_MINUTE = 120;

    public function boot(): void
    {
        $events = [];

        foreach (self::WATCHED_MODELS as $model) {
            foreach (['saved', 'deleted', 'restored', 'forceDeleted'] as $event) {
                $events[] = "eloquent.{$event}: {$model}";
            }
        }

        Event::listen($events, fn (): mixed => $this->app->make(SearchVocabulary::class)->flush());

        RateLimiter::for(
            self::PAGE_RATE_LIMITER,
            fn (Request $request): Limit => Limit::perMinute(self::PAGE_REQUESTS_PER_MINUTE)->by($request->ip()),
        );
    }
}
