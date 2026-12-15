<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\ReorderAnimalPhotosRequest;
use App\Http\Requests\Api\V1\Animals\StoreAnimalPhotosRequest;
use App\Http\Resources\V1\Admin\AnimalPhotoResource;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Services\Animals\AnimalPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Animal gallery. Photo routes are scoped to the animal (a foreign photo id is a 404).
 */
class AnimalPhotoController extends ApiController
{
    public function __construct(private readonly AnimalPhotoService $photos) {}

    public function index(Animal $animal): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Animal::class);

        return AnimalPhotoResource::collection($this->photos->list($animal));
    }

    public function store(StoreAnimalPhotosRequest $request, Animal $animal): JsonResponse
    {
        $created = $this->photos->upload($animal, $request->photos());

        return AnimalPhotoResource::collection($created)
            ->additional(['message' => "{$created->count()} foto berhasil diunggah."])
            ->response()
            ->setStatusCode(201);
    }

    public function reorder(ReorderAnimalPhotosRequest $request, Animal $animal): AnonymousResourceCollection
    {
        return AnimalPhotoResource::collection($this->photos->reorder($animal, $request->orderedIds()))
            ->additional(['message' => 'Urutan foto sudah disimpan.']);
    }

    public function cover(Animal $animal, AnimalPhoto $photo): JsonResponse
    {
        Gate::authorize(PermissionKey::AnimalPhotosManage->value);

        $this->photos->setCover($animal, $photo);

        return $this->message('Foto sampul sudah diganti.');
    }

    public function destroy(Animal $animal, AnimalPhoto $photo): JsonResponse
    {
        Gate::authorize(PermissionKey::AnimalPhotosManage->value);

        $this->photos->delete($animal, $photo);

        return $this->message('Foto sudah dihapus.');
    }
}
