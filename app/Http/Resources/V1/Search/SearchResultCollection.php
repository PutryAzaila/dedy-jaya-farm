<?php

namespace App\Http\Resources\V1\Search;

use App\Data\Search\SearchResult;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Services\Search\AnimalSearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Paginated public animal cards (data/links/meta) plus the search explanation at the top level:
 * query, interpretation chips, suggestion {query, applied}, relaxed + relaxed_message, hint,
 * facets [{value, label, count}] and example queries.
 */
class SearchResultCollection extends ResourceCollection
{
    public $collects = PublicAnimalCardResource::class;

    public function __construct(private readonly SearchResult $result)
    {
        parent::__construct($result->animals);
    }

    /**
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return $this->explanation();
    }

    /**
     * @return array{query: string, interpretation: list<array{key: string, label: string, remove_query: string}>, suggestion: array{query: string, applied: bool}|null, relaxed: bool, relaxed_message: ?string, hint: ?string, facets: list<array{value: string, label: string, count: int}>, examples: list<string>}
     */
    public function explanation(): array
    {
        return [
            'query' => $this->result->query,
            'interpretation' => $this->result->interpretation,
            'suggestion' => $this->result->suggestion,
            'relaxed' => $this->result->relaxed,
            'relaxed_message' => $this->result->relaxed ? AnimalSearchService::RELAXED_MESSAGE : null,
            'hint' => $this->result->hint,
            'facets' => $this->result->facets,
            'examples' => array_values((array) config('search.examples', [])),
        ];
    }
}
