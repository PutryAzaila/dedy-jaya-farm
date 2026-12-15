<?php

namespace App\Services\Search;

use App\Data\Search\SearchBreed;
use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;

/**
 * Phrase lookup tables built from config/search.php plus the breeds table (names + aliases)
 * and optional extra words (animal names) used only for typo suggestions.
 *
 * Pure PHP: no container, no database. Phrases are lowercase, space separated, and matched
 * longest first against normalised tokens.
 */
final class SearchDictionary
{
    public const string TYPE_SPECIES = 'species';

    public const string TYPE_SHEEP = 'sheep';

    public const string TYPE_BREED = 'breed';

    public const string TYPE_GENDER = 'gender';

    public const string TYPE_STATUS = 'status';

    public const string TYPE_QURBAN = 'qurban';

    public const string TYPE_SORT = 'sort';

    public const string TYPE_AGE_WORD = 'age_word';

    public const string TYPE_STOP = 'stop';

    /** @var array<string, list<array{type: string, value: mixed}>> */
    private array $phrases = [];

    /** @var array<string, list<array{type: string, value: string}>> context / operator / approx / opener words */
    private array $prefixes = [];

    /** @var array<string, string> unit phrase => million|thousand|kg|year|month */
    private array $units = [];

    /** @var array<string, string> phrase => min|max, written after the amount */
    private array $postfixOperators = [];

    /** @var array<string, true> */
    private array $codeWords = [];

    /** @var array<string, true> */
    private array $rangeWords = [];

    /** @var array<string, true> every single word appearing anywhere in the dictionaries */
    private array $knownWords = [];

    /** @var array<string, true> words a misspelling may be corrected to */
    private array $typoVocabulary = [];

    /** @var array<string, true> */
    private array $nonCodePrefixes = [];

    private int $longestPhrase = 1;

    /**
     * @param  array<string, mixed>  $config  contents of config/search.php
     * @param  list<SearchBreed>  $breeds
     * @param  list<string>  $extraWords  e.g. animal names, only used for typo suggestions
     */
    public function __construct(private readonly array $config, private readonly array $breeds = [], array $extraWords = [])
    {
        $this->buildPhrases();
        $this->buildNumberWords();

        foreach ($extraWords as $phrase) {
            foreach (explode(' ', self::phraseKey($phrase)) as $word) {
                if ($word !== '' && preg_match('/^\p{L}+$/u', $word) === 1) {
                    $this->knownWords[$word] = true;
                    $this->typoVocabulary[$word] = true;
                }
            }
        }

        foreach ((array) ($config['non_code_prefixes'] ?? []) as $prefix) {
            $this->nonCodePrefixes[$prefix] = true;
        }
    }

