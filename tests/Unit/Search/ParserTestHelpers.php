<?php

namespace Tests\Unit\Search;

use App\Data\Search\ParsedSearchQuery;
use App\Data\Search\SearchBreed;
use App\Enums\Species;
use App\Services\Search\SearchDictionary;
use App\Services\Search\SearchQueryParser;

/**
 * Shared fixtures for the pure search parser tests: real config/search.php + a fixed breed list.
 */
trait ParserTestHelpers
{
    private static ?SearchQueryParser $sharedParser = null;

    /**
     * @return array<string, mixed>
     */
    protected static function searchConfig(): array
    {
        return require __DIR__.'/../../../config/search.php';
    }

    /**
     * @return list<SearchBreed>
     */
    protected static function breedFixtures(): array
    {
        return [
            new SearchBreed(1, 'Limousin', Species::Cow, ['limo', 'limosin', 'limousine', 'limusin']),
            new SearchBreed(2, 'Simental', Species::Cow, ['simmental', 'simen']),
            new SearchBreed(3, 'Brahman', Species::Cow, ['brahma']),
            new SearchBreed(4, 'Bali', Species::Cow, ['sapi bali']),
            new SearchBreed(5, 'Peranakan Ongole', Species::Cow, ['po', 'ongole']),
            new SearchBreed(6, 'Friesian Holstein', Species::Cow, ['fh', 'fries', 'sapi perah']),
            new SearchBreed(7, 'Sapi Lokal', Species::Cow, ['lokal', 'kampung']),
            new SearchBreed(8, 'Madura', Species::Cow, []),
            new SearchBreed(10, 'Boer', Species::Goat, ['bor']),
            new SearchBreed(11, 'Peranakan Etawa', Species::Goat, ['pe', 'etawa', 'etawah', 'ettawa']),
            new SearchBreed(12, 'Jawa Randu', Species::Goat, ['jr', 'jawarandu']),
            new SearchBreed(13, 'Kacang', Species::Goat, ['kambing kacang']),
            new SearchBreed(14, 'Saanen', Species::Goat, ['sanen']),
            new SearchBreed(15, 'Kambing Lokal', Species::Goat, ['lokal', 'kampung']),
        ];
    }

    protected function parser(): SearchQueryParser
    {
        return self::$sharedParser ??= new SearchQueryParser(
            new SearchDictionary(self::searchConfig(), self::breedFixtures(), ['Bento', 'Melati', 'Si Jago']),
        );
    }

    protected function parse(string $query): ParsedSearchQuery
    {
        return $this->parser()->parse($query);
    }

    /**
     * Compare only the listed aspects of a parsed query.
     *
     * Keys: species ('cow'|'goat'|null), breeds (list of names), gender ('jantan'|'betina'|null),
     * status ('available'|'booked'|null), qurban (bool), sort (value|null), price ([min, max]),
     * approx (bool), weight ([min, max]), age ([min, max]), code (string|null), terms (list),
     * corrections (array), sheep (bool), sold (bool), normalized (string), clean (string), empty (bool).
     *
     * @param  array<string, mixed>  $expected
     */
    protected function assertParsed(string $query, array $expected): void
    {
        $parsed = $this->parse($query);
        $actual = [
            'species' => $parsed->species?->value,
            'breeds' => array_map(fn (SearchBreed $breed): string => $breed->name, $parsed->breeds),
            'gender' => $parsed->gender?->value,
            'status' => $parsed->status?->value,
            'qurban' => $parsed->wantsQurban,
            'sort' => $parsed->sort?->value,
            'price' => [$parsed->priceMin, $parsed->priceMax],
            'approx' => $parsed->priceIsApproximate,
            'weight' => [$parsed->weightMin, $parsed->weightMax],
            'age' => [$parsed->ageMinMonths, $parsed->ageMaxMonths],
            'code' => $parsed->code,
            'terms' => $parsed->terms,
            'corrections' => $parsed->corrections,
            'sheep' => $parsed->mentionsSheep,
            'sold' => $parsed->asksForSold,
            'normalized' => $parsed->normalized,
            'clean' => $parsed->cleanQuery(),
            'empty' => $parsed->isEmpty(),
        ];

        foreach ($expected as $key => $value) {
            $this->assertArrayHasKey($key, $actual, "Unknown expectation key [{$key}]");

            if ($key === 'weight' && is_array($value)) {
                $this->assertEqualsWithDelta($value, $actual[$key], 0.001, "Search [{$query}] → weight");

                continue;
            }

            $this->assertSame($value, $actual[$key], "Search [{$query}] → {$key}");
        }
    }
}
