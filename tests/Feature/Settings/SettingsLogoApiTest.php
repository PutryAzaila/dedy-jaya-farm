<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsLogoApiTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/settings/logo';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_owner_uploads_a_logo(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->post(self::URL, ['logo' => UploadedFile::fake()->image('logo.png', 400, 400)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('message', 'Logo sudah diganti.');

        $path = app(SettingsService::class)->get('logo_path');

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $response->assertJsonPath('data.logo_url', Storage::disk('public')->url($path));
    }

    public function test_logo_is_re_encoded_to_a_small_webp_without_metadata(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(self::URL, ['logo' => UploadedFile::fake()->image('foto-hp.jpg', 2400, 1200)], ['Accept' => 'application/json'])
            ->assertOk();

        $path = app(SettingsService::class)->get('logo_path');

        $this->assertStringStartsWith('settings/', $path);
        $this->assertStringEndsWith('.webp', $path);

        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));

        $this->assertSame(IMAGETYPE_WEBP, $type);
        $this->assertSame([800, 400], [$width, $height]);
    }

    public function test_broken_image_gets_a_friendly_error_instead_of_a_crash(): void
    {
        $png = UploadedFile::fake()->image('rusak.png', 50, 50);
        $broken = substr((string) file_get_contents($png->getRealPath()), 0, 60);

        $this->actingAs(User::factory()->owner()->create())
            ->post(self::URL, ['logo' => UploadedFile::fake()->createWithContent('rusak.png', $broken)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['logo']);

        $this->assertNull(app(SettingsService::class)->get('logo_path'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_logo_with_huge_dimensions_is_rejected(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(self::URL, ['logo' => UploadedFile::fake()->image('raksasa.png', 6001, 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['logo' => 'Gambar logo terlalu besar. Pilih gambar yang lebih kecil.']);

        $this->assertNull(app(SettingsService::class)->get('logo_path'));
    }

    public function test_replacing_a_logo_deletes_the_old_file(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(self::URL, ['logo' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertOk();
        $old = app(SettingsService::class)->get('logo_path');

        $this->actingAs($owner)->post(self::URL, ['logo' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists(app(SettingsService::class)->get('logo_path'));
    }

    public function test_logo_must_be_a_small_raster_image(): void
    {
        $owner = User::factory()->owner()->create();

        foreach ([
            UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->image('besar.png')->size(3000),
        ] as $file) {
            $this->actingAs($owner)->post(self::URL, ['logo' => $file], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['logo']);
        }

        $this->actingAs($owner)->post(self::URL, [], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors(['logo' => 'Pilih gambar logo dulu.']);

        $this->assertNull(app(SettingsService::class)->get('logo_path'));
    }

    public function test_owner_removes_the_logo(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->post(self::URL, ['logo' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json']);
        $path = app(SettingsService::class)->get('logo_path');

        $this->actingAs($owner)->deleteJson(self::URL)
            ->assertOk()
            ->assertJsonPath('message', 'Logo sudah dihapus.')
            ->assertJsonPath('data.logo_url', null);

        Storage::disk('public')->assertMissing($path);
        $this->assertNull(app(SettingsService::class)->get('logo_path'));
    }

    public function test_worker_cannot_change_the_logo(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->post(self::URL, ['logo' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertForbidden();
        $this->actingAs($worker)->deleteJson(self::URL)->assertForbidden();

        $this->assertNull(app(SettingsService::class)->get('logo_path'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
