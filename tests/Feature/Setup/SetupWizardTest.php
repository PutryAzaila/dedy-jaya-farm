<?php

namespace Tests\Feature\Setup;

use App\Models\Role;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $enforcesSetupGuard = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', config('app.url'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'farm_name' => 'Peternakan Makmur',
            'farm_tagline' => 'Sapi & kambing sehat',
            'whatsapp' => '0812-3456-7890',
            'address' => 'Jl. Desa No. 1, Boyolali',
            'google_maps_url' => 'https://maps.google.com/?q=boyolali',
            'owner_name' => 'Pak Dedy',
            'owner_email' => 'Dedy@Contoh.test',
            'owner_phone' => '081234567890',
            'password' => 'SandiKuat!2026',
            'password_confirmation' => 'SandiKuat!2026',
            ...$overrides,
        ];
    }

    public function test_any_page_redirects_to_the_wizard_before_setup(): void
    {
        $this->get('/dashboard/masuk')->assertRedirect('/setup');
    }

    public function test_wizard_page_renders_before_setup(): void
    {
        $this->get('/setup')
            ->assertOk()
            ->assertSee('data-page="setup/wizard"', false)
            ->assertSee('Profil peternakan')
            ->assertSee('Akun pemilik')
            ->assertSee('noindex', false);
    }

    public function test_seo_files_stay_reachable_before_setup(): void
    {
        foreach (['/robots.txt', '/sitemap.xml', '/sitemaps/pages.xml', '/sitemaps/animals.xml', '/llms.txt', '/llms-full.txt'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_status_endpoint_reports_setup_is_needed(): void
    {
        $this->getJson('/api/v1/setup')
            ->assertOk()
            ->assertJsonPath('data.completed', false)
            ->assertJsonPath('data.defaults.farm_name', 'Dedy Jaya Farm');
    }

    public function test_completing_setup_creates_the_owner_saves_settings_and_logs_in(): void
    {
        $this->postJson('/api/v1/setup', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.email', 'dedy@contoh.test')
            ->assertJsonPath('data.is_owner', true)
            ->assertJsonPath('redirect', '/dashboard')
            ->assertJsonPath('message', 'Selamat! Peternakan Makmur sudah siap dipakai.');

        $owner = User::query()->where('email', 'dedy@contoh.test')->sole();
        $settings = app(SettingsService::class);

        $this->assertTrue($owner->isOwner());
        $this->assertTrue($owner->is_active);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue(Hash::check('SandiKuat!2026', $owner->password));
        $this->assertSame('Peternakan Makmur', $settings->farmName());
        $this->assertSame('6281234567890', $settings->whatsapp());
        $this->assertSame('Jl. Desa No. 1, Boyolali', $settings->get('address'));
        $this->assertTrue($settings->isSetupComplete());
        $this->assertAuthenticatedAs($owner);
        $this->assertDatabaseHas('roles', ['slug' => Role::WORKER_SLUG]);
    }

    public function test_optional_fields_may_be_left_empty(): void
    {
        $this->postJson('/api/v1/setup', $this->validPayload(['farm_tagline' => null, 'address' => null, 'google_maps_url' => null, 'owner_phone' => null]))
            ->assertCreated();
    }

    public function test_validation_errors_are_in_indonesian(): void
    {
        $this->postJson('/api/v1/setup', $this->validPayload(['farm_name' => '', 'whatsapp' => '12', 'owner_email' => 'bukan-email', 'password_confirmation' => 'lain']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'farm_name' => 'Nama peternakan wajib diisi.',
                'whatsapp' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
                'owner_email' => 'Email pemilik tidak valid.',
                'password' => 'Konfirmasi kata sandi tidak cocok.',
            ]);

        $this->assertFalse(app(SettingsService::class)->isSetupComplete());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_owner_phone_must_be_a_number_and_password_at_least_eight_characters(): void
    {
        $this->postJson('/api/v1/setup', $this->validPayload([
            'owner_phone' => 'telepon saya',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['owner_phone' => 'Nomor HP hanya boleh berisi angka.'])
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_cannot_be_run_twice(): void
    {
        $this->postJson('/api/v1/setup', $this->validPayload())->assertCreated();
        $this->app['auth']->guard('web')->logout();

        $this->postJson('/api/v1/setup', $this->validPayload(['owner_email' => 'penyusup@contoh.test']))->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@contoh.test']);
    }

    public function test_wizard_page_is_locked_after_setup(): void
    {
        app(SettingsService::class)->markSetupComplete();

        $this->get('/setup')->assertNotFound();
        $this->getJson('/api/v1/setup')->assertOk()->assertJsonPath('data.completed', true)->assertJsonMissingPath('data.defaults');
    }

    public function test_setup_is_refused_when_an_owner_already_exists(): void
    {
        User::factory()->owner()->create();

        $this->postJson('/api/v1/setup', $this->validPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['owner_email' => 'Akun pemilik sudah ada. Masuk dengan akun tersebut, atau gunakan perintah php artisan farm:setup.']);
    }
}
