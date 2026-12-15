<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\ArchiveAnimalRequest;
use App\Http\Resources\V1\Admin\AnimalResource;
use App\Models\Animal;
use App\Services\Animals\AnimalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Archive (mati / dipotong / lainnya) and bring back from the archive.
 */
class AnimalArchiveController extends ApiController
{
    public function __construct(private readonly AnimalService $animals) {}

    public function store(ArchiveAnimalRequest $request, Animal $animal): AnimalResource
    {
        $animal = $this->animals->archive($animal, $request->reason(), $request->validated('note'), $request->user());

        return AnimalResource::make($animal)
            ->additional(['message' => "{$animal->display_name} sudah diarsipkan ({$request->reason()->label()})."]);
    }

    public function destroy(Request $request, Animal $animal): AnimalResource
    {
        Gate::authorize('archive', $animal);

        $animal = $this->animals->unarchive($animal, $request->user());

        return AnimalResource::make($animal)
            ->additional(['message' => "{$animal->display_name} dikembalikan ke daftar ternak tersedia."]);
    }
}
