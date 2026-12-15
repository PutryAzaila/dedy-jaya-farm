<?php

namespace Tests\Unit\Support\Qr;

use App\Support\Qr\QrCodeSequence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QrCodeSequenceTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function formattedNumbers(): array
    {
        return [
            'single digit is padded' => [1, 'Q001'],
            'two digits are padded' => [42, 'Q042'],
            'three digits stay' => [999, 'Q999'],
            'grows past the minimum width' => [1000, 'Q1000'],
            'large number' => [123456, 'Q123456'],
        ];
    }

    #[DataProvider('formattedNumbers')]
    public function test_formats_number_with_prefix_and_minimum_digits(int $number, string $expected): void
    {
        $this->assertSame($expected, (new QrCodeSequence('Q', 3))->format($number));
    }

    public function test_respects_a_custom_prefix_and_width(): void
    {
        $this->assertSame('DJ0007', (new QrCodeSequence('DJ', 4))->format(7));
    }

    /**
     * @return array<string, array{string, ?int}>
     */
    public static function parsedCodes(): array
    {
        return [
            'padded code' => ['Q001', 1],
            'unpadded code' => ['Q7', 7],
            'long code' => ['Q1234', 1234],
            'lowercase prefix' => ['q012', 12],
            'other prefix' => ['X012', null],
            'prefix only' => ['Q', null],
            'letters after digits' => ['Q12A', null],
            'custom word code' => ['KANDANG-1', null],
            'empty string' => ['', null],
            'nine digits still count' => ['Q999999999', 999999999],
            'too many digits are ignored' => ['Q9999999999999999999', null],
        ];
    }

    #[DataProvider('parsedCodes')]
    public function test_reads_the_sequence_number_of_a_code(string $code, ?int $expected): void
    {
        $this->assertSame($expected, (new QrCodeSequence('Q', 3))->numberOf($code));
    }

    public function test_next_code_starts_at_one_when_no_codes_exist(): void
    {
        $this->assertSame('Q001', (new QrCodeSequence('Q', 3))->next([]));
    }

    public function test_next_code_follows_the_highest_number_not_the_count(): void
    {
        $sequence = new QrCodeSequence('Q', 3);

        $this->assertSame('Q011', $sequence->next(['Q001', 'Q010', 'Q003']));
    }

    public function test_next_code_ignores_custom_codes_that_do_not_follow_the_pattern(): void
    {
        $sequence = new QrCodeSequence('Q', 3);

        $this->assertSame('Q003', $sequence->next(['Q002', 'KANDANG-9', 'Q12A', 'X999']));
    }

    public function test_next_codes_returns_a_consecutive_batch(): void
    {
        $sequence = new QrCodeSequence('Q', 3);

        $this->assertSame(['Q006', 'Q007', 'Q008'], $sequence->nextMany(['Q005'], 3));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function normalizedCodes(): array
    {
        return [
            'lowercase' => ['q001', 'Q001'],
            'surrounding spaces' => ['  Q001 ', 'Q001'],
            'inner spaces' => ['Q 001', 'Q001'],
            'mixed' => [' kandang-1 ', 'KANDANG-1'],
        ];
    }

    #[DataProvider('normalizedCodes')]
    public function test_normalizes_codes_typed_by_people(string $input, string $expected): void
    {
        $this->assertSame($expected, QrCodeSequence::normalize($input));
    }
}
