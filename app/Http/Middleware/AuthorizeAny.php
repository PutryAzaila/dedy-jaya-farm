<?php

namespace App\Http\Middleware;

use BackedEnum;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\enum_value;

/**
 * Route middleware "can.any:ability1,ability2": passes when the user is allowed at least one
 * of the abilities (the built-in "can:" middleware requires a single ability).
 */
class AuthorizeAny
{
    public function __construct(private readonly Gate $gate) {}

    /**
     * Middleware string for a route, e.g. AuthorizeAny::using(PermissionKey::SalesView, PermissionKey::BookingsView).
     */
    public static function using(BackedEnum|string ...$abilities): string
    {
        return 'can.any:'.implode(',', array_map(fn (BackedEnum|string $ability): string => (string) enum_value($ability), $abilities));
    }

    /**
     * @param  Closure(Request): (Response)  $next
     *
     * @throws AuthorizationException
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        if (! $this->gate->forUser($request->user())->any($abilities)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
