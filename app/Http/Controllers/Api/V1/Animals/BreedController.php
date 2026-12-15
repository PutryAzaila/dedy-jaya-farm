<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\IndexBreedsRequest;
use App\Http\Requests\Api\V1\Animals\StoreBreedRequest;
use App\Http\Resources\V1\Admin\BreedResource;
use App\Services\Animals\BreedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Breed list for the animal form combobox, and "Tambah ras" from that combobox.
 */
class BreedController extends ApiController
{
    public function __construct(private readonly BreedService $breeds) {}

    public function index(IndexBreedsRequest $request): AnonymousResourceCollection
    {
        return BreedResource::collection($this->breeds->forSpecies($request->species(), $request->term()));
    }

    public function store(StoreBreedRequest $request): JsonResponse
    {
        [$breed, $created] = $this->breeds->findOrCreate($request->species(), $request->validated('name'));

        return BreedResource::make($breed)
            ->additional(['message' => $created ? "Ras \"{$breed->name}\" sudah ditambahkan." : "Ras \"{$breed->name}\" sudah ada, langsung dipilih."])
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }
}
