<?php

namespace App\Http\Controllers\Api\V1\Records;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Records\HealthTaskIndexRequest;
use App\Http\Resources\V1\Records\HealthRecordResource;
use App\Services\Records\HealthTaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * "Kesehatan & Jadwal" overview across all animals still on the farm.
 */
class HealthTaskController extends ApiController
{
    public function __construct(private readonly HealthTaskService $tasks) {}

    public function index(HealthTaskIndexRequest $request): AnonymousResourceCollection
    {
        $page = $this->tasks->list($request->group(), $request->species(), $request->search());

        $collection = HealthRecordResource::collection($page);
        $collection->collection->each(fn (HealthRecordResource $resource) => $resource->withAnimal());

        return $collection->additional(['group' => $request->group()->value]);
    }

    public function summary(HealthTaskIndexRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->tasks->summary($request->species(), $request->search())]);
    }
}
