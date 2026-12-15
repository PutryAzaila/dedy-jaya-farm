<?php

namespace App\Providers;

use App\Models\Animal;
use App\Models\AnimalArchive;
use App\Models\AnimalPhoto;
use App\Models\Booking;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\Sale;
use App\Models\WeightRecord;
use App\Services\Seo\SeoCache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps generated public documents (sitemaps, llms.txt, home stats) fresh: any change to
 * data they show forgets their cache. Listens to Eloquent events so no model is edited.
 */
class SeoServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    public const array WATCHED_MODELS = [
        Animal::class, AnimalPhoto::class, WeightRecord::class, HealthRecord::class,
        Breed::class, Booking::class, Sale::class, AnimalArchive::class,
    ];

    public function boot(): void
    {
        $events = [];

        foreach (self::WATCHED_MODELS as $model) {
            foreach (['saved', 'deleted', 'restored', 'forceDeleted'] as $event) {
                $events[] = "eloquent.{$event}: {$model}";
            }
        }

        Event::listen($events, fn (): mixed => $this->app->make(SeoCache::class)->flush());
    }
}