    /**
     * Normalise a dictionary phrase the same way the parser normalises tokens.
     */
    public static function phraseKey(string $phrase): string
    {
        $phrase = mb_strtolower(trim($phrase));
        $phrase = preg_replace('/[^\p{L}\p{N}<>\-\s]+/u', ' ', $phrase) ?? $phrase;
        $phrase = preg_replace('/(?<=\p{L})-(?=\p{L})/u', ' ', $phrase) ?? $phrase;

        return trim(preg_replace('/\s+/u', ' ', $phrase) ?? $phrase);
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * @return list<SearchBreed>
     */
    public function breeds(): array
    {
        return $this->breeds;
    }

    /**
     * Longest dictionary phrase starting at $index.
     *
     * @param  list<string>  $tokens
     * @return array{length: int, entries: list<array{type: string, value: mixed}>}|null
     */
    public function matchPhrase(array $tokens, int $index): ?array
    {
        $match = $this->longest($this->phrases, $tokens, $index);

        if ($match === null) {
            return null;
        }

        $meaningful = array_values(array_filter(
            $match['value'],
            fn (array $entry): bool => $entry['type'] !== self::TYPE_STOP,
        ));

        return ['length' => $match['length'], 'entries' => $meaningful !== [] ? $meaningful : $match['value']];
    }

    /**
     * Context / operator / approximation / range-opener words starting at $index.
     *
     * @param  list<string>  $tokens
     * @return array{length: int, entries: list<array{type: string, value: string}>}|null
     */
    public function matchPrefix(array $tokens, int $index): ?array
    {
        $match = $this->longest($this->prefixes, $tokens, $index);

        return $match === null ? null : ['length' => $match['length'], 'entries' => $match['value']];
    }

    /**
     * A unit starting at $index. "jutaan"/"kiloan" style words count as the unit plus a band ("-an").
     *
     * @param  list<string>  $tokens
     * @return array{length: int, unit: string, band: bool}|null
     */
    public function matchUnit(array $tokens, int $index): ?array
    {
        $match = $this->longest($this->units, $tokens, $index);

        if ($match !== null) {
            return ['length' => $match['length'], 'unit' => $match['value'], 'band' => false];
        }

        $token = $tokens[$index] ?? '';

        if (mb_strlen($token) > 3 && str_ends_with($token, 'an')) {
            $base = mb_substr($token, 0, -2);

            if (isset($this->units[$base])) {
                return ['length' => 1, 'unit' => $this->units[$base], 'band' => true];
            }
        }

        return null;
    }

    /**
     * "ke atas" / "ke bawah" written after an amount.
     *
     * @param  list<string>  $tokens
     * @return array{length: int, operator: string}|null
     */
    public function matchPostfixOperator(array $tokens, int $index): ?array
    {
        $match = $this->longest($this->postfixOperators, $tokens, $index);

        return $match === null ? null : ['length' => $match['length'], 'operator' => $match['value']];
    }

    /**
     * @param  list<string>  $tokens
     */
    public function matchCodeWord(array $tokens, int $index): ?int
    {
        return $this->longest($this->codeWords, $tokens, $index)['length'] ?? null;
    }

    /**
     * @param  list<string>  $tokens
     */
    public function matchRangeWord(array $tokens, int $index): ?int
    {
        return $this->longest($this->rangeWords, $tokens, $index)['length'] ?? null;
    }

    public function isKnownWord(string $word): bool
    {
        return isset($this->knownWords[$word]);
    }

    public function isNonCodePrefix(string $prefix): bool
    {
        return isset($this->nonCodePrefixes[$prefix]) || isset($this->knownWords[$prefix]);
    }

    /**
     * @return list<string>
     */
    public function typoVocabulary(): array
    {
        return array_map('strval', array_keys($this->typoVocabulary));
    }

    /**
     * Typeahead completions: species, every breed (label with species, e.g. "Sapi Limousin")
     * and qurban, each with the words/aliases a partial word may start with.
     *
     * @return list<array{label: string, query: string, words: list<string>}>
     */
    public function completions(): array
    {
        $completions = [];

        foreach (Species::cases() as $species) {
            $word = mb_strtolower($species->label());
            $completions[] = ['label' => $species->label(), 'query' => $word, 'words' => [$word]];
        }

        foreach ($this->breeds as $breed) {
            $speciesLabel = $breed->species->label();
            $label = str_starts_with(mb_strtolower($breed->name), mb_strtolower($speciesLabel))
                ? $breed->name
                : $speciesLabel.' '.$breed->name;
            $words = [self::phraseKey($breed->name), ...explode(' ', self::phraseKey($breed->name))];

            foreach ($breed->aliases as $alias) {
                $words[] = self::phraseKey($alias);
            }

            $completions[] = ['label' => $label, 'query' => self::phraseKey($label), 'words' => array_values(array_unique($words))];
        }

        $completions[] = ['label' => 'Siap qurban', 'query' => 'qurban', 'words' => ['qurban', 'kurban']];

        return $completions;
    }

    private function buildPhrases(): void
    {
        foreach ((array) ($this->config['species'] ?? []) as $species => $words) {
            $this->addPhrases($words, self::TYPE_SPECIES, Species::from($species), true);
        }

        $this->addPhrases($this->config['sheep'] ?? [], self::TYPE_SHEEP, Species::Goat, true);

        foreach ((array) ($this->config['gender'] ?? []) as $gender => $words) {
            $this->addPhrases($words, self::TYPE_GENDER, Gender::from($gender), true);
        }

        foreach ((array) ($this->config['status'] ?? []) as $status => $words) {
            $this->addPhrases($words, self::TYPE_STATUS, AnimalStatus::from($status), true);
        }

        $this->addPhrases($this->config['qurban'] ?? [], self::TYPE_QURBAN, true, true);

        foreach ((array) ($this->config['sort'] ?? []) as $sort => $words) {
            $this->addPhrases($words, self::TYPE_SORT, SearchSort::from($sort), true);
        }

        foreach ((array) ($this->config['age_words'] ?? []) as $word => [$kind, $species]) {
            $this->addPhrases([$word], self::TYPE_AGE_WORD, [
                'kind' => $kind,
                'species' => $species === null ? null : Species::from($species),
            ], true);
        }

        foreach ($this->breeds as $breed) {
            $this->addPhrases([$breed->name, ...$breed->aliases], self::TYPE_BREED, $breed, true);
        }

        $this->addPhrases($this->config['stopwords'] ?? [], self::TYPE_STOP, null, false);
    }

    private function buildNumberWords(): void
    {
        foreach ((array) ($this->config['units'] ?? []) as $unit => $words) {
            foreach ($words as $word) {
                $this->units[$this->remember(self::phraseKey($word))] = $unit;
            }
        }

        foreach ((array) ($this->config['context'] ?? []) as $kind => $words) {
            $this->addPrefixes($words, 'context', $kind);
        }

        foreach ((array) ($this->config['operators'] ?? []) as $kind => $words) {
            $this->addPrefixes($words, 'operator', $kind);
        }

        $this->addPrefixes($this->config['approx'] ?? [], 'approx', 'approx');

        foreach ((array) ($this->config['range_openers'] ?? []) as $word) {
            $this->addPrefixes([$word], 'opener', self::phraseKey($word));
        }

        foreach ((array) ($this->config['range_words'] ?? []) as $word) {
            $this->rangeWords[$this->remember(self::phraseKey($word))] = true;
        }

        foreach ((array) ($this->config['postfix_operators'] ?? []) as $operator => $words) {
            foreach ($words as $word) {
                $this->postfixOperators[$this->remember(self::phraseKey($word))] = $operator;
            }
        }

        foreach ((array) ($this->config['code_words'] ?? []) as $word) {
            $this->codeWords[$this->remember(self::phraseKey($word))] = true;
        }

        // Number words left alone (no amount after them) are filler: never search them as text.
        foreach ([...array_keys($this->prefixes), ...array_keys($this->postfixOperators), ...array_keys($this->codeWords), ...array_keys($this->rangeWords), ...array_keys($this->units)] as $phrase) {
            $this->phrases[$phrase][] = ['type' => self::TYPE_STOP, 'value' => null];
            $this->longestPhrase = max($this->longestPhrase, substr_count($phrase, ' ') + 1);
        }
    }

    /**
     * @param  iterable<string>  $words
     */
    private function addPhrases(iterable $words, string $type, mixed $value, bool $correctable): void
    {
        foreach ($words as $word) {
            $key = $this->remember(self::phraseKey($word), $correctable);

            if ($key === '') {
                continue;
            }

            $this->phrases[$key][] = ['type' => $type, 'value' => $value];
            $this->longestPhrase = max($this->longestPhrase, substr_count($key, ' ') + 1);
        }
    }

    /**
     * @param  iterable<string>  $words
     */
    private function addPrefixes(iterable $words, string $type, string $value): void
    {
        foreach ($words as $word) {
            $this->prefixes[$this->remember(self::phraseKey($word))][] = ['type' => $type, 'value' => $value];
        }
    }

    /**
     * Record every word of a phrase as known (and optionally as a typo target); returns the phrase.
     */
    private function remember(string $phrase, bool $correctable = false): string
    {
        foreach (explode(' ', $phrase) as $word) {
            if ($word === '') {
                continue;
            }

            $this->knownWords[$word] = true;

            if ($correctable && preg_match('/^\p{L}+$/u', $word) === 1) {
                $this->typoVocabulary[$word] = true;
            }
        }

        return $phrase;
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $table
     * @param  list<string>  $tokens
     * @return array{length: int, value: T}|null
     */
    private function longest(array $table, array $tokens, int $index): ?array
    {
        $maxLength = min($this->longestPhrase, count($tokens) - $index);

        for ($length = $maxLength; $length >= 1; $length--) {
            $phrase = implode(' ', array_slice($tokens, $index, $length));

            if (array_key_exists($phrase, $table)) {
                return ['length' => $length, 'value' => $table[$phrase]];
            }
        }

        return null;
    }
}
