<?php

namespace Tests\Feature\Authorization;

use App\Enums\PermissionKey;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guards against new routes without a permission check: every dashboard web route and every
 * authenticated API route must declare `can:` (all) or `can.any:` (one of) route middleware,
 * unless it is a truly public or session route listed below. Every guarded route must also be
 * listed in the permission matrix with exactly the permissions it declares.
 */
class RouteAuthorizationCoverageTest extends TestCase
{
    /**
     * Dashboard web routes reachable without a permission (login screen, logout).
     *
     * @var list<string>
     */
    private const array PUBLIC_DASHBOARD_ROUTES = ['login', 'logout', 'password.request', 'password.reset'];

    /**
     * API routes reachable without a permission: public site data, search, setup wizard,
     * login/logout and the current user.
     *
     * @var list<string>
     */
    private const array PUBLIC_API_ROUTES = [
        'api.v1.public.animals.index',
        'api.v1.public.animals.show',
        'api.v1.public.animals.weights',
        'api.v1.public.animals.health',
        'api.v1.public.breeds.index',
        'api.v1.public.settings.show',
        'api.v1.search',
        'api.v1.search.suggest',
        'api.v1.booking-requests.store',
        'api.v1.setup.show',
        'api.v1.setup.store',
        'api.v1.auth.login',
        'api.v1.auth.logout',
        'api.v1.auth.password.email',
        'api.v1.auth.password.reset',
        'api.v1.me',
    ];

    public function test_every_dashboard_and_api_route_checks_a_permission(): void
    {
        $unguarded = [];

        foreach ($this->protectedRoutes() as $route) {
            if ($this->declaredPermissions($route) === []) {
                $unguarded[] = $route->methods()[0].' /'.$route->uri().' ('.($route->getName() ?? 'unnamed').')';
            }
        }

        $this->assertSame([], $unguarded, "Routes without can:/can.any: middleware:\n".implode("\n", $unguarded));
    }

    public function test_every_api_route_outside_the_allow_list_requires_login(): void
    {
        $anonymous = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/')
                && ! in_array($route->getName(), self::PUBLIC_API_ROUTES, true)
                && ! in_array('auth:sanctum', $route->gatherMiddleware(), true)) {
                $anonymous[] = $route->uri();
            }
        }

        $this->assertSame([], $anonymous);
    }

    public function test_every_dashboard_page_outside_the_allow_list_requires_login(): void
    {
        foreach ($this->protectedRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_every_guarded_route_is_listed_in_the_permission_matrix_with_its_permissions(): void
    {
        $matrix = PermissionMatrixTest::routePermissions();
        $missing = [];

        foreach ($this->protectedRoutes() as $route) {
            $name = (string) $route->getName();

            if (! isset($matrix[$name])) {
                $missing[] = $name ?: '/'.$route->uri();

                continue;
            }

            [, $permissions, $mode] = $matrix[$name];
            $declared = $this->declaredPermissions($route);
            $this->assertSame($mode, $declared['mode'] ?? null, $name);
            $this->assertEqualsCanonicalizing($permissions, $declared['permissions'] ?? [], $name);
        }

        $this->assertSame([], $missing, 'Routes missing from PermissionMatrixTest: '.implode(', ', $missing));
    }

    public function test_route_permissions_are_real_permission_keys(): void
    {
        foreach ($this->protectedRoutes() as $route) {
            foreach ($this->declaredPermissions($route)['permissions'] ?? [] as $permission) {
                $this->assertNotNull(PermissionKey::tryFrom($permission), $route->getName().': '.$permission);
            }
        }
    }

    /**
     * Views and scripts gate menus/buttons with @can(...) and $store.auth.can(...): a typo there
     * would silently hide (or never hide) a button, so every referenced key must exist.
     */
    public function test_views_and_scripts_only_reference_known_permissions(): void
    {
        $unknown = [];
        $files = [
            ...File::allFiles(resource_path('views')),
            ...File::allFiles(resource_path('js')),
            ...File::allFiles(app_path()),
        ];

        foreach ($files as $file) {
            preg_match_all("/['\"](dashboard:[a-z-]+:[a-z-]+)['\"]/", $file->getContents(), $matches);

            foreach ($matches[1] as $permission) {
                if (PermissionKey::tryFrom($permission) === null) {
                    $unknown[] = $file->getRelativePathname().': '.$permission;
                }
            }
        }

        $this->assertSame([], $unknown);
    }

    public function test_allow_listed_routes_still_exist(): void
    {
        foreach ([...self::PUBLIC_DASHBOARD_ROUTES, ...self::PUBLIC_API_ROUTES] as $name) {
            $this->assertTrue(Route::has($name), $name);
        }
    }

    /**
     * Dashboard web routes and API routes, minus the allow-listed public ones.
     *
     * @return list<RoutingRoute>
     */
    private function protectedRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            $isDashboard = $uri === 'dashboard' || str_starts_with($uri, 'dashboard/');
            $isApi = str_starts_with($uri, 'api/');

            if ($isDashboard && ! in_array($route->getName(), self::PUBLIC_DASHBOARD_ROUTES, true)) {
                $routes[] = $route;
            }

            if ($isApi && ! in_array($route->getName(), self::PUBLIC_API_ROUTES, true)) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    /**
     * @return array{mode?: string, permissions?: list<string>}
     */
    private function declaredPermissions(RoutingRoute $route): array
    {
        $all = [];
        $any = [];

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            if (str_starts_with($middleware, 'can:')) {
                $all[] = explode(',', substr($middleware, 4))[0];
            }

            if (str_starts_with($middleware, 'can.any:')) {
                $any = [...$any, ...explode(',', substr($middleware, 8))];
            }
        }

        if ($all === [] && $any === []) {
            return [];
        }

        if ($any !== [] && $all === []) {
            return ['mode' => PermissionMatrixTest::ANY, 'permissions' => $any];
        }

        if ($any === [] && count($all) === 1) {
            return ['mode' => PermissionMatrixTest::ANY, 'permissions' => $all];
        }

        return ['mode' => PermissionMatrixTest::ALL, 'permissions' => [...$all, ...$any]];
    }
}
