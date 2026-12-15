<?php

namespace App\Http\Resources\V1\Search;

use App\Data\Search\SearchSuggestions;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Typeahead: {query, completions[{label, query, url}], animals[card], interpretation, suggestion, search_url}.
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
                'url' => route('search', ['q' => $completion['query']]),
            ], $suggestions->completions),
            'animals' => PublicAnimalCardResource::collection($suggestions->animals)->resolve($request),
            'interpretation' => $suggestions->interpretation,
            'suggestion' => $suggestions->suggestion,
            'search_url' => route('search', array_filter(['q' => $suggestions->query])),
        ];
    }
}
