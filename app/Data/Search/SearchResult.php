<?php

namespace App\Data\Search;

use App\Enums\Species;
use App\Models\Animal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Outcome of one public search: the page of animals plus everything the page explains to the
 * visitor (what we understood, typo suggestion, relaxed results, hints, species facets).
 */
final readonly class SearchResult
{
    /**
     * @param  LengthAwarePaginator<int, Animal>  $animals
     * @param  list<array{key: string, label: string, remove_query: string}>  $interpretation
     * @param  array{query: string, applied: bool}|null  $suggestion
     * @param  list<array{value: string, label: string, count: int}>  $facets
     * @param  Species|null  $otherSpecies  the species the words asked for when it differs from the page's scope
     */
    public function __construct(
        public string $query,
        public ParsedSearchQuery $parsed,
        public LengthAwarePaginator $animals,
        public array $interpretation = [],
        public ?array $suggestion = null,
        public bool $relaxed = false,
        public ?string $hint = null,
        public array $facets = [],
        public ?Species $otherSpecies = null,
    ) {}

    public function isEmptyQuery(): bool
    {
        return $this->parsed->isEmpty();
    }
}
