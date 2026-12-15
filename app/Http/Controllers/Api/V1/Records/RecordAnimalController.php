<?php

namespace App\Http\Controllers\Api\V1\Records;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Records\RecordAnimalIndexRequest;
use App\Http\Resources\V1\Records\RecordAnimalResource;
use App\Models\Animal;
use App\Repositories\Contracts\RecordAnimalRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Animal picker for the quick record flows (search by tag, name or scanned QR code).
 */
class RecordAnimalController extends ApiController
{
    public const int PER_PAGE = 20;

    public function __construct(private readonly RecordAnimalRepository $animals) {}

    public function index(RecordAnimalIndexRequest $request): AnonymousResourceCollection
    {
        return RecordAnimalResource::collection(
            $this->animals->paginateForPicker($request->search(), $request->species(), self::PER_PAGE),
        );
    }

    public function show(Animal $animal): RecordAnimalResource
    {
        Gate::authorize('view-record-picker');

        return new RecordAnimalResource($this->animals->loadForPicker($animal));
    }
}
