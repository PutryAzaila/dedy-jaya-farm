<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Public\ListPublicAnimalsRequest;
use App\Http\Resources\V1\Public\PublicAnimalCardResource;
use App\Http\Resources\V1\Public\PublicAnimalResource;
use App\Http\Resources\V1\Public\PublicHealthRecordResource;
use App\Http\Resources\V1\Public\PublicWeightRecordResource;
use App\Models\WeightRecord;
use App\Services\Public\PublicCatalogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public catalog API (no auth). Hidden animals (unpublished, archived, deleted) answer 404.
 */
class PublicAnimalController extends ApiController
{
    public function __construct(private readonly PublicCatalogService $catalog) {}

    public function index(ListPublicAnimalsRequest $request): AnonymousResourceCollection
    {
        return PublicAnimalCardResource::collection(
            $this->catalog->catalog($request->filters(), $request->url()),
        );
    }

    public function show(string $slug): PublicAnimalResource
    {
        $animal = $this->catalog->findVisible($slug);
        $this->catalog->weights($animal);

        return new PublicAnimalResource($animal);
    }

    public function weights(string $slug): AnonymousResourceCollection
    {
        $records = $this->catalog->weights($this->catalog->findVisible($slug));
        $previous = null;

        $resources = $records->map(function (WeightRecord $record) use (&$previous): PublicWeightRecordResource {
            $resource = (new PublicWeightRecordResource($record))->withPrevious($previous);
            $previous = (float) $record->weight_kg;

            return $resource;
        });

        return PublicWeightRecordResource::collection($resources);
    }

    public function health(string $slug): AnonymousResourceCollection
    {
        return PublicHealthRecordResource::collection(
            $this->catalog->health($this->catalog->findVisible($slug)),
        );
    }
}
