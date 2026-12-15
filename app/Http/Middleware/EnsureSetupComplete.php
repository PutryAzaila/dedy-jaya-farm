<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every request to the setup wizard until the farm has been set up.
 * Web requests are redirected to /setup; JSON/API requests get
 * 409 {"setup_required": true}. Allowed paths are listed in config/farm.php.
 */
class EnsureSetupComplete
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(...config('farm.setup.allowed_paths')) || $this->settings->isSetupComplete()) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Peternakan belum disiapkan. Selesaikan langkah awal terlebih dahulu.',
                'setup_required' => true,
            ], Response::HTTP_CONFLICT);
        }

        return redirect(config('farm.setup.path'));
    }
}
