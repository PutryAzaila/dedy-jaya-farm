<?php

namespace App\Data\Search;

use App\Enums\Species;
use App\Models\Animal;

/**
 * Typeahead payload: query completions, a few matching animals and a typo suggestion.
 */
final readonly class SearchSuggestions
{
    /**
     * @param  list<array{label: string, query: string, species?: ?Species}>  $completions
     * @param  list<Animal>  $animals
     * @param  list<array{key: string, label: string, remove_query: string}>  $interpretation
     * @param  array<string, int>  $speciesCounts  matches per species value when the words name no species
     */
    public function __construct(
        public string $query,
        public array $completions = [],
        public array $animals = [],
        public array $interpretation = [],
        public ?string $suggestion = null,
        public ?Species $species = null,
        public array $speciesCounts = [],
    ) {}
}
