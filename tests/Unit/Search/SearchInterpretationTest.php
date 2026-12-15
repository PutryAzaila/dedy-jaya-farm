<?php

namespace Tests\Unit\Search;

use App\Services\Search\SearchInterpretation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchInterpretationTest extends TestCase
{
    use ParserTestHelpers;

    /**
     * @return list<array{key: string, label: string, remove_query: string}>
     */
    private function chipsFor(string $query): array
    {
        return (new SearchInterpretation)->chips($this->parse($query));
    }

    public function test_every_understood_part_becomes_a_removable_chip(): void
    {
        $chips = $this->chipsFor('sapi limousin jantan qurban di bawah 25jt murah');

        $this->assertSame(
            [
                ['key' => 'species', 'label' => 'Sapi', 'remove_query' => 'limousin jantan qurban di bawah 25 jt murah'],
                ['key' => 'breed', 'label' => 'Limousin', 'remove_query' => 'sapi jantan qurban di bawah 25 jt murah'],
                ['key' => 'gender', 'label' => 'Jantan', 'remove_query' => 'sapi limousin qurban di bawah 25 jt murah'],
                ['key' => 'qurban', 'label' => 'Siap qurban', 'remove_query' => 'sapi limousin jantan di bawah 25 jt murah'],
                ['key' => 'price', 'label' => 'Maks. Rp 25 jt', 'remove_query' => 'sapi limousin jantan qurban murah'],
                ['key' => 'sort', 'label' => 'Termurah dulu', 'remove_query' => 'sapi limousin jantan qurban di bawah 25 jt'],
            ],
            $chips,
        );
    }

    public function test_free_text_words_become_quoted_chips(): void
    {
        $chips = $this->chipsFor('sapi bento bento');

        $this->assertSame(['Sapi', '“bento”'], array_column($chips, 'label'));
        $this->assertSame('sapi bento', $chips[1]['remove_query']);
    }

    public function test_empty_query_has_no_chips(): void
    {
        $this->assertSame([], $this->chipsFor('yang gan'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function labels(): array
    {
        return [
            'price range same unit' => ['25 sampai 30jt', 'Rp 25 – 30 jt'],
            'price range mixed units' => ['500rb - 1jt', 'Rp 500 rb – 1 jt'],
            'approximate price' => ['sapi 25jt', 'Sekitar Rp 25 jt'],
            'decimal millions' => ['2,5 sampai 3jt', 'Rp 2,5 – 3 jt'],
            'minimum price' => ['mulai 2jt', 'Mulai Rp 2 jt'],
            'weight range' => ['300-400 kg', 'Bobot 300 – 400 kg'],
            'weight maximum' => ['di bawah 30 kg', 'Bobot maks. 30 kg'],
            'weight minimum' => ['> 250 kg', 'Bobot mulai 250 kg'],
            'age in one year' => ['umur 2 tahun', 'Umur 2 tahun'],
            'age range' => ['1-2 tahun', 'Umur 1 – 2 tahun'],
            'age months' => ['8 bulan', 'Umur 7 bulan – 9 bulan'],
            'age minimum' => ['dewasa', 'Umur mulai 1 tahun'],
            'age maximum' => ['anakan', 'Umur sampai 8 bulan'],
            'code' => ['djf-1001', 'Nomor DJF-1001'],
            'status' => ['ready', 'Tersedia'],
            'two breeds' => ['limousin simental', 'Limousin, Simental'],
        ];
    }

    #[DataProvider('labels')]
    public function test_chip_labels_use_plain_indonesian(string $query, string $label): void
    {
        $this->assertContains($label, array_column($this->chipsFor($query), 'label'));
    }

    public function test_short_rupiah_formatting(): void
    {
        $this->assertSame('25 jt', SearchInterpretation::shortRupiah(25_000_000));
        $this->assertSame('2,5 jt', SearchInterpretation::shortRupiah(2_500_000));
        $this->assertSame('3,99 jt', SearchInterpretation::shortRupiah(3_999_999));
        $this->assertSame('750 rb', SearchInterpretation::shortRupiah(750_000));
        $this->assertSame('900', SearchInterpretation::shortRupiah(900));
    }
}
