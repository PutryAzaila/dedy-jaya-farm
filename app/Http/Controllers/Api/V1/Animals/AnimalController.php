<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\IndexAnimalsRequest;
use App\Http\Requests\Api\V1\Animals\StoreAnimalRequest;
use App\Http\Requests\Api\V1\Animals\UpdateAnimalRequest;
use App\Http\Resources\V1\Admin\AnimalResource;
use App\Models\Animal;
use App\Services\Animals\AnimalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Dashboard animal register: list (+ status chip counts), create, detail, edit, move to trash.
 */
class AnimalController extends ApiController
{
    public function __construct(private readonly AnimalService $animals) {}

    public function index(IndexAnimalsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->filters();

        return AnimalResource::collection($this->animals->list($filters))
            ->additional(['meta' => ['status_counts' => $this->animals->statusCounts($filters)]]);
    }

    public function store(StoreAnimalRequest $request): JsonResponse
    {
        $animal = $this->animals->create($request->validated(), $request->user());

        return AnimalResource::make($animal)
            ->additional(['message' => "{$animal->species->label()} {$this->nameWithTag($animal)} berhasil ditambahkan."])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Admin detail: requires dashboard:animals:view (the policy's "view" ability also lets anyone see
     * published animals, which is right for public pages but not for this admin shape).
     */
    public function show(Animal $animal): AnimalResource
    {
        Gate::authorize('viewAny', Animal::class);

        return AnimalResource::make($this->animals->detail($animal));
    }

    public function update(UpdateAnimalRequest $request, Animal $animal): AnimalResource
    {
        $animal = $this->animals->update($animal, $request->validated());

        return AnimalResource::make($animal)
            ->additional(['message' => "Perubahan data {$animal->species->label()} {$this->nameWithTag($animal)} sudah disimpan."]);
    }

    public function destroy(Animal $animal): JsonResponse
    {
        Gate::authorize('delete', $animal);

        $this->animals->delete($animal);

        return $this->message("{$animal->display_name} dipindahkan ke Sampah. Anda masih bisa memulihkannya.");
    }

    /**
     * "Bima (DJF-1001)" or just "DJF-1001" when the animal has no name.
     */
    private function nameWithTag(Animal $animal): string
    {
        return $animal->name ? "{$animal->name} ({$animal->tag_number})" : $animal->tag_number;
    }
}
