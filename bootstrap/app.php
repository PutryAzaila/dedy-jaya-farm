<?php

use App\Http\Middleware\AuthorizeAny;
use App\Http\Middleware\EnsureSetupComplete;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        /*
         * Only answer requests for the APP_URL host (and its subdomains). Absolute URLs in the cached
         * sitemap, robots.txt and llms*.txt are built from the request host, so a forged Host header
         * must never reach them. TrustHosts is skipped automatically in local and testing.
         */
        $middleware->trustHosts();

        $middleware->web(append: [
            EnsureSetupComplete::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->api(append: [
            EnsureSetupComplete::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->redirectGuestsTo('/dashboard/masuk');
        $middleware->redirectUsersTo('/dashboard');

        $middleware->alias([
            'setup.complete' => EnsureSetupComplete::class,
            'can.any' => AuthorizeAny::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $rendersJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($rendersJson);

        /*
         * Framework defaults are English; API clients get Indonesian text instead. Custom messages
         * (e.g. Response::deny('...') in policies) are kept as they are.
         */
        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($rendersJson) {
            if ($rendersJson($request)) {
                return response()->json(['message' => __('Silakan masuk terlebih dahulu.')], 401);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) use ($rendersJson) {
            if ($rendersJson($request) && in_array($exception->getMessage(), ['', 'This action is unauthorized.', 'Forbidden'], true)) {
                return response()->json(['message' => __('Anda tidak punya izin untuk tindakan ini.')], 403, $exception->getHeaders());
            }
        });

        $exceptions->render(function (TooManyRequestsHttpException $exception, Request $request) use ($rendersJson) {
            if ($rendersJson($request) && in_array($exception->getMessage(), ['', 'Too Many Attempts.'], true)) {
                return response()->json(['message' => __('Terlalu banyak percobaan. Coba lagi sebentar lagi.')], 429, $exception->getHeaders());
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) use ($rendersJson) {
            if ($rendersJson($request)) {
                return response()->json(['message' => __('Metode permintaan tidak didukung.')], 405, $exception->getHeaders());
            }
        });
    })->create();
