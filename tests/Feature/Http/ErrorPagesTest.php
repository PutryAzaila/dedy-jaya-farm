<?php

namespace Tests\Feature\Http;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_renders_the_friendly_noindex_404(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_unknown_qr_code_says_the_qr_is_not_recognised(): void
    {
        $this->get('/q/ZZZ999')
            ->assertNotFound()
            ->assertSee('QR tidak dikenali');
    }

    public function test_api_errors_are_always_json(): void
    {
        $this->get('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_api_guest_gets_indonesian_unauthenticated_message(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);
    }

    public function test_api_can_middleware_denial_gets_indonesian_message(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Anda tidak punya izin untuk tindakan ini.']);
    }

    public function test_api_wrong_method_gets_indonesian_message(): void
    {
        $this->deleteJson('/api/v1/public/breeds')
            ->assertStatus(405)
            ->assertJsonPath('message', 'Metode permintaan tidak didukung.');
    }

    public function test_server_error_pages_never_touch_settings_or_session(): void
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldNotReceive('all');
        $this->app->instance(SettingsService::class, $settings);

        foreach ([500, 503] as $status) {
            $html = view("errors.{$status}", ['exception' => new HttpException($status)])->render();

            $this->assertStringContainsString((string) $status, $html);
            $this->assertStringContainsString('noindex, nofollow', $html);
        }
    }

    public function test_not_found_page_survives_a_broken_settings_store(): void
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldReceive('all')->andThrow(new RuntimeException('database down'));
        $settings->shouldReceive('isSetupComplete')->andReturnTrue();
        $this->app->instance(SettingsService::class, $settings);

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_style_guide_is_only_registered_locally(): void
    {
        $this->assertSame(app()->isLocal(), app('router')->has('dev.styleguide'));
    }
}
