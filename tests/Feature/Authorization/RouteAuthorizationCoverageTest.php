<?php

namespace Tests\Feature\Authorization;

use App\Enums\PermissionKey;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guards the authorization convention (see AuthorizationServiceProvider): route files never
 * check permissions; every dashboard web route and every API route outside the public
 * allow-lists below requires login and is covered by the behavioural PermissionMatrixTest,
 * which proves the policy/gate check of each route.
 */
class RouteAuthorizationCoverageTest extends TestCase
{
    /**
     * Dashboard web routes reachable without a permission (login screen, logout).
     *
     * @var list<string>
     */
    private const array PUBLIC_DASHBOARD_ROUTES = ['login', 'logout'];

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
        'api.v1.me',
    ];

    /**
     * Permission checks live in policies and gates (FormRequest::authorize() or the first line
     * of the controller method), never in the route files.
     */
    public function test_route_files_do_not_check_permissions(): void
    {
        foreach (['web.php', 'api.php'] as $file) {
            $contents = File::get(base_path('routes/'.$file));

            foreach (['->can(', "'can:", '"can:', 'can.any', 'AuthorizeAny', 'PermissionKey'] as $needle) {
                $this->assertStringNotContainsString($needle, $contents, "routes/{$file} contains {$needle}");
            }
        }
    }

    public function test_no_registered_route_uses_permission_middleware(): void
    {
        $offending = [];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && (str_starts_with($middleware, 'can:') || str_starts_with($middleware, 'can.any:'))) {
                    $offending[] = $route->uri().' ('.$middleware.')';
                }
            }
        }

        $this->assertSame([], $offending);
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

    /**
     * The behavioural matrix proves each route's policy/gate check (owner, worker, exactly the
     * needed permission, every other permission), so a new unguarded route fails here.
     */
    public function test_every_protected_route_is_listed_in_the_permission_matrix(): void
    {
        $matrix = PermissionMatrixTest::routePermissions();
        $missing = [];

        foreach ($this->protectedRoutes() as $route) {
            $name = (string) $route->getName();

            if (! isset($matrix[$name])) {
                $missing[] = $name ?: '/'.$route->uri();
            }
        }

        $this->assertSame([], $missing, 'Routes missing from PermissionMatrixTest: '.implode(', ', $missing));
    }

    public function test_permission_matrix_only_lists_protected_routes(): void
    {
        $protected = array_map(fn (RoutingRoute $route): string => (string) $route->getName(), $this->protectedRoutes());

        $this->assertSame([], array_values(array_diff(array_keys(PermissionMatrixTest::routePermissions()), $protected)));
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
}
