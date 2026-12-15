<?php

namespace Tests\Unit\Support;

use App\Support\GoogleMapsEmbed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GoogleMapsEmbedTest extends TestCase
{
    /**
     * @return array<string, array{0: ?string, 1: ?string, 2: ?string}>
     */
    public static function cases(): array
    {
        return [
            'embed link is used as is' => ['https://www.google.com/maps/embed?pb=!1m18', null, 'https://www.google.com/maps/embed?pb=!1m18'],
            'coordinates in a place link' => ['https://www.google.com/maps/place/Farm/@-6.5971,106.8060,17z', 'Bogor', 'https://www.google.com/maps?q=-6.5971%2C106.8060&output=embed'],
            'q parameter' => ['https://maps.google.com/?q=-7.1,110.2', null, 'https://www.google.com/maps?q=-7.1%2C110.2&output=embed'],
            'short link falls back to the address' => ['https://maps.app.goo.gl/abc', 'Jl. Kandang 1', 'https://www.google.com/maps?q=Jl.%20Kandang%201&output=embed'],
            'no link uses the address' => [null, 'Sleman', 'https://www.google.com/maps?q=Sleman&output=embed'],
            'nothing configured' => [null, null, null],
            'blank values' => ['  ', ' ', null],
            'non-google embed link is not trusted' => ['https://evil.test/maps/embed?x', null, null],
            'javascript scheme is ignored' => ['javascript:alert(1)', null, null],
        ];
    }

    #[DataProvider('cases')]
    public function test_embed_url(?string $mapsUrl, ?string $address, ?string $expected): void
    {
        $this->assertSame($expected, GoogleMapsEmbed::url($mapsUrl, $address));
    }
}
