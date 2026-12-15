<?php

namespace App\Http\Resources\V1\Search;

use App\Data\Search\SearchSuggestions;
use App\Enums\Species;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Support\CatalogUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Typeahead: {query, completions[{label, query, url, species}], animals[card], interpretation, suggestion,
 * search_url, species, species_counts}. URLs go straight to /sapi or /kambing when the words name a
 * species; otherwise to /cari, which picks the page (the hero offers "Cari di Sapi / Cari di Kambing").
 *
 * @property-read SearchSuggestions $resource
 */
class SearchSuggestionsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $suggestions = $this->resource;

        return [
            'query' => $suggestions->query,
            'completions' => array_map(fn (array $completion): array => [
                'label' => $completion['label'],
                'query' => $completion['query'],
                'url' => $this->searchUrl($completion['query'], $completion['species'] ?? null),
                'species' => ($completion['species'] ?? null)?->value,
            ], $suggestions->completions),
            'animals' => PublicAnimalCardResource::collection($suggestions->animals)->resolve($request),
            'interpretation' => $suggestions->interpretation,
            'suggestion' => $suggestions->suggestion,
            'search_url' => $this->searchUrl($suggestions->query, $suggestions->species),
            'species' => $suggestions->species?->value,
            'species_counts' => (object) $suggestions->speciesCounts,
        ];
    }

    private function searchUrl(string $query, ?Species $species): string
    {
        return $species === null
            ? route('search', array_filter(['q' => $query]))
            : CatalogUrl::species($species, $query);
    }
}
