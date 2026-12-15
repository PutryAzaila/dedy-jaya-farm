<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Public\ListPublicBreedsRequest;
use App\Http\Resources\V1\Public\PublicBreedResource;
use App\Services\Public\PublicCatalogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicBreedController extends ApiController
{
    public function __construct(private readonly PublicCatalogService $catalog) {}

    public function index(ListPublicBreedsRequest $request): AnonymousResourceCollection
    {
        return PublicBreedResource::collection($this->catalog->breeds($request->species()));
    }
}
