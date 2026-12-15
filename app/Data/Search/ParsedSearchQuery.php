<?php

namespace App\Data\Search;

use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\SearchSort;
use App\Enums\Species;

/**
 * What a visitor's search words mean, as produced by App\Services\Search\SearchQueryParser.
 *
 * Every normalised token keeps the role it played (species, breed, price, term, stop, …) so a
 * filter chip can be removed by rebuilding the query without the tokens of that role.
 */
final readonly class ParsedSearchQuery
{
    public const string ROLE_STOP = 'stop';

    public const string ROLE_TERM = 'term';

    /**
     * @param  list<array{text: string, role: string}>  $tokens
     * @param  list<SearchBreed>  $breeds
     * @param  list<string>  $terms  free-text words; every one must match (AND)
     * @param  array<string, string>  $corrections  misspelled term => suggested word
     */
    public function __construct(
        public string $original = '',
        public string $normalized = '',
        public array $tokens = [],
        public ?Species $species = null,
        public array $breeds = [],
        public ?Gender $gender = null,
        public ?AnimalStatus $status = null,
        public bool $wantsQurban = false,
        public ?SearchSort $sort = null,
        public ?int $priceMin = null,
        public ?int $priceMax = null,
        public bool $priceIsApproximate = false,
        public ?float $weightMin = null,
        public ?float $weightMax = null,
        public ?int $ageMinMonths = null,
        public ?int $ageMaxMonths = null,
        public ?string $code = null,
        public ?string $codeLabel = null,
        public array $terms = [],
        public array $corrections = [],
        public bool $mentionsSheep = false,
        public bool $asksForSold = false,
    ) {}

    /**
     * True when the words gave nothing to search on (empty, whitespace, only stopwords).
     */
    public function isEmpty(): bool
    {
        return ! $this->hasFilters() && $this->terms === [] && $this->sort === null;
    }

    public function hasFilters(): bool
    {
        return $this->species !== null
            || $this->breeds !== []
            || $this->gender !== null
            || $this->status !== null
            || $this->wantsQurban
            || $this->priceMin !== null
            || $this->priceMax !== null
            || $this->weightMin !== null
            || $this->weightMax !== null
            || $this->ageMinMonths !== null
            || $this->ageMaxMonths !== null
            || $this->code !== null;
    }

    /**
     * @return list<int>
     */
    public function breedIds(): array
    {
        return array_map(fn (SearchBreed $breed): int => $breed->id, $this->breeds);
    }

    /**
     * The meaningful words of the query (stopwords dropped), e.g. "sapi limousin di bawah 25 jt".
     */
    public function cleanQuery(): string
    {
        return $this->rebuild(fn (array $token, int $index): bool => true);
    }

    /**
     * The query without every token of the given role, e.g. withoutRole('gender').
     */
    public function withoutRole(string $role): string
    {
        return $this->rebuild(fn (array $token, int $index): bool => $token['role'] !== $role);
    }

    /**
     * The query without one token (used to remove a single free-text chip).
     */
    public function withoutToken(int $tokenIndex): string
    {
        return $this->rebuild(fn (array $token, int $index): bool => $index !== $tokenIndex);
    }

    /**
     * "Maksud Anda" query with every misspelled term replaced, or null when nothing looked misspelled.
     */
    public function suggestedQuery(): ?string
    {
        if ($this->corrections === []) {
            return null;
        }

        $words = [];

        foreach ($this->tokens as $token) {
            if ($token['role'] === self::ROLE_STOP) {
                continue;
            }

            $words[] = $token['role'] === self::ROLE_TERM
                ? ($this->corrections[$token['text']] ?? $token['text'])
                : $token['text'];
        }

        return implode(' ', $words);
    }

    /**
     * @param  callable(array{text: string, role: string}, int): bool  $keep
     */
    private function rebuild(callable $keep): string
    {
        $words = [];

        foreach ($this->tokens as $index => $token) {
            if ($token['role'] !== self::ROLE_STOP && $keep($token, $index)) {
                $words[] = $token['text'];
            }
        }

        return implode(' ', $words);
    }
}
