<?php

namespace App\Http\Controllers\Api\V1\Search;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Search\SearchRequest;
use App\Http\Requests\Api\V1\Search\SuggestRequest;
use App\Http\Resources\V1\Search\SearchResultCollection;
use App\Http\Resources\V1\Search\SearchSuggestionsResource;
use App\Services\Search\AnimalSearchService;

class SearchController extends ApiController
{
    public function __construct(private readonly AnimalSearchService $search) {}

    /**
     * GET /api/v1/search?q=&page= — smart search over available and booked animals.
     */
    public function index(SearchRequest $request): SearchResultCollection
    {
        return new SearchResultCollection($this->search->search($request->searchQuery(), $request->page()));
    }

    /**
     * GET /api/v1/search/suggest?q= — typeahead completions and a few matching animals.
     */
    public function suggest(SuggestRequest $request): SearchSuggestionsResource
    {
        return new SearchSuggestionsResource($this->search->suggest($request->searchQuery()));
    }
}
