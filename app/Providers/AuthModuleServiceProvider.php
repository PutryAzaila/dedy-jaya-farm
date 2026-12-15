<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Auth / setup / RBAC module wiring that does not belong in the shared AppServiceProvider.
 */
class AuthModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(3)->by('minute:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);
    }
}
