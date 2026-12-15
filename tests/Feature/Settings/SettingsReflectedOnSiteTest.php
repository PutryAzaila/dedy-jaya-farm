<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * D7: what the owner saves on the settings page must show up on the real site right away
 * (logo, favicon, share image, farm name, contact details, WhatsApp links).
 */
class SettingsReflectedOnSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function uploadLogo(): string
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/api/v1/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png', 400, 400)], ['Accept' => 'application/json'])
            ->assertOk();

        return app(SettingsService::class)->logoUrl();
    }

    public function test_logo_url_is_null_until_a_logo_is_uploaded(): void
    {
        $this->assertNull(app(SettingsService::class)->logoUrl());
    }

    public function test_uploaded_logo_is_shown_in_the_public_header_and_footer(): void
    {
        $url = $this->uploadLogo();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, 'src="'.$url.'"'));
    }

    public function test_default_mark_is_used_without_a_logo(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/storage/settings/', false);
    }

    public function test_uploaded_logo_is_shown_in_the_dashboard_layout(): void
    {
        $url = $this->uploadLogo();

        $this->get('/dashboard')->assertOk()->assertSee('src="'.$url.'"', false);
    }

    public function test_uploaded_logo_is_used_as_favicon_and_touch_icon(): void
    {
        $url = $this->uploadLogo();

        $this->get('/')->assertOk()
            ->assertSee('<link rel="icon" href="'.$url.'"', false)
            ->assertSee('<link rel="apple-touch-icon" href="'.$url.'"', false);
    }

    public function test_default_favicon_is_kept_without_a_logo(): void
    {
        $this->get('/')->assertOk()->assertSee('href="/favicon.ico"', false);
    }

    public function test_uploaded_logo_becomes_the_fallback_share_image(): void
    {
        $path = $this->uploadLogo();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<meta property="og:image" content="https?://[^"]+'.preg_quote($path, '#').'">#', $html);
        $this->assertMatchesRegularExpression('#"logo":"https?://[^"]+'.preg_quote($path, '#').'"#', $html);
    }

    public function test_share_image_falls_back_to_the_app_icon_without_a_logo(): void
    {
        $this->get('/')->assertOk()->assertSee('content="'.url('/icons/icon-512.png').'"', false);
    }

    public function test_removing_the_logo_restores_the_defaults_everywhere(): void
    {
        $url = $this->uploadLogo();

        $this->delete('/api/v1/settings/logo', [], ['Accept' => 'application/json'])->assertOk();

        $this->get('/')->assertOk()->assertDontSee($url, false)->assertSee('href="/favicon.ico"', false);
    }

    public function test_saved_farm_name_shows_in_header_footer_and_title(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/settings/profil', ['farm_name' => 'Berkah Tani Farm', 'farm_tagline' => 'Ternak sehat'])
            ->assertOk();

        $this->get('/')->assertOk()->assertSee('Berkah Tani Farm')->assertSee('Ternak sehat');
        $this->get('/dashboard')->assertOk()->assertSee('Berkah Tani Farm');
    }

    public function test_saved_contact_details_show_in_the_footer_with_working_links(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/settings/kontak', [
                'whatsapp' => '0812-3456-7890',
                'address' => 'Jl. Kandang Baru No. 7, Bogor',
                'google_maps_url' => 'https://maps.app.goo.gl/abc123',
                'instagram_url' => 'https://instagram.com/berkahtani',
                'contact_phone' => '021-5550101',
                'contact_email' => 'halo@berkahtani.test',
                'opening_hours' => 'Setiap hari 07.00-17.00',
            ])
            ->assertOk();

        $this->get('/')->assertOk()
            ->assertSee('Jl. Kandang Baru No. 7, Bogor')
            ->assertSee('https://maps.app.goo.gl/abc123', false)
            ->assertSee('https://instagram.com/berkahtani', false)
            ->assertSee('Setiap hari 07.00-17.00')
            ->assertSee('halo@berkahtani.test')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_changing_the_whatsapp_number_updates_every_whatsapp_link(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->putJson('/api/v1/settings/kontak', $this->contact('081111111111'))->assertOk();
        $this->get('/')->assertOk()->assertSee('wa.me/6281111111111', false);

        $this->actingAs($owner)->putJson('/api/v1/settings/kontak', $this->contact('082222222222'))->assertOk();
        $this->get('/')->assertOk()->assertSee('wa.me/6282222222222', false)->assertDontSee('wa.me/6281111111111', false);
    }

    /**
     * @return array<string, string|null>
     */
    private function contact(string $whatsapp): array
    {
        return ['whatsapp' => $whatsapp, 'address' => 'Jl. Kandang 1', 'google_maps_url' => null, 'instagram_url' => null,
            'contact_phone' => null, 'contact_email' => null, 'opening_hours' => null];
    }

    public function test_every_settings_tab_saves_and_is_returned_on_the_next_read(): void
    {
        $owner = User::factory()->owner()->create();

        $payloads = [
            'profil' => ['farm_name' => 'Nama Baru', 'farm_tagline' => 'Slogan baru', 'about_title' => 'Tentang', 'about_description' => 'Cerita kami'],
            'kontak' => $this->contact('081234567890'),
            'beranda' => ['hero_eyebrow' => 'Kecil', 'hero_title' => 'Judul baru', 'hero_description' => 'Penjelasan baru',
                'home_show_hero' => false, 'home_show_traceability' => true, 'home_show_featured' => false, 'home_show_care_story' => true,
                'home_show_contact' => false, 'home_featured_animal_ids' => []],
            'booking' => ['booking_requests_enabled' => true],
        ];

        foreach ($payloads as $group => $payload) {
            $this->actingAs($owner)->putJson("/api/v1/settings/{$group}", $payload)->assertOk();
        }

        $read = $this->actingAs($owner)->getJson('/api/v1/settings')->assertOk()->json('data');

        $this->assertSame('Nama Baru', $read['profil']['farm_name']);
        $this->assertSame('Cerita kami', $read['profil']['about_description']);
        $this->assertSame('Jl. Kandang 1', $read['kontak']['address']);
        $this->assertSame('Judul baru', $read['beranda']['hero_title']);
        $this->assertFalse($read['beranda']['home_show_hero']);
        $this->assertTrue($read['booking']['booking_requests_enabled']);
    }
}
