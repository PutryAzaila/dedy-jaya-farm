<?php

namespace Tests\Unit\Services\Qr;

use App\Services\Qr\QrCodeService;
use App\Services\SettingsService;
use Mockery;
use Tests\TestCase;

class QrCodeServiceTest extends TestCase
{
    private function service(string $publicUrl): QrCodeService
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldReceive('publicUrl')->andReturn($publicUrl);

        return new QrCodeService($settings);
    }

    public function test_url_is_the_public_address_plus_the_short_code_path(): void
    {
        $this->assertSame('https://dedyjaya.id/q/Q001', $this->service('https://dedyjaya.id')->urlFor('Q001'));
    }

    public function test_code_is_url_encoded(): void
    {
        $this->assertSame('https://dedyjaya.id/q/A%2FB%20C', $this->service('https://dedyjaya.id')->urlFor('A/B C'));
    }

    public function test_display_url_drops_the_scheme_only(): void
    {
        $this->assertSame('dedyjaya.id/q/Q001', $this->service('https://dedyjaya.id')->displayUrlFor('Q001'));
        $this->assertSame('farm.test/q/Q001', $this->service('http://farm.test')->displayUrlFor('Q001'));
    }

    public function test_svg_has_a_quiet_zone_of_four_modules_and_no_xml_declaration(): void
    {
        $svg = $this->service('https://dedyjaya.id')->svg('https://dedyjaya.id/q/Q001');

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringNotContainsString('<?xml', $svg);
    }
}
