<?php

namespace App\Http\Controllers\Api\V1\Records;

use App\Enums\PermissionKey;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Records\CompleteHealthTaskRequest;
use App\Http\Requests\Api\V1\Records\SkipHealthTaskRequest;
use App\Http\Requests\Api\V1\Records\StoreHealthRecordRequest;
use App\Http\Requests\Api\V1\Records\UpdateHealthRecordRequest;
use App\Http\Resources\V1\Records\HealthRecordResource;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Services\Records\HealthRecordService;
use App\Services\Records\RecordFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Health history and scheduled tasks of an animal.
 */
class HealthRecordController extends ApiController
{
    public function __construct(private readonly HealthRecordService $health) {}

    public function index(Request $request, Animal $animal): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', HealthRecord::class);

        $records = $this->health->history($animal);
        $open = $records->filter(fn (HealthRecord $record): bool => $record->task_status->isOpen());

        return HealthRecordResource::collection($records)->additional([
            'counts' => [
                'open' => $open->count(),
                'overdue' => $open->filter(fn (HealthRecord $record): bool => $record->task_status->value === 'overdue')->count(),
                'history' => $records->count() - $open->count(),
            ],
            'can' => [
                'create' => (bool) $request->user()?->can(PermissionKey::HealthCreate->value),
                'update' => (bool) $request->user()?->can(PermissionKey::HealthUpdate->value),
                'delete' => (bool) $request->user()?->can(PermissionKey::HealthDelete->value),
                'complete' => (bool) $request->user()?->can(PermissionKey::HealthComplete->value),
            ],
        ]);
    }

    public function store(StoreHealthRecordRequest $request, Animal $animal): JsonResponse
    {
        ['record' => $record, 'next' => $next] = $this->health->record($animal, $request->validated(), $request->user());

        $message = $record->performed_at !== null
            ? $record->category->label().' "'.$record->title.'" untuk '.$animal->display_name.' tercatat.'
                .($next ? ' Jadwal berikutnya: '.RecordFormat::date($next->scheduled_for).'.' : '')
            : 'Jadwal "'.$record->title.'" untuk '.$animal->display_name.' pada '.RecordFormat::date($record->scheduled_for).' dibuat.';

        return (new HealthRecordResource($record))
            ->additional(['message' => $message, 'next' => $next ? new HealthRecordResource($next) : null])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateHealthRecordRequest $request, HealthRecord $healthRecord): HealthRecordResource
    {
        return (new HealthRecordResource($this->health->update($healthRecord, $request->validated())))
            ->additional(['message' => 'Catatan kesehatan diperbarui.']);
    }

    public function complete(CompleteHealthTaskRequest $request, HealthRecord $healthRecord): HealthRecordResource
    {
        ['record' => $record, 'next' => $next] = $this->health->complete($healthRecord, $request->validated(), $request->user());

        $message = '"'.$record->title.'" untuk '.$record->animal->display_name.' ditandai selesai.'
            .($next ? ' Jadwal berikutnya: '.RecordFormat::date($next->scheduled_for).'.' : '');

        return (new HealthRecordResource($record))
            ->additional(['message' => $message, 'next' => $next ? new HealthRecordResource($next) : null]);
    }

    public function skip(SkipHealthTaskRequest $request, HealthRecord $healthRecord): HealthRecordResource
    {
        $record = $this->health->skip($healthRecord, $request->validated('skip_reason'));

        return (new HealthRecordResource($record))->additional(['message' => 'Jadwal "'.$record->title.'" dilewati.']);
    }

    public function reopen(HealthRecord $healthRecord): HealthRecordResource
    {
        Gate::authorize('complete', $healthRecord);

        return (new HealthRecordResource($this->health->reopen($healthRecord)))
            ->additional(['message' => 'Jadwal dibuka lagi.']);
    }

    public function destroy(HealthRecord $healthRecord): HealthRecordResource
    {
        Gate::authorize('delete', $healthRecord);

        $this->health->delete($healthRecord);

        return (new HealthRecordResource($healthRecord))
            ->additional(['message' => 'Catatan "'.$healthRecord->title.'" dihapus.']);
    }

    public function restore(HealthRecord $deletedHealthRecord): HealthRecordResource
    {
        Gate::authorize('restore', $deletedHealthRecord);

        return (new HealthRecordResource($this->health->restore($deletedHealthRecord)))
            ->additional(['message' => 'Catatan "'.$deletedHealthRecord->title.'" dikembalikan.']);
    }
}
