<?php

namespace Tests\Feature\Qr;

use App\Models\QrTag;
use App\Models\User;
use App\Services\Qr\QrCodeService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_gets_the_svg_image(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q001']);

        $response = $this->actingAs(User::factory()->owner()->create())->get("/api/v1/qr-tags/{$tag->id}/svg");

        $response->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertNull($response->headers->get('Content-Disposition'));
    }

    public function test_svg_and_png_can_be_downloaded_as_files_named_after_the_code(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q007']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get("/api/v1/qr-tags/{$tag->id}/svg?download=1")
            ->assertOk()
            ->assertDownload('QR-Q007.svg');

        $png = $this->get("/api/v1/qr-tags/{$tag->id}/png?download=1");
        $png->assertOk()->assertHeader('Content-Type', 'image/png')->assertDownload('QR-Q007.png');
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
    }

    public function test_images_require_the_qr_permission(): void
    {
        $tag = QrTag::factory()->create();

        $this->getJson("/api/v1/qr-tags/{$tag->id}/svg")->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())
            ->getJson("/api/v1/qr-tags/{$tag->id}/png")
            ->assertForbidden();
    }

    public function test_qr_url_follows_the_public_address_setting(): void
    {
        $service = app(QrCodeService::class);

        app(SettingsService::class)->set(['public_url' => 'https://ternak.example/']);
        $this->assertSame('https://ternak.example/q/Q001', $service->urlFor('Q001'));
        $this->assertSame('ternak.example/q/Q001', $service->displayUrlFor('Q001'));
        $first = $service->svg($service->urlFor('Q001'));

        app(SettingsService::class)->set(['public_url' => 'https://baru.example']);
        $second = $service->svg($service->urlFor('Q001'));

        $this->assertNotSame($first, $second);
    }

    public function test_svg_keeps_a_quiet_zone_of_four_modules(): void
    {
        $svg = app(QrCodeService::class)->svg('https://ternak.example/q/Q001');

        preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $viewBox);
        $outer = (int) $viewBox[1];
        $this->assertSame(0, $outer % QrCodeService::MODULE_PIXELS);
        $innerModules = intdiv($outer, QrCodeService::MODULE_PIXELS) - QrCodeService::QUIET_ZONE_MODULES * 2;

        $this->assertSame(4, QrCodeService::QUIET_ZONE_MODULES);
        $this->assertGreaterThanOrEqual(21, $innerModules);
        $this->assertSame(0, ($innerModules - 21) % 4, 'Inner size must be a valid QR symbol size (21 + 4n modules).');
        $this->assertStringNotContainsString('<?xml', $svg);
    }
}
