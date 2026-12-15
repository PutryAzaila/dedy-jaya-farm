<?php

namespace Tests\Unit\Search;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Behaviour of the smart search parser (brief section 7) for real visitor wording:
 * species / breed / gender / status / qurban / sort words, prices, weights, ages, codes,
 * typos, repeated letters, and hostile or messy input.
 */
class SearchQueryParserTest extends TestCase
{
    use ParserTestHelpers;

    private const int JT = 1_000_000;

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function speciesWords(): iterable
    {
        foreach (self::searchConfig()['species'] as $species => $words) {
            foreach ($words as $word) {
                yield "species word {$word}" => [$word, ['species' => $species, 'terms' => [], 'sheep' => false]];
            }
        }

        yield 'uppercase species' => ['SAPI', ['species' => 'cow']];
        yield 'species with -nya suffix' => ['sapinya', ['species' => 'cow', 'terms' => []]];
        yield 'both species cancel each other' => ['sapi dan kambing', ['species' => null, 'terms' => []]];
        yield 'generic livestock words mean every species' => ['hewan ternak', ['species' => null, 'terms' => [], 'empty' => true]];
    }

    #[DataProvider('speciesWords')]
    public function test_species_words_and_slang_are_recognised(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function sheepWords(): iterable
    {
        foreach (self::searchConfig()['sheep'] as $word) {
            yield "sheep word {$word}" => [$word, ['species' => 'goat', 'sheep' => true, 'terms' => []]];
        }
    }

    #[DataProvider('sheepWords')]
    public function test_sheep_words_search_goats_and_flag_the_sheep_hint(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function breedWords(): iterable
    {
        foreach (self::breedFixtures() as $breed) {
            if ($breed->name === 'Sapi Lokal' || $breed->name === 'Kambing Lokal') {
                continue;
            }

            foreach ([$breed->name, ...$breed->aliases] as $word) {
                yield "breed {$breed->name} via {$word}" => [$word, ['breeds' => [$breed->name], 'terms' => []]];
            }
        }

        yield 'ambiguous local breed keeps both species' => ['lokal', ['breeds' => ['Sapi Lokal', 'Kambing Lokal'], 'species' => null]];
        yield 'species narrows an ambiguous breed alias' => ['kambing kampung', ['breeds' => ['Kambing Lokal'], 'species' => 'goat']];
        yield 'full breed name with species prefix' => ['sapi lokal', ['breeds' => ['Sapi Lokal'], 'species' => null]];
        yield 'breed name in capitals' => ['LIMOUSIN', ['breeds' => ['Limousin']]];
        yield 'multi word breed name' => ['peranakan etawa', ['breeds' => ['Peranakan Etawa'], 'terms' => []]];
        yield 'two breeds' => ['limousin simental', ['breeds' => ['Limousin', 'Simental']]];
        yield 'breed conflicting with species keeps both for relaxation' => ['sapi boer', ['species' => 'cow', 'breeds' => ['Boer']]];
        yield 'underscore joined words' => ['sapi_bali', ['breeds' => ['Bali'], 'terms' => []]];
    }

    #[DataProvider('breedWords')]
    public function test_breed_names_and_aliases_become_breed_filters(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function genderWords(): iterable
    {
        foreach (self::searchConfig()['gender'] as $gender => $words) {
            foreach ($words as $word) {
                yield "gender word {$word}" => [$word, ['gender' => $gender, 'terms' => []]];
            }
        }

        yield 'reduplicated laki-laki' => ['laki-laki', ['gender' => 'jantan', 'terms' => []]];
        yield 'both genders cancel each other' => ['jantan atau betina', ['gender' => null, 'terms' => []]];
    }

    #[DataProvider('genderWords')]
    public function test_gender_words_and_slang_are_recognised(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function statusWords(): iterable
    {
        foreach (self::searchConfig()['status'] as $status => $words) {
            foreach ($words as $word) {
                $expected = $status === 'sold'
                    ? ['status' => null, 'sold' => true, 'terms' => []]
                    : ['status' => $status, 'sold' => false, 'terms' => []];

                yield "status word {$word}" => [$word, $expected];
            }
        }

        yield '"ada" is a question word, not a status' => ['ada sapi', ['status' => null, 'species' => 'cow', 'terms' => []]];
    }

    #[DataProvider('statusWords')]
    public function test_status_words_are_recognised_and_sold_only_raises_a_flag(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function qurbanWords(): iterable
    {
        foreach (self::searchConfig()['qurban'] as $word) {
            yield "qurban word {$word}" => [$word, ['qurban' => true, 'terms' => []]];
        }

        yield 'qurban with species' => ['kambing kurban', ['qurban' => true, 'species' => 'goat']];
    }

    #[DataProvider('qurbanWords')]
    public function test_qurban_words_turn_on_the_qurban_filter(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function sortWords(): iterable
    {
        foreach (self::searchConfig()['sort'] as $sort => $words) {
            foreach ($words as $word) {
                yield "sort word {$word}" => [$word, ['sort' => $sort, 'terms' => [], 'empty' => false]];
            }
        }

        yield 'first sort word wins' => ['murah besar', ['sort' => 'price_asc']];
    }

    #[DataProvider('sortWords')]
    public function test_sort_words_become_a_sort_intent_instead_of_being_discarded(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function twoSidedPrices(): iterable
    {
        yield 'old example: ternak yang harganya 2,5 sampai 3jt' => ['ternak yang harganya 2,5 sampai 3jt', ['price' => [2_500_000, 3 * self::JT], 'species' => null, 'terms' => [], 'approx' => false]];
        yield 'old example: sapi 25 sampai 30jt' => ['sapi 25 sampai 30jt', ['price' => [25 * self::JT, 30 * self::JT], 'species' => 'cow']];
        yield 'reversed range is swapped' => ['30jt - 25jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'dash without spaces' => ['25jt-30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'en dash' => ['25–30 juta', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'em dash' => ['25—30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'minus sign' => ['25−30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 's/d' => ['25 s/d 30 jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 's.d.' => ['25 s.d. 30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'sd' => ['25 sd 30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'hingga' => ['20 hingga 25 juta', ['price' => [20 * self::JT, 25 * self::JT]]];
        yield 'ke' => ['25 ke 30 jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'english to' => ['25 to 30jt', ['price' => [25 * self::JT, 30 * self::JT]]];
        yield 'antara … dan …' => ['antara 2 dan 3 juta', ['price' => [2 * self::JT, 3 * self::JT], 'terms' => []]];
        yield 'dari … sampai …' => ['dari 2jt sampai 3jt', ['price' => [2 * self::JT, 3 * self::JT]]];
        yield 'different units on each side' => ['500rb - 1jt', ['price' => [500_000, 1 * self::JT]]];
        yield 'plain rupiah amounts' => ['1.500.000 - 2.000.000', ['price' => [1_500_000, 2_000_000]]];
        yield 'decimal comma both sides' => ['2,5 sampai 3,5 juta', ['price' => [2_500_000, 3_500_000]]];
        yield 'rp before each amount' => ['rp 20.000.000 sampai rp 25.000.000', ['price' => [20 * self::JT, 25 * self::JT], 'approx' => false]];
        yield 'price context words before a range' => ['harga 2 - 3 juta', ['price' => [2 * self::JT, 3 * self::JT]]];
    }

    #[DataProvider('twoSidedPrices')]
    public function test_two_sided_price_ranges_with_unit_inheritance(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function oneSidedPrices(): iterable
    {
        foreach (self::searchConfig()['operators']['max'] as $word) {
            yield "max operator {$word}" => ["{$word} 5jt", ['price' => [null, 5 * self::JT], 'terms' => []]];
        }

        foreach (self::searchConfig()['operators']['min'] as $word) {
            yield "min operator {$word}" => ["{$word} 5jt", ['price' => [5 * self::JT, null], 'terms' => []]];
        }

        yield 'glued less-than' => ['sapi <5jt', ['price' => [null, 5 * self::JT], 'species' => 'cow']];
        yield 'glued greater-than' => ['>30jt', ['price' => [30 * self::JT, null]]];
        yield 'budget without unit means millions' => ['budget 3', ['price' => [null, 3 * self::JT]]];
        yield 'qurban under 25jt' => ['sapi qurban di bawah 25jt', ['species' => 'cow', 'qurban' => true, 'price' => [null, 25 * self::JT], 'terms' => []]];
        yield 'postfix ke bawah' => ['5jt ke bawah', ['price' => [null, 5 * self::JT], 'terms' => []]];
        yield 'postfix ke atas' => ['20 juta ke atas', ['price' => [20 * self::JT, null], 'terms' => []]];
    }

    #[DataProvider('oneSidedPrices')]
    public function test_one_sided_price_limits(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function bandsAndApproximations(): iterable
    {
        yield '3 jutaan is 3 to just under 4 juta' => ['3 jutaan', ['price' => [3 * self::JT, 3_999_999], 'approx' => false]];
        yield '25an jt' => ['25an jt', ['price' => [25 * self::JT, 25_999_999]]];
        yield 'kambing 2 jutaan' => ['kambing 2 jutaan', ['species' => 'goat', 'price' => [2 * self::JT, 2_999_999]]];
        yield '40 jutaan covers the forties' => ['40 jutaan', ['price' => [40 * self::JT, 49_999_999]]];
        yield '500 ribuan' => ['500 ribuan', ['price' => [500_000, 599_999]]];
        yield '2,5 jutaan' => ['2,5 jutaan', ['price' => [2_500_000, 2_599_999]]];
        yield 'harga 40an means millions' => ['harga 40an', ['price' => [40 * self::JT, 49_999_999]]];
        yield 'bare 25jt is about ±15%' => ['sapi 25jt', ['price' => [21_250_000, 28_750_000], 'approx' => true]];
        yield 'bare 5 juta' => ['5 juta', ['price' => [4_250_000, 5_750_000], 'approx' => true]];
        yield 'bare rupiah amount' => ['kambing 3.500.000', ['price' => [2_975_000, 4_025_000], 'approx' => true]];
        yield 'bare 500rb' => ['500rb', ['price' => [425_000, 575_000]]];
        yield 'bare 500k' => ['500k', ['price' => [425_000, 575_000]]];
        yield 'harga 25 means 25 juta' => ['harga 25', ['price' => [21_250_000, 28_750_000]]];
        yield 'sekitar 10jt' => ['sekitar 10jt', ['price' => [8_500_000, 11_500_000], 'terms' => []]];
        yield 'kisaran 10 juta' => ['kisaran 10 juta', ['price' => [8_500_000, 11_500_000], 'terms' => []]];
        yield 'rp with thousands separator' => ['rp 25.000', ['price' => [21_250, 28_750]]];
    }

    #[DataProvider('bandsAndApproximations')]
    public function test_an_suffix_bands_and_bare_amounts(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function numberFormats(): iterable
    {
        yield 'indonesian grouping' => ['1.250.000', ['price' => [1_062_500, 1_437_500]]];
        yield 'english grouping' => ['1,250,000', ['price' => [1_062_500, 1_437_500]]];
        yield 'plain digits' => ['5000000', ['price' => [4_250_000, 5_750_000]]];
        yield 'decimal dot with unit' => ['2.5jt', ['price' => [2_125_000, 2_875_000]]];
        yield 'decimal comma with unit' => ['2,5 jt', ['price' => [2_125_000, 2_875_000]]];
        yield 'decimal comma glued' => ['1,5jt', ['price' => [1_275_000, 1_725_000]]];
        yield 'grouping plus decimals' => ['2.500.000,00', ['price' => [2_125_000, 2_875_000]]];
        yield 'english decimals' => ['2,500,000.00', ['price' => [2_125_000, 2_875_000]]];
        yield 'unit word glued to number' => ['5juta', ['price' => [4_250_000, 5_750_000]]];
        yield 'million letter m' => ['5m', ['price' => [4_250_000, 5_750_000]]];
        yield 'too large amount is ignored' => ['999999999999999', ['price' => [null, null], 'terms' => []]];
        yield 'small bare number stays text' => ['sapi 25', ['price' => [null, null], 'terms' => ['25']]];
        yield 'small bare range stays text' => ['25-30', ['price' => [null, null], 'terms' => ['25', '30']]];
        yield 'quantity is not a price' => ['sapi 2 ekor', ['price' => [null, null], 'terms' => [], 'species' => 'cow']];
    }

    #[DataProvider('numberFormats')]
    public function test_number_formats(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function weights(): iterable
    {
        foreach (self::searchConfig()['units']['kg'] as $unit) {
            yield "weight unit {$unit}" => ["300 {$unit}", ['weight' => [270.0, 330.0], 'price' => [null, null]]];
        }

        foreach (self::searchConfig()['context']['weight'] as $word) {
            yield "weight word {$word}" => ["{$word} 35", ['weight' => [31.5, 38.5], 'terms' => []]];
        }

        yield 'glued 300kg' => ['300kg', ['weight' => [270.0, 330.0]]];
        yield 'greater than 250 kg' => ['> 250 kg', ['weight' => [250.0, null]]];
        yield 'weight range' => ['berat 300-400 kg', ['weight' => [300.0, 400.0], 'terms' => []]];
        yield 'weight band' => ['bobot 40an', ['weight' => [40.0, 49.99]]];
        yield 'hundreds band' => ['300an kg', ['weight' => [300.0, 399.99]]];
        yield 'under 30 kg' => ['di bawah 30 kg', ['weight' => [null, 30.0], 'price' => [null, null]]];
        yield 'glued bb35 is weight not a code' => ['bb35', ['weight' => [31.5, 38.5], 'code' => null]];
        yield 'goat 35kg' => ['kambing 35kg', ['species' => 'goat', 'weight' => [31.5, 38.5]]];
        yield '300 kg ke atas' => ['300 kg ke atas', ['weight' => [300.0, null], 'terms' => []]];
        yield 'weight and price together' => ['sapi limousin 300-400 kg di bawah 30jt', ['weight' => [300.0, 400.0], 'price' => [null, 30 * self::JT], 'breeds' => ['Limousin']]];
    }

    #[DataProvider('weights')]
    public function test_weight_expressions_are_not_confused_with_prices(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function ages(): iterable
    {
        foreach (self::searchConfig()['units']['year'] as $unit) {
            yield "year unit {$unit}" => ["2 {$unit}", ['age' => [24, 35], 'terms' => []]];
        }

        foreach (self::searchConfig()['units']['month'] as $unit) {
            yield "month unit {$unit}" => ["8 {$unit}", ['age' => [7, 9], 'terms' => []]];
        }

        yield 'umur 1 th' => ['umur 1 th', ['age' => [12, 23], 'terms' => []]];
        yield 'glued 1thn' => ['1thn', ['age' => [12, 23]]];
        yield 'usia without unit means years' => ['usia 2', ['age' => [24, 35]]];
        yield 'umur without unit above ten means months' => ['umur 18', ['age' => [17, 19]]];
        yield 'older than one year' => ['di atas 1 tahun', ['age' => [12, null]]];
        yield 'younger than six months' => ['di bawah 6 bulan', ['age' => [null, 6]]];
        yield 'age range in years' => ['1-2 tahun', ['age' => [12, 35]]];
        yield 'two years and up' => ['2 tahun ke atas', ['age' => [24, null], 'terms' => []]];
        yield 'dewasa without species' => ['dewasa', ['age' => [12, null]]];
        yield 'adult cow uses the cow qurban age' => ['sapi dewasa', ['age' => [24, null], 'species' => 'cow']];
        yield 'adult goat' => ['kambing dewasa', ['age' => [12, null]]];
        yield 'anakan' => ['anakan', ['age' => [null, 8]]];
        yield 'cempe implies goat' => ['cempe', ['age' => [null, 8], 'species' => 'goat']];
        yield 'pedet implies cow' => ['pedet', ['age' => [null, 8], 'species' => 'cow']];
        yield 'explicit age beats age word' => ['dewasa 2 tahun', ['age' => [24, 35]]];
    }

    #[DataProvider('ages')]
    public function test_age_expressions_become_month_ranges(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function codes(): iterable
    {
        yield 'tag with dash' => ['DJF-1001', ['code' => 'djf1001', 'terms' => []]];
        yield 'tag without dash' => ['djf1001', ['code' => 'djf1001']];
        yield 'hash number' => ['#12', ['code' => '12', 'terms' => []]];
        yield 'no 12' => ['no 12', ['code' => '12', 'terms' => []]];
        yield 'no. 12' => ['no. 12', ['code' => '12']];
        yield 'nomor 12' => ['nomor 12', ['code' => '12']];
        yield 'qr code' => ['q001', ['code' => 'q001']];
        yield 'qr code uppercase' => ['Q001', ['code' => 'q001']];
        yield 'kode Q015' => ['kode Q015', ['code' => 'q015', 'terms' => []]];
        yield 'species and tag' => ['sapi DJF-1001', ['species' => 'cow', 'code' => 'djf1001']];
        yield 'tag word' => ['tag djk-2003', ['code' => 'djk2003']];
        yield 'code word alone is ignored' => ['nomor', ['code' => null, 'terms' => [], 'empty' => true]];
    }

    #[DataProvider('codes')]
    public function test_tag_and_qr_codes(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function typos(): iterable
    {
        yield 'limousn' => ['limousn', ['terms' => ['limousn'], 'corrections' => ['limousn' => 'limousin']]];
        yield 'kambimg' => ['kambimg', ['corrections' => ['kambimg' => 'kambing']]];
        yield 'simentl with species' => ['sapi simentl', ['corrections' => ['simentl' => 'simental'], 'species' => 'cow']];
        yield 'brahmn' => ['brahmn', ['corrections' => ['brahmn' => 'brahman']]];
        yield 'jantn' => ['jantn', ['corrections' => ['jantn' => 'jantan']]];
        yield 'betna' => ['betna', ['corrections' => ['betna' => 'betina']]];
        yield 'animal name typo' => ['bnto', ['corrections' => ['bnto' => 'bento']]];
        yield 'exact animal name is not a typo' => ['bento', ['terms' => ['bento'], 'corrections' => []]];
        yield 'unrelated word has no suggestion' => ['xyzq', ['terms' => ['xyzq'], 'corrections' => []]];
        yield 'three letter words are never corrected' => ['abc', ['corrections' => []]];
        yield 'numbers are never corrected' => ['1234', ['corrections' => []]];
    }

    #[DataProvider('typos')]
    public function test_typos_get_a_maksud_anda_suggestion(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function repeatedLetters(): iterable
    {
        yield 'kambiiing' => ['kambiiing', ['species' => 'goat', 'normalized' => 'kambing']];
        yield 'sapiii' => ['sapiii', ['species' => 'cow', 'normalized' => 'sapi']];
        yield 'sapii' => ['sapii', ['species' => 'cow']];
        yield 'jantaaan' => ['jantaaan', ['gender' => 'jantan']];
        yield 'murahhh' => ['murahhh', ['sort' => 'price_asc']];
        yield 'kambingg' => ['kambingg', ['species' => 'goat']];
        yield 'mooo' => ['mooo', ['species' => 'cow']];
        yield 'legit doubles stay' => ['saanen', ['breeds' => ['Saanen']]];
        yield 'legit doubles in alias' => ['ettawa', ['breeds' => ['Peranakan Etawa']]];
        yield 'unknown words keep their doubles' => ['kuning', ['terms' => ['kuning']]];
    }

    #[DataProvider('repeatedLetters')]
    public function test_repeated_letters_are_collapsed(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function messyAndHostileInput(): iterable
    {
        yield 'empty' => ['', ['empty' => true, 'normalized' => '', 'terms' => []]];
        yield 'whitespace only' => ["   \t\n ", ['empty' => true, 'normalized' => '']];
        yield 'stopwords only' => ['yang dan atau gan', ['empty' => true, 'terms' => []]];
        yield 'chat slang only' => ['ada ga sih kak?', ['empty' => true]];
        yield 'emoji only' => ['🐄🐐🔥', ['empty' => true, 'normalized' => '']];
        yield 'emoji around words' => ['sapi 🐄🐄 limosin', ['species' => 'cow', 'breeds' => ['Limousin'], 'terms' => []]];
        yield 'sql injection' => ["' OR 1=1 --", ['terms' => ['or', '1'], 'normalized' => 'or 1 1 -', 'clean' => 'or 1 1']];
        yield 'like wildcards are removed' => ['100% sapi_', ['species' => 'cow', 'normalized' => '100 sapi']];
        yield 'html script' => ['<script>alert(1)</script> sapi', ['species' => 'cow', 'terms' => ['alert', '1']]];
        yield 'html entity' => ['sapi &amp; kambing', ['species' => null, 'normalized' => 'sapi kambing']];
        yield 'image tag' => ['<img src=x onerror=alert(1)>kambing', ['species' => 'goat', 'terms' => []]];
        yield 'punctuation' => ['Sapi, Limousin.', ['species' => 'cow', 'breeds' => ['Limousin'], 'normalized' => 'sapi limousin']];
        yield 'cyrillic look-alike letter' => ['dombа', ['species' => 'goat', 'sheep' => true]];
        yield 'tabs and newlines' => ["sapi\n\tlimousin", ['normalized' => 'sapi limousin']];
        yield 'mixed indonesian and english' => ['goat male cheap', ['species' => 'goat', 'gender' => 'jantan', 'sort' => 'price_asc', 'terms' => []]];
        yield 'question mark and exclamation' => ['sapi ready??!!', ['species' => 'cow', 'status' => 'available']];
    }

    #[DataProvider('messyAndHostileInput')]
    public function test_messy_and_hostile_input_is_cleaned_safely(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function stopwords(): iterable
    {
        foreach (self::searchConfig()['stopwords'] as $word) {
            yield "stopword {$word}" => [$word, ['empty' => true, 'terms' => []]];
        }
    }

    #[DataProvider('stopwords')]
    public function test_every_stopword_alone_means_an_empty_search(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function realQueries(): iterable
    {
        yield 'kambing PE jantan' => ['kambing PE jantan', ['species' => 'goat', 'breeds' => ['Peranakan Etawa'], 'gender' => 'jantan', 'terms' => []]];
        yield 'chatty limousin request' => ['cari sapi limosin jantan yang murah gan', ['species' => 'cow', 'breeds' => ['Limousin'], 'gender' => 'jantan', 'sort' => 'price_asc', 'terms' => [], 'clean' => 'sapi limosin jantan murah']];
        yield 'goat female price range' => ['harga 2,5 sampai 3jt kambing betina', ['price' => [2_500_000, 3 * self::JT], 'species' => 'goat', 'gender' => 'betina']];
        yield 'qurban cow two years' => ['kurban sapi 2 tahun', ['qurban' => true, 'species' => 'cow', 'age' => [24, 35]]];
        yield 'etawa premium' => ['kambing etawa super', ['species' => 'goat', 'breeds' => ['Peranakan Etawa'], 'sort' => 'price_desc']];
        yield 'free text name' => ['sapi bento', ['species' => 'cow', 'terms' => ['bento']]];
        yield 'free text colour words are anded' => ['sapi putih besar', ['terms' => ['putih'], 'sort' => 'weight_desc']];
        yield 'dp is booked' => ['kambing dp', ['species' => 'goat', 'status' => 'booked']];
        yield 'sold animals' => ['sapi yang sudah terjual', ['species' => 'cow', 'status' => null, 'sold' => true]];
        yield 'domba garut' => ['domba garut', ['species' => 'goat', 'sheep' => true, 'terms' => []]];
        yield 'long input is capped' => [str_repeat('sapi ', 100), ['species' => 'cow']];
        yield 'asking to haggle is not a word to match' => ['sapi bisa nego', ['species' => 'cow', 'terms' => [], 'corrections' => []]];
        yield 'aqiqah goat for two' => ['kambing buat aqiqah 2 ekor', ['species' => 'goat', 'terms' => []]];
        yield 'delivery question' => ['kambing jantan bisa kirim sekarang', ['species' => 'goat', 'gender' => 'jantan', 'terms' => []]];
        yield 'ready to slaughter' => ['sapi siap potong yang sehat', ['species' => 'cow', 'terms' => []]];
        yield 'siap jual stays a status phrase' => ['sapi siap jual', ['species' => 'cow', 'status' => 'available', 'terms' => []]];
    }

    #[DataProvider('realQueries')]
    public function test_real_visitor_queries(string $query, array $expected): void
    {
        $this->assertParsed($query, $expected);
    }

    public function test_normalized_query_is_capped_at_the_configured_length(): void
    {
        $parsed = $this->parse(str_repeat('limousin ', 50));

        $this->assertLessThanOrEqual(100, mb_strlen($parsed->normalized));
        $this->assertSame(['Limousin'], array_map(fn ($breed) => $breed->name, $parsed->breeds));
    }

    public function test_removing_a_chip_rebuilds_the_query_without_that_meaning(): void
    {
        $parsed = $this->parse('cari sapi limousin jantan di bawah 25jt yang murah');

        $this->assertSame('sapi limousin di bawah 25 jt murah', $parsed->withoutRole('gender'));
        $this->assertSame('sapi limousin jantan murah', $parsed->withoutRole('price'));
        $this->assertSame('limousin jantan di bawah 25 jt murah', $parsed->withoutRole('species'));
        $this->assertSame('sapi limousin jantan di bawah 25 jt', $parsed->withoutRole('sort'));
    }

    public function test_removing_one_free_text_word_keeps_the_others(): void
    {
        $parsed = $this->parse('sapi putih bento');
        $indexOfPutih = array_search('putih', array_column($parsed->tokens, 'text'), true);

        $this->assertSame('sapi bento', $parsed->withoutToken($indexOfPutih));
    }

    public function test_suggested_query_replaces_only_the_misspelled_words(): void
    {
        $parsed = $this->parse('ada sapi limousn jantn gan');

        $this->assertSame('sapi limousin jantan', $parsed->suggestedQuery());
    }

    public function test_query_without_typos_has_no_suggestion(): void
    {
        $this->assertNull($this->parse('sapi limousin')->suggestedQuery());
    }

    public function test_breed_ids_are_exposed_for_filtering(): void
    {
        $this->assertSame([7, 15], $this->parse('lokal')->breedIds());
    }

    public function test_parser_never_throws_on_random_unicode(): void
    {
        foreach (["\u{0000}sapi", "\u{FEFF}kambing", '¯\_(ツ)_/¯', str_repeat('🐄', 500), 'ä ö ü ß', '١٢٣ juta', "sapi\x80\x81"] as $input) {
            $parsed = $this->parse($input);

            $this->assertIsString($parsed->normalized);
        }
    }
}
