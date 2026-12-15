<?php

namespace App\Services\Search;

use App\Data\Search\ParsedSearchQuery;
use App\Data\Search\SearchBreed;
use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\Species;

/**
 * Turns free Indonesian search words ("sapi limosin jantan di bawah 25jt") into structured filters.
 *
 * Pipeline: normalise (lowercase, strip HTML/emoji/punctuation, collapse repeated letters, split
 * numbers from units, unify dashes and "s/d") → tokenise → match, left to right and longest first:
 * tag codes, number expressions (price / weight / age with ranges, one-sided operators, "-an"
 * bands and bare amounts), dictionary phrases (species, breed, gender, status, qurban, sort, age
 * words), stopwords; anything left is a free-text term. Misspelled terms get a typo suggestion.
 *
 * Pure: no database or framework calls, so it is exhaustively unit-tested.
 */
final class SearchQueryParser
{
    private const string NUMBER_PATTERN = '/^\d+(?:[.,]\d+)*$/';

    private const string CODE_PATTERN = '/^([a-z]{1,5})-?(\d{1,6})$/';

    /** @var array<string, string> Cyrillic/Greek look-alikes typed by some keyboards */
    private const array HOMOGLYPHS = [
        'а' => 'a', 'е' => 'e', 'о' => 'o', 'р' => 'p', 'с' => 'c', 'у' => 'y', 'х' => 'x', 'і' => 'i', 'к' => 'k', 'м' => 'm', 'т' => 't',
        'ο' => 'o', 'α' => 'a',
    ];

    public function __construct(private readonly SearchDictionary $dictionary) {}

    public function parse(string $input): ParsedSearchQuery
    {
        $normalized = $this->normalize($input);
        $tokens = $this->tokenize($normalized);
        $state = new ParserState;
        $count = count($tokens);
        $index = 0;

        while ($index < $count) {
            $length = $this->matchCode($tokens, $index, $state)
                ?? $this->matchNumberExpression($tokens, $index, $state)
                ?? $this->matchQuantity($tokens, $index, $state)
                ?? $this->matchDictionaryPhrase($tokens, $index, $state);

            if ($length === null) {
                $state->mark($index, 1, $tokens, ParsedSearchQuery::ROLE_TERM);
                $length = 1;
            }

            $index += $length;
        }

        return $this->finish($input, implode(' ', $tokens), $state);
    }

