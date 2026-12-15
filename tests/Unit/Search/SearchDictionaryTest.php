<?php

namespace Tests\Unit\Search;

use App\Data\Search\SearchBreed;
use App\Enums\Species;
use App\Services\Search\SearchDictionary;
use App\Services\Search\SearchQueryParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchDictionaryTest extends TestCase
{
    use ParserTestHelpers;

    private function dictionary(): SearchDictionary
    {
        return new SearchDictionary(self::searchConfig(), self::breedFixtures(), ['Bento', 'Si Jago', 'Dewi-Sri 2']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function phrases(): array
    {
        return [
            'lowercases and trims' => ['  SAPI Bali ', 'sapi bali'],
            'collapses spaces' => ["sapi \t  bali", 'sapi bali'],
            'hyphen between letters becomes a space' => ['jawa-randu', 'jawa randu'],
            'keeps range operators and numbers' => ['<20jt', '<20jt'],
            'drops punctuation' => ['limo!!!, ok?', 'limo ok'],
        ];
    }

    #[DataProvider('phrases')]
    public function test_phrase_key_normalises_like_the_parser(string $phrase, string $expected): void
    {
        $this->assertSame($expected, SearchDictionary::phraseKey($phrase));
    }

    public function test_animal_names_become_known_words_for_typo_suggestions_only(): void
    {
        $dictionary = $this->dictionary();

        $this->assertTrue($dictionary->isKnownWord('bento'));
        $this->assertTrue($dictionary->isKnownWord('jago'));
        $this->assertContains('bento', $dictionary->typoVocabulary());
        $this->assertContains('dewi', $dictionary->typoVocabulary());
        $this->assertNotContains('2', $dictionary->typoVocabulary());
        $this->assertFalse($dictionary->isKnownWord('xyzq'));
    }

    public function test_breed_aliases_match_as_phrases(): void
    {
        $match = $this->dictionary()->matchPhrase(['peranakan', 'etawa', 'jantan'], 0);

        $this->assertNotNull($match);
        $this->assertSame(2, $match['length']);
        $this->assertSame(SearchDictionary::TYPE_BREED, $match['entries'][0]['type']);
    }

    public function test_config_falls_back_to_the_default(): void
    {
        $this->assertSame(4, $this->dictionary()->config('typo')['min_length']);
        $this->assertSame('x', $this->dictionary()->config('tidak-ada', 'x'));
        $this->assertCount(count(self::breedFixtures()), $this->dictionary()->breeds());
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function typoBoundaries(): array
    {
        return [
            '5 letters, distance 1 is corrected' => ['betna', 'betina'],
            '5 letters, distance 2 is not' => ['bxtnx', null],
            '8 letters, distance 2 is corrected' => ['limuosin', 'limousin'],
            '7 letters, distance 3 is not' => ['lxmxxsin', null],
            '4 letters, distance 1 is corrected' => ['bnto', 'bento'],
            '3 letters are never corrected' => ['bnt', null],
        ];
    }

    #[DataProvider('typoBoundaries')]
    public function test_levenshtein_thresholds_at_the_boundaries(string $term, ?string $correction): void
    {
        $parser = new SearchQueryParser(new SearchDictionary(self::searchConfig(), [new SearchBreed(1, 'Limousin', Species::Cow, [])], ['Bento']));

        $this->assertSame($correction === null ? [] : [$term => $correction], $parser->parse($term)->corrections);
    }
}
