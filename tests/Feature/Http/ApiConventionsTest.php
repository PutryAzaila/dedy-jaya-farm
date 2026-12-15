<?php

namespace Tests\Feature\Http;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiConventionsTest extends TestCase
{
    public function test_business_rule_violation_renders_422_in_validation_shape(): void
    {
        Route::middleware('api')->get('/api/v1/_rule-test', function (): never {
            throw BusinessRuleException::withMessages(['status' => 'Ternak ini sudah terjual.']);
        });

        $this->getJson('/api/v1/_rule-test')
            ->assertStatus(422)
            ->assertExactJson([
                'message' => 'Ternak ini sudah terjual.',
                'errors' => ['status' => ['Ternak ini sudah terjual.']],
            ]);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_api_routes_are_versioned_under_v1_with_named_prefix(): void
    {
        $apiRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/') && ! str_starts_with($route->uri(), 'api/v1/_'));

        $unversioned = $apiRoutes
            ->reject(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/')
                && str_starts_with((string) $route->getName(), 'api.v1.'))
            ->map(fn ($route): string => $route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unversioned);
    }
}
