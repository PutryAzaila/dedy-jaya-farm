<?php

use App\Http\Middleware\EnsureSetupComplete;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
