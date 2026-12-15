<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\IndexBreedsRequest;
use App\Http\Requests\Api\V1\Animals\StoreBreedRequest;
use App\Http\Requests\Api\V1\Animals\UpdateBreedRequest;
use App\Http\Resources\V1\Admin\BreedResource;
use App\Models\Breed;
use App\Services\Animals\BreedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Breeds: lookup for the animal form combobox (and "Tambah ras" there) plus the breeds page
 * (create with aliases, edit, delete when unused).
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
        if ($request->isStrict()) {
            $breed = $this->breeds->createStrict($request->species(), $request->validated('name'), $request->aliases(), $request->sortOrder());

            return BreedResource::make($breed)
                ->additional(['message' => "Ras \"{$breed->name}\" sudah ditambahkan."])
                ->response()
                ->setStatusCode(201);
        }

        [$breed, $created] = $this->breeds->findOrCreate($request->species(), $request->validated('name'));

        return BreedResource::make($breed)
            ->additional(['message' => $created ? "Ras \"{$breed->name}\" sudah ditambahkan." : "Ras \"{$breed->name}\" sudah ada, langsung dipilih."])
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }

    public function update(UpdateBreedRequest $request, Breed $breed): JsonResponse
    {
        $breed = $this->breeds->update($breed, $request->validated('name'), $request->aliases(), $request->sortOrder());

        return BreedResource::make($breed)
            ->additional(['message' => "Ras \"{$breed->name}\" sudah disimpan."])
            ->response();
    }

    public function destroy(Breed $breed): JsonResponse
    {
        Gate::authorize('delete', $breed);

        $this->breeds->delete($breed);

        return $this->message("Ras \"{$breed->name}\" sudah dihapus.");
    }
}
