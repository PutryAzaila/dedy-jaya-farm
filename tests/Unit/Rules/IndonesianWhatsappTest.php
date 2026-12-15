<?php

namespace Tests\Unit\Rules;

use App\Rules\IndonesianWhatsapp;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IndonesianWhatsappTest extends TestCase
{
    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function numbers(): array
    {
        return [
            'local mobile' => ['081234567890', true],
            'with spaces' => ['0812 3456 7890', true],
            'international' => ['+62 812-3456-7890', true],
            'without plus' => ['6281234567890', true],
            'too short' => ['0812', false],
            'letters' => ['0812abc', false],
            'array' => [['0812'], false],
            'empty is left to the required rule' => ['', true],
        ];
    }

    #[DataProvider('numbers')]
    public function test_only_indonesian_mobile_numbers_pass(mixed $value, bool $passes): void
    {
        $validator = Validator::make(['whatsapp' => $value], ['whatsapp' => [new IndonesianWhatsapp]]);

        $this->assertSame($passes, $validator->passes());

        if (! $passes) {
            $this->assertSame('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.', $validator->errors()->first('whatsapp'));
        }
    }
}
