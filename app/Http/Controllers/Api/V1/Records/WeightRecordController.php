<?php

namespace App\Http\Controllers\Api\V1\Records;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Records\StoreWeightRecordRequest;
use App\Http\Requests\Api\V1\Records\UpdateWeightRecordRequest;
use App\Http\Resources\V1\Records\WeightRecordResource;
use App\Models\Animal;
use App\Models\WeightRecord;
use App\Services\Records\RecordFormat;
use App\Services\Records\WeightRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Weighings of an animal: list with progress summary, record, correct, delete + undo.
 */
class WeightRecordController extends ApiController
{
    public function __construct(private readonly WeightRecordService $weights) {}

    public function index(Request $request, Animal $animal): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', WeightRecord::class);

        ['records' => $records, 'progress' => $progress] = $this->weights->history($animal);

        $collection = WeightRecordResource::collection($records);
        $collection->collection->each(fn (WeightRecordResource $resource) => $resource->withProgress($progress->changeFor($resource->resource->id)));

        $summary = $progress->summary();
        $lastDate = $summary['latest']['weighed_at'] ?? null;

        return $collection->additional([
            'summary' => [
                ...$summary,
                'days_since_last_weighing' => $lastDate === null ? null : (int) now()->startOfDay()->diffInDays(now()->parse($lastDate)->startOfDay(), true),
                'max_weight_kg' => $animal->species->maxWeightKg(),
            ],
            'can' => [
                'create' => (bool) $request->user()?->can(PermissionKey::WeightsCreate->value),
                'update' => (bool) $request->user()?->can(PermissionKey::WeightsUpdate->value),
                'delete' => (bool) $request->user()?->can(PermissionKey::WeightsDelete->value),
            ],
        ]);
    }

    public function store(StoreWeightRecordRequest $request, Animal $animal): JsonResponse
    {
        $record = $this->weights->record(
            $animal,
            $request->safe()->only(['weighed_at', 'weight_kg', 'note', 'youtube_url']),
            $request->file('photo'),
            $request->user(),
        );

        return (new WeightRecordResource($record))
            ->withProgress($this->weights->progressFor($record))
            ->additional(['message' => 'Bobot '.RecordFormat::kg($record->weight_kg).' untuk '.$animal->display_name.' tersimpan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateWeightRecordRequest $request, WeightRecord $weightRecord): WeightRecordResource
    {
        $record = $this->weights->update(
            $weightRecord,
            $request->safe()->only(['weighed_at', 'weight_kg', 'note', 'youtube_url', 'remove_photo']),
            $request->file('photo'),
        );

        return (new WeightRecordResource($record))
            ->withProgress($this->weights->progressFor($record))
            ->additional(['message' => 'Catatan timbang diperbarui.']);
    }

    public function destroy(WeightRecord $weightRecord): WeightRecordResource
    {
        Gate::authorize('delete', $weightRecord);

        $this->weights->delete($weightRecord);

        return (new WeightRecordResource($weightRecord))
            ->additional(['message' => 'Catatan timbang '.RecordFormat::date($weightRecord->weighed_at).' dihapus.']);
    }

    public function restore(WeightRecord $deletedWeightRecord): WeightRecordResource
    {
        Gate::authorize('restore', $deletedWeightRecord);

        $record = $this->weights->restore($deletedWeightRecord);

        return (new WeightRecordResource($record))
            ->withProgress($this->weights->progressFor($record))
            ->additional(['message' => 'Catatan timbang dikembalikan.']);
    }
}
