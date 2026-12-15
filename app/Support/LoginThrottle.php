<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The "login" rate limiter: 5 attempts a minute per account + IP and 20 per IP.
 * A successful sign-in clears the account counter so earlier typos do not lock the user out later.
 */
final class LoginThrottle
{
    public const string NAME = 'login';

    /**
     * @return list<Limit>
     */
    public static function limits(Request $request): array
    {
        return [
            Limit::perMinute(5)->by(self::accountKey($request)),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ];
    }

    /**
     * Forget the failed attempts of the account in the request (same key the throttle middleware stores).
     */
    public static function clearAccount(Request $request): void
    {
        RateLimiter::clear(md5(self::NAME.self::accountKey($request)));
    }

    private static function accountKey(Request $request): string
    {
        return 'account:'.mb_strtolower((string) ($request->input('email') ?? $request->input('owner_email'))).'|'.$request->ip();
    }
}
