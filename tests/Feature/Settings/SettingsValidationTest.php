<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Edge cases of the settings rules that affect what visitors open (maps embed, QR target, logo file).
 */
class SettingsValidationTest extends TestCase
{
    use RefreshDatabase;

    private const string MAPS_ERROR = 'Tautan Google Maps tidak valid. Salin tautan dari tombol "Bagikan" di Google Maps.';

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function contact(array $overrides = []): array
    {
        return array_merge(['whatsapp' => '081234567890', 'address' => 'Bogor'], $overrides);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function acceptedMapsLinks(): array
    {
        return [
            'share link' => ['https://maps.app.goo.gl/AbC123'],
            'old short link' => ['https://goo.gl/maps/xyz'],
            'google.com maps' => ['https://www.google.com/maps/place/Bogor'],
            'maps subdomain' => ['https://maps.google.com/maps?q=-6.5,106.8'],
            'maps subdomain root with coordinates' => ['https://maps.google.com/?q=-7.55,112.8'],
            'maps subdomain without a path' => ['https://maps.google.com?q=-7.55,112.8'],
            'maps subdomain place path' => ['https://maps.google.com/place/Pasuruan'],
            'indonesian maps domain' => ['https://maps.google.co.id/?q=Bogor'],
            'indonesian google maps path' => ['https://www.google.co.id/maps/place/Bogor'],
        ];
    }

    #[DataProvider('acceptedMapsLinks')]
    public function test_google_maps_links_from_google_hosts_are_accepted(string $url): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/settings/kontak', $this->contact(['google_maps_url' => $url]))
            ->assertOk();

        $this->assertSame($url, app(SettingsService::class)->get('google_maps_url'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedMapsLinks(): array
    {
        return [
            'plain http' => ['http://maps.app.goo.gl/AbC123'],
            'google search, not maps' => ['https://www.google.com/search?q=bogor'],
            'look-alike host' => ['https://maps.google.com.evil.example/maps'],
            'google in the path only' => ['https://evil.example/maps.google.com'],
            'javascript url' => ['javascript:alert(1)'],
            'credentials trick' => ['https://maps.google.com@evil.example/maps'],
            'not a url' => ['Bogor, Jawa Barat'],
        ];
    }

    #[DataProvider('rejectedMapsLinks')]
    public function test_google_maps_links_from_other_hosts_are_rejected(string $url): void
    {
        app(SettingsService::class)->set(['google_maps_url' => 'https://maps.app.goo.gl/lama']);

        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/settings/kontak', $this->contact(['google_maps_url' => $url]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['google_maps_url' => self::MAPS_ERROR]);

        $this->assertSame('https://maps.app.goo.gl/lama', app(SettingsService::class)->get('google_maps_url'));
    }

    public function test_opening_hours_is_free_text_up_to_150_characters(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->putJson('/api/v1/settings/kontak', $this->contact(['opening_hours' => 'Senin–Sabtu 07.00–17.00, Minggu tutup']))
            ->assertOk();

        $this->actingAs($owner)
            ->putJson('/api/v1/settings/kontak', $this->contact(['opening_hours' => str_repeat('a', 151)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['opening_hours' => 'Jam buka paling banyak 150 huruf.']);

        $this->assertSame('Senin–Sabtu 07.00–17.00, Minggu tutup', app(SettingsService::class)->get('opening_hours'));
    }

    public function test_public_url_is_lowercased_and_drops_a_trailing_slash(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => 'HTTPS://DedyJayaFarm.com/'])
            ->assertOk();

        $this->assertSame('https://dedyjayafarm.com', app(SettingsService::class)->publicUrl());
    }

    public function test_logo_is_served_from_the_public_storage_link(): void
    {
        Storage::fake('public');

        $url = $this->actingAs(User::factory()->owner()->create())
            ->post('/api/v1/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png', 300, 300)], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data.logo_url');

        $this->assertArrayHasKey(public_path('storage'), config('filesystems.links'));
        $this->assertSame(storage_path('app/public'), config('filesystems.links')[public_path('storage')]);
        $this->assertStringContainsString('/storage/', $url);
        $this->assertSame($url, app(SettingsService::class)->logoUrl());
        $this->get('/')->assertSee($url, false);
    }

    public function test_guest_cannot_upload_or_remove_the_logo(): void
    {
        Storage::fake('public');

        $this->post('/api/v1/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png')], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->deleteJson('/api/v1/settings/logo')->assertUnauthorized();

        $this->assertNull(app(SettingsService::class)->get('logo_path'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
