<?php

namespace Tests\Feature\Http\Middleware;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnsureSetupCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $enforcesSetupGuard = true;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->group(function (): void {
            Route::get('/_guard-test/page', fn () => 'page');
            Route::get('/setup/_guard-test', fn () => 'setup');
        });

        Route::middleware('api')->prefix('api')->group(function (): void {
            Route::get('/v1/_guard-test', fn () => ['ok' => true]);
            Route::get('/v1/setup/_guard-test', fn () => ['ok' => true]);
        });
    }

    public function test_web_pages_redirect_to_setup_before_setup_is_complete(): void
    {
        $this->get('/_guard-test/page')->assertRedirect('/setup');
    }

    public function test_setup_pages_stay_reachable_before_setup_is_complete(): void
    {
        $this->get('/setup/_guard-test')->assertOk()->assertSee('setup');
    }

    public function test_api_returns_409_with_setup_required_flag_before_setup(): void
    {
        $this->getJson('/api/v1/_guard-test')
            ->assertStatus(409)
            ->assertJson(['setup_required' => true]);
    }

    public function test_web_request_expecting_json_gets_409_instead_of_redirect(): void
    {
        $this->getJson('/_guard-test/page')->assertStatus(409)->assertJson(['setup_required' => true]);
    }

    public function test_setup_api_stays_reachable_before_setup_is_complete(): void
    {
        $this->getJson('/api/v1/setup/_guard-test')->assertOk();
    }

    public function test_health_check_is_reachable_before_setup(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_requests_pass_through_after_setup_is_complete(): void
    {
        app(SettingsService::class)->markSetupComplete();

        $this->get('/_guard-test/page')->assertOk()->assertSee('page');
        $this->getJson('/api/v1/_guard-test')->assertOk()->assertJson(['ok' => true]);
    }
}
