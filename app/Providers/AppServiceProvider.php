<?php

namespace App\Providers;

use App\Support\LoginThrottle;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && filled(config('app.url'))) {
            URL::forceRootUrl(config('app.url'));
        }

        Model::shouldBeStrict(! $this->app->isProduction());

        FormRequest::failOnUnknownFields();

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('public-api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('booking-requests', fn (Request $request): array => [
            Limit::perMinute(3)->by('minute:'.$request->ip()),
            Limit::perDay(20)->by('day:'.$request->ip()),
        ]);

        RateLimiter::for(LoginThrottle::NAME, LoginThrottle::limits(...));
    }
}