    /**
     * Lowercase, strip HTML / emoji / punctuation, unify dashes and "s/d", cap the length.
     */
    public function normalize(string $input): string
    {
        $text = mb_substr($input, 0, 1000);
        $text = preg_replace('/<(?=\s*[\d=])/u', ' __LT__ ', $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace('__LT__', '<', $text);
        $text = strtr(mb_strtolower($text), self::HOMOGLYPHS);
        $text = preg_replace('/[\x{2010}-\x{2015}\x{2212}\x{FE58}\x{FE63}\x{FF0D}]/u', '-', $text) ?? $text;
        $text = preg_replace('/(?<!\p{L})s\s*[\/.]\s*d(?!\p{L})\.?/u', ' sampai ', $text) ?? $text;
        $text = preg_replace('/[^\p{L}\p{N}.,\-<>#\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/(?<!\d)[.,]|[.,](?!\d)/u', ' ', $text) ?? $text;
        $text = preg_replace('/#(?!\d)/u', ' ', $text) ?? $text;
        $text = preg_replace('/#(?=\d)/u', ' #', $text) ?? $text;
        $text = preg_replace('/([<>])/u', ' $1 ', $text) ?? $text;
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        $maxLength = (int) $this->dictionary->config('max_length', 100);

        if (mb_strlen($text) > $maxLength) {
            $text = rtrim(mb_substr($text, 0, $maxLength));
        }

        return $text;
    }

    /**
     * Split the normalised text into tokens: numbers apart from units ("300kg" → "300 kg"),
     * tag codes kept whole ("djf-1001"), repeated letters collapsed and "-nya" removed.
     *
     * @return list<string>
     */
    public function tokenize(string $normalized): array
    {
        $tokens = [];

        foreach (preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $chunk) {
            if (preg_match('/^#\d{1,8}$/', $chunk) === 1 || $this->isCodeToken($chunk)) {
                $tokens[] = $chunk;

                continue;
            }

            if (preg_match('/\d/', $chunk) === 1) {
                $chunk = str_replace('-', ' - ', $chunk);
                $chunk = preg_replace('/(\d)(\p{L})/u', '$1 $2', $chunk) ?? $chunk;
                $chunk = preg_replace('/(\p{L})(\d)/u', '$1 $2', $chunk) ?? $chunk;
            } elseif (preg_match('/^-+$/', $chunk) === 1) {
                $chunk = '-';
            } else {
                $chunk = str_replace('-', ' ', $chunk);
            }

            foreach (preg_split('/\s+/u', $chunk, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
                $tokens[] = $this->normalizeWord($piece);
            }
        }

        return $tokens;
    }

    private function isCodeToken(string $token): bool
    {
        return preg_match(self::CODE_PATTERN, $token, $matches) === 1
            && ! $this->dictionary->isNonCodePrefix($matches[1]);
    }

    /**
     * "kambiiing" → "kambing", "sapii" → "sapi", "sapinya" → "sapi"; unknown words keep their doubles ("saanen").
     */
    private function normalizeWord(string $word): string
    {
        if (preg_match('/^\p{L}+$/u', $word) !== 1) {
            return $word;
        }

        if ($this->dictionary->isKnownWord($word)) {
            return $word;
        }

        $candidates = [];

        if (preg_match('/(\p{L})\1\1/u', $word) === 1) {
            $doubled = preg_replace('/(\p{L})\1{2,}/u', '$1$1', $word) ?? $word;
            $single = preg_replace('/(\p{L})\1+/u', '$1', $doubled) ?? $doubled;
            $candidates = [$doubled, $single];
            $fallback = $single;
        } elseif (preg_match('/(\p{L})\1/u', $word) === 1) {
            $candidates = [preg_replace('/(\p{L})\1+/u', '$1', $word) ?? $word];
            $fallback = $word;
        } else {
            $fallback = $word;
        }

        foreach ([$word, ...$candidates] as $candidate) {
            if ($this->dictionary->isKnownWord($candidate)) {
                return $candidate;
            }

            if (mb_strlen($candidate) > 5 && str_ends_with($candidate, 'nya')) {
                $base = mb_substr($candidate, 0, -3);

                if ($this->dictionary->isKnownWord($base)) {
                    return $base;
                }
            }
        }

        return $fallback;
    }

    /**
     * "#12", "DJF-1001", "q001", "no 12", "nomor DJF-1001", "kode Q015".
     *
     * @param  list<string>  $tokens
     */
    private function matchCode(array $tokens, int $index, ParserState $state): ?int
    {
        $token = $tokens[$index];
        $length = 1;
        $codeToken = null;

        if (preg_match('/^#(\d{1,8})$/', $token) === 1 || $this->isCodeToken($token)) {
            $codeToken = $token;
        } elseif (($wordLength = $this->dictionary->matchCodeWord($tokens, $index)) !== null) {
            $next = $tokens[$index + $wordLength] ?? null;

            if ($next !== null && (preg_match('/^#?\d{1,8}$/', $next) === 1 || $this->isCodeToken($next))) {
                $codeToken = $next;
                $length = $wordLength + 1;
            }
        }

        if ($codeToken === null) {
            return null;
        }

        $state->code ??= str_replace(['-', '#'], '', $codeToken);
        $state->codeLabel ??= mb_strtoupper(ltrim($codeToken, '#'));
        $state->mark($index, $length, $tokens, 'code');

        return $length;
    }

    /**
     * Price / weight / age: "25 sampai 30jt", "di bawah 25jt", "3 jutaan", "berat 300-400 kg", "umur 2 tahun", "5jt".
     *
     * @param  list<string>  $tokens
     */
    private function matchNumberExpression(array $tokens, int $index, ParserState $state): ?int
    {
        $cursor = $index;
        $context = null;
        $operator = null;
        $opener = null;

        for ($prefixes = 0; $prefixes < 4; $prefixes++) {
            $prefix = $this->dictionary->matchPrefix($tokens, $cursor);

            if ($prefix === null) {
                break;
            }

            foreach ($prefix['entries'] as $entry) {
                match ($entry['type']) {
                    'context' => $context ??= $entry['value'],
                    'operator' => $operator = $entry['value'],
                    'opener' => $opener = $entry['value'],
                    default => null,
                };
            }

            $cursor += $prefix['length'];
        }

        $first = $this->readAmount($tokens, $cursor);

        if ($first === null) {
            return null;
        }

        $end = $first['end'];
        $second = null;
        $joiner = $this->dictionary->matchRangeWord($tokens, $end)
            ?? (in_array($opener, ['antara', 'between'], true) && in_array($tokens[$end] ?? null, ['dan', 'and'], true) ? 1 : null);

        if ($joiner !== null) {
            $secondStart = $end + $joiner;

            while (($prefix = $this->dictionary->matchPrefix($tokens, $secondStart)) !== null
                && array_filter($prefix['entries'], fn (array $entry): bool => $entry['type'] === 'context') !== []) {
                $secondStart += $prefix['length'];
            }

            $second = $this->readAmount($tokens, $secondStart);

            if ($second !== null) {
                $end = $second['end'];
            }
        }

        if ($second === null && ($postfix = $this->dictionary->matchPostfixOperator($tokens, $end)) !== null) {
            $operator = $postfix['operator'];
            $end += $postfix['length'];
        }

        $unit = $first['unit'] ?? $second['unit'] ?? null;
        $kind = $this->kindOf($unit, $context, $first['number'], $second['number'] ?? null);

        if ($kind === null) {
            return null;
        }

        $state->mark($index, $end - $index, $tokens, $kind);

        match ($kind) {
            'price' => $this->applyPrice($state, $first, $second, $unit, $context, $operator),
            'weight' => $this->applyWeight($state, $first, $second, $operator),
            'age' => $this->applyAge($state, $first, $second, $unit, $operator),
        };

        return $end - $index;
    }

    /**
     * "2 ekor" is a quantity, not a price or a tag: absorb it.
     *
     * @param  list<string>  $tokens
     */
    private function matchQuantity(array $tokens, int $index, ParserState $state): ?int
    {
        if (preg_match(self::NUMBER_PATTERN, $tokens[$index]) === 1 && in_array($tokens[$index + 1] ?? null, ['ekor', 'ekr', 'biji', 'buah', 'head'], true)) {
            $state->mark($index, 2, $tokens, ParsedSearchQuery::ROLE_STOP);

            return 2;
        }

        return null;
    }

    /**
     * @param  list<string>  $tokens
     */
    private function matchDictionaryPhrase(array $tokens, int $index, ParserState $state): ?int
    {
        $match = $this->dictionary->matchPhrase($tokens, $index);

        if ($match === null) {
            return null;
        }

        $role = ParsedSearchQuery::ROLE_STOP;

        foreach ($match['entries'] as $entry) {
            $value = $entry['value'];

            $role = match ($entry['type']) {
                SearchDictionary::TYPE_SPECIES => $state->addSpecies($value),
                SearchDictionary::TYPE_SHEEP => $state->addSheep(),
                SearchDictionary::TYPE_GENDER => $state->addGender($value),
                SearchDictionary::TYPE_STATUS => $state->addStatus($value),
                SearchDictionary::TYPE_QURBAN => $state->addQurban(),
                SearchDictionary::TYPE_SORT => $state->addSort($value),
                SearchDictionary::TYPE_AGE_WORD => $state->addAgeWord($value['kind'], $value['species']),
                SearchDictionary::TYPE_BREED => $state->addBreed($value),
                default => ParsedSearchQuery::ROLE_STOP,
            };
        }

        $state->mark($index, $match['length'], $tokens, $role);

        return $match['length'];
    }

    /**
     * A number, an optional "-an" band marker and an optional unit: "25", "2,5 jt", "3 jutaan", "25 an jt".
     *
     * @param  list<string>  $tokens
     * @return array{number: float, raw: string, unit: ?string, band: bool, end: int}|null
     */
    private function readAmount(array $tokens, int $index): ?array
    {
        $raw = $tokens[$index] ?? null;

        if ($raw === null || preg_match(self::NUMBER_PATTERN, $raw) !== 1) {
            return null;
        }

        $cursor = $index + 1;
        $band = false;
        $unit = null;

        if (($tokens[$cursor] ?? null) === 'an') {
            $band = true;
            $cursor++;
        }

        $unitMatch = $this->dictionary->matchUnit($tokens, $cursor);

        if ($unitMatch !== null) {
            $unit = $unitMatch['unit'];
            $band = $band || $unitMatch['band'];
            $cursor += $unitMatch['length'];

            if (($tokens[$cursor] ?? null) === 'an') {
                $band = true;
                $cursor++;
            }
        }

        return [
            'number' => self::parseNumber($raw, $unit !== null),
            'raw' => $raw,
            'unit' => $unit,
            'band' => $band,
            'end' => $cursor,
        ];
    }

    /**
     * Indonesian and English number formats: "1.250.000", "1,250,000", "2,5", "2.5", "25.000" (thousands without unit).
     */
    public static function parseNumber(string $number, bool $hasUnit): float
    {
        $separators = substr_count($number, '.') + substr_count($number, ',');

        if ($separators > 1 && preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $number) === 1) {
            return (float) str_replace(['.', ','], '', $number);
        }

        if (str_contains($number, '.') && str_contains($number, ',')) {
            $lastDot = (int) strrpos($number, '.');
            $lastComma = (int) strrpos($number, ',');

            return $lastComma > $lastDot
                ? (float) str_replace(',', '.', str_replace('.', '', $number))
                : (float) str_replace(',', '', $number);
        }

        if ($separators === 1) {
            $separator = str_contains($number, ',') ? ',' : '.';
            $decimals = strlen(substr($number, (int) strrpos($number, $separator) + 1));

            return ! $hasUnit && $decimals === 3
                ? (float) str_replace($separator, '', $number)
                : (float) str_replace(',', '.', $number);
        }

        if ($separators > 1) {
            $lastSeparator = max((int) strrpos($number, '.'), (int) strrpos($number, ','));

            return (float) (str_replace(['.', ','], '', substr($number, 0, $lastSeparator)).'.'.substr($number, $lastSeparator + 1));
        }

        return (float) $number;
    }

    private function kindOf(?string $unit, ?string $context, float $first, ?float $second): ?string
    {
        $byUnit = match ($unit) {
            'million', 'thousand' => 'price',
            'kg' => 'weight',
            'year', 'month' => 'age',
            default => null,
        };

        if ($byUnit !== null) {
            return $byUnit;
        }

        if ($context !== null) {
            return $context;
        }

        $threshold = (float) $this->dictionary->config('bare_price_threshold', 100_000);

        return $first >= $threshold && ($second === null || $second >= $threshold) ? 'price' : null;
    }

    /**
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}  $first
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}|null  $second
     */
    private function applyPrice(ParserState $state, array $first, ?array $second, ?string $unit, ?string $context, ?string $operator): void
    {
        if ($state->priceMin !== null || $state->priceMax !== null) {
            return;
        }

        $multiplier = function (array $amount) use ($unit, $context): float {
            $amountUnit = $amount['unit'] ?? $unit;

            return match ($amountUnit) {
                'million' => 1_000_000,
                'thousand' => 1_000,
                default => $context === 'price' && $amount['number'] < (float) $this->dictionary->config('price_context_million_below', 1_000)
                    ? 1_000_000
                    : 1,
            };
        };

        $value = $first['number'] * $multiplier($first);
        $maxAmount = (float) $this->dictionary->config('max_amount', 999_999_999_999);

        if ($second !== null) {
            $other = $second['number'] * $multiplier($second);

            if (max($value, $other) > $maxAmount) {
                return;
            }

            $state->priceMin = (int) round(min($value, $other));
            $state->priceMax = (int) round(max($value, $other));

            return;
        }

        if ($value > $maxAmount) {
            return;
        }

        if ($operator === 'max') {
            $state->priceMax = (int) round($value);
        } elseif ($operator === 'min') {
            $state->priceMin = (int) round($value);
        } elseif ($first['band']) {
            $state->priceMin = (int) round($value);
            $state->priceMax = (int) round(($first['number'] + self::bandStep($first['raw'])) * $multiplier($first)) - 1;
        } else {
            $tolerance = (float) $this->dictionary->config('price_tolerance', 0.15);
            $state->priceMin = (int) round($value * (1 - $tolerance));
            $state->priceMax = (int) round($value * (1 + $tolerance));
            $state->priceIsApproximate = true;
        }
    }

    /**
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}  $first
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}|null  $second
     */
    private function applyWeight(ParserState $state, array $first, ?array $second, ?string $operator): void
    {
        if ($state->weightMin !== null || $state->weightMax !== null) {
            return;
        }

        $value = $first['number'];

        if ($second !== null) {
            $state->weightMin = min($value, $second['number']);
            $state->weightMax = max($value, $second['number']);
        } elseif ($operator === 'max') {
            $state->weightMax = $value;
        } elseif ($operator === 'min') {
            $state->weightMin = $value;
        } elseif ($first['band']) {
            $state->weightMin = $value;
            $state->weightMax = round($value + self::bandStep($first['raw']) - 0.01, 2);
        } else {
            $tolerance = (float) $this->dictionary->config('weight_tolerance', 0.10);
            $state->weightMin = round($value * (1 - $tolerance), 2);
            $state->weightMax = round($value * (1 + $tolerance), 2);
        }
    }

    /**
     * Ages are months on birth_date. "2 tahun" → 24–35 months, "8 bulan" → 7–9, "1-2 tahun" → 12–35.
     *
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}  $first
     * @param  array{number: float, raw: string, unit: ?string, band: bool, end: int}|null  $second
     */
    private function applyAge(ParserState $state, array $first, ?array $second, ?string $unit, ?string $operator): void
    {
        if ($state->ageMinMonths !== null || $state->ageMaxMonths !== null) {
            return;
        }

        $inYears = fn (array $amount): bool => match ($amount['unit'] ?? $unit) {
            'year' => true,
            'month' => false,
            default => $amount['number'] <= 10,
        };
        $months = fn (array $amount): int => (int) floor($inYears($amount) ? $amount['number'] * 12 : $amount['number']);

        if ($second !== null) {
            [$low, $high] = $first['number'] <= $second['number'] ? [$first, $second] : [$second, $first];
            $state->ageMinMonths = $months($low);
            $state->ageMaxMonths = $months($high) + ($inYears($high) ? 11 : 0);
        } elseif ($operator === 'max') {
            $state->ageMaxMonths = $months($first);
        } elseif ($operator === 'min') {
            $state->ageMinMonths = $months($first);
        } elseif ($inYears($first)) {
            $state->ageMinMonths = $months($first);
            $state->ageMaxMonths = $months($first) + 11;
        } else {
            $state->ageMinMonths = max(0, $months($first) - 1);
            $state->ageMaxMonths = $months($first) + 1;
        }
    }

    /**
     * Width of a "-an" band: "40an" → 10 (40–49), "300an" → 100, "3 jutaan" → 1 (3–3,99 jt), "2,5 jutaan" → 0,1.
     */
    private static function bandStep(string $raw): float
    {
        if (preg_match('/[.,](\d+)$/', $raw, $matches) === 1 && strlen($matches[1]) !== 3) {
            return 10 ** -strlen($matches[1]);
        }

        $digits = (string) (int) self::parseNumber($raw, false);

        if ($digits === '0' || strlen($digits) < 2) {
            return 1;
        }

        $trailingZeros = strlen($digits) - strlen(rtrim($digits, '0'));

        return 10 ** $trailingZeros;
    }

    private function finish(string $original, string $normalized, ParserState $state): ParsedSearchQuery
    {
        $species = count($state->species) === 1 ? reset($state->species) : null;
        $gender = count($state->genders) === 1 ? reset($state->genders) : null;
        $breeds = array_values($state->breeds);

        if ($species !== null) {
            $sameSpecies = array_values(array_filter($breeds, fn (SearchBreed $breed): bool => $breed->species === $species));
            $breeds = $sameSpecies !== [] ? $sameSpecies : $breeds;
        }

        $ageMin = $state->ageMinMonths;
        $ageMax = $state->ageMaxMonths;

        if ($ageMin === null && $ageMax === null) {
            if ($state->ageWord === 'adult') {
                $ageMin = $species?->qurbanMinAgeMonths() ?? (int) $this->dictionary->config('adult_min_months', 12);
            } elseif ($state->ageWord === 'young') {
                $ageMax = (int) $this->dictionary->config('young_max_months', 8);
            }
        }

        $terms = [];

        foreach ($state->tokens as $token) {
            if ($token['role'] === ParsedSearchQuery::ROLE_TERM && ! in_array($token['text'], $terms, true)) {
                $terms[] = $token['text'];
            }
        }

        return new ParsedSearchQuery(
            original: $original,
            normalized: $normalized,
            tokens: $state->tokens,
            species: $species,
            breeds: $breeds,
            gender: $gender,
            status: $state->status === AnimalStatus::Sold ? null : $state->status,
            wantsQurban: $state->qurban,
            sort: $state->sort,
            priceMin: $state->priceMin,
            priceMax: $state->priceMax,
            priceIsApproximate: $state->priceIsApproximate,
            weightMin: $state->weightMin,
            weightMax: $state->weightMax,
            ageMinMonths: $ageMin,
            ageMaxMonths: $ageMax,
            code: $state->code,
            codeLabel: $state->codeLabel,
            terms: $terms,
            corrections: $this->corrections($terms),
            mentionsSheep: $state->sheep,
            asksForSold: $state->status === AnimalStatus::Sold,
        );
    }

    /**
     * Misspelled terms → closest dictionary word (Levenshtein ≤1 for 4–5 letters, ≤2 for 6+).
     *
     * @param  list<string>  $terms
     * @return array<string, string>
     */
    private function corrections(array $terms): array
    {
        $settings = (array) $this->dictionary->config('typo', []);
        $minLength = (int) ($settings['min_length'] ?? 4);
        $longFrom = (int) ($settings['long_from'] ?? 6);
        $corrections = [];
        $vocabulary = null;

        foreach ($terms as $term) {
            $length = mb_strlen($term);

            if ($length < $minLength || preg_match('/^\p{L}+$/u', $term) !== 1 || $this->dictionary->isKnownWord($term)) {
                continue;
            }

            $vocabulary ??= $this->dictionary->typoVocabulary();
            $maxDistance = $length >= $longFrom ? (int) ($settings['max_distance_long'] ?? 2) : (int) ($settings['max_distance_short'] ?? 1);
            $best = null;
            $bestScore = null;

            foreach ($vocabulary as $word) {
                if (abs(mb_strlen($word) - $length) > $maxDistance || mb_strlen($word) < $minLength - 1) {
                    continue;
                }

                $distance = levenshtein($term, $word);

                if ($distance === 0 || $distance > $maxDistance) {
                    continue;
                }

                similar_text($term, $word, $similarity);
                $score = [
                    $distance,
                    $term[0] === $word[0] ? 0 : 1,
                    metaphone($term) === metaphone($word) ? 0 : 1,
                    -$similarity,
                    $word,
                ];

                if ($bestScore === null || $score < $bestScore) {
                    $best = $word;
                    $bestScore = $score;
                }
            }

            if ($best !== null) {
                $corrections[$term] = $best;
            }
        }

        return $corrections;
    }
}
