<?php

namespace Tests\Unit\Support;

use App\Support\PublicBaseUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PublicBaseUrlTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string}>
     */
    public static function urls(): array
    {
        return [
            'plain https' => ['https://dedyjayafarm.com', 'https://dedyjayafarm.com'],
            'trailing slash' => ['https://dedyjayafarm.com/', 'https://dedyjayafarm.com'],
            'uppercase host' => ['HTTPS://DedyJayaFarm.COM', 'https://dedyjayafarm.com'],
            'surrounding spaces' => ['  http://farm.test  ', 'http://farm.test'],
            'with port' => ['http://localhost:8000', 'http://localhost:8000'],
            'subdomain' => ['https://www.dedyjayafarm.co.id', 'https://www.dedyjayafarm.co.id'],
            'no scheme' => ['dedyjayafarm.com', null],
            'ftp' => ['ftp://dedyjayafarm.com', null],
            'javascript' => ['javascript:alert(1)', null],
            'path' => ['https://dedyjayafarm.com/katalog', null],
            'query' => ['https://dedyjayafarm.com/?a=1', null],
            'fragment' => ['https://dedyjayafarm.com#x', null],
            'credentials' => ['https://a:b@dedyjayafarm.com', null],
            'empty' => ['', null],
            'host without dot or localhost' => ['https://dedyjayafarm', null],
        ];
    }

    #[DataProvider('urls')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PublicBaseUrl::normalize($input));
    }
}
