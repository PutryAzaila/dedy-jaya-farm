<?php

namespace App\Data\Search;

use App\Models\Animal;

/**
 * Typeahead payload: query completions, a few matching animals and a typo suggestion.
 */
final readonly class SearchSuggestions
{
    /**
     * @param  list<array{label: string, query: string}>  $completions
     * @param  list<Animal>  $animals
     * @param  list<array{key: string, label: string, remove_query: string}>  $interpretation
     */
    public function __construct(
        public string $query,
        public array $completions = [],
        public array $animals = [],
        public array $interpretation = [],
        public ?string $suggestion = null,
    ) {}
}
