<?php

namespace Tests\Unit\Support;

use App\Support\WhatsappNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WhatsappNumberTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string}>
     */
    public static function numbers(): array
    {
        return [
            'local format with dashes' => ['0812-3456-7890', '6281234567890'],
            'international with plus and spaces' => ['+62 812 3456 7890', '6281234567890'],
            'already normalized' => ['6281234567890', '6281234567890'],
            'missing leading zero' => ['812 3456 7890', '6281234567890'],
            'parentheses and dots' => ['(0812) 345.678', '62812345678'],
            'foreign number keeps its country code' => ['+60 12-345 6789', '60123456789'],
            'letters only' => ['abc', null],
            'too short' => ['0812', null],
            'too long' => ['08123456789012345678', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalizes_to_international_digits(string $input, ?string $expected): void
    {
        $this->assertSame($expected, WhatsappNumber::normalize($input));
    }

    public function test_formats_indonesian_number_for_display(): void
    {
        $this->assertSame('0812-3456-7890', WhatsappNumber::display('6281234567890'));
        $this->assertSame('+60123456789', WhatsappNumber::display('60123456789'));
    }

    public function test_builds_wa_me_link_with_optional_message(): void
    {
        $this->assertSame('https://wa.me/6281234567890', WhatsappNumber::link('6281234567890'));
        $this->assertSame(
            'https://wa.me/6281234567890?text=Halo%20Pak%2C%20sapi%20DJF-1',
            WhatsappNumber::link('6281234567890', 'Halo Pak, sapi DJF-1'),
        );
    }
}
