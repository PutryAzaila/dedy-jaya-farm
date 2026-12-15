<?php

namespace App\Services\Records;

use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\User;
use App\Repositories\Contracts\HealthRecordRepository;
use App\Repositories\Contracts\RecordAnimalRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Health history and scheduled care: record what was done, schedule a future task,
 * complete / skip / reopen a task, edit, soft delete with undo. Cost stays private.
 */
class HealthRecordService
{
    /**
     * Fields copied from the done record into its follow-up schedule.
     *
     * @var list<string>
     */
    private const array FOLLOW_UP_FIELDS = ['animal_id', 'category', 'title', 'product_or_dose', 'is_public'];

    public function __construct(
        private readonly HealthRecordRepository $records,
        private readonly RecordAnimalRepository $animals,
    ) {}

    /**
     * Open tasks first (soonest due first), then history (newest first).
     *
     * @return Collection<int, HealthRecord>
     */
    public function history(Animal $animal): Collection
    {
        $records = $this->records->forAnimal($animal);

        [$open, $history] = $records->partition(fn (HealthRecord $record): bool => $record->task_status->isOpen());

        return $open
            ->sortBy(fn (HealthRecord $record): string => $record->scheduled_for->toDateString().'#'.str_pad((string) $record->id, 12, '0', STR_PAD_LEFT))
            ->concat($history->sortByDesc(fn (HealthRecord $record): string => self::mainDate($record).'#'.str_pad((string) $record->id, 12, '0', STR_PAD_LEFT)))
            ->values();
    }

    /**
     * The date that best describes the record: performed, skipped, else scheduled.
     */
    public static function mainDate(HealthRecord $record): ?string
    {
        return $record->performed_at?->toDateString()
            ?? $record->skipped_at?->toDateString()
            ?? $record->scheduled_for?->toDateString();
    }

    /**
     * @param  array<string, mixed>  $data  validated input incl. type (done|scheduled) and optional next_scheduled_for
     * @return array{record: HealthRecord, next: ?HealthRecord}
     */
    public function record(Animal $animal, array $data, User $user): array
    {
        RecordingGuard::ensureRecordable($animal);

        $result = DB::transaction(function () use ($animal, $data, $user): array {
            $locked = $this->animals->lockForUpdate($animal);
            RecordingGuard::ensureRecordable($locked);

            $isDone = $data['type'] === 'done';
            $record = $this->records->create([
                'animal_id' => $locked->id,
                'category' => $data['category'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'scheduled_for' => $isDone ? null : $data['scheduled_for'],
                'performed_at' => $isDone ? $data['performed_at'] : null,
                'product_or_dose' => $data['product_or_dose'] ?? null,
                'vet_name' => $data['vet_name'] ?? null,
                'cost' => $isDone ? ($data['cost'] ?? null) : null,
                'is_public' => $data['is_public'] ?? true,
                'youtube_url' => $data['youtube_url'] ?? null,
                'created_by' => $user->id,
            ]);

            $next = $isDone ? $this->scheduleFollowUp($record, $data['next_scheduled_for'] ?? null, $user) : null;

            return ['record' => $record, 'next' => $next];
        });

        return $this->withRelations($result, $animal);
    }

    /**
     * @param  array<string, mixed>  $data  performed_at?, product_or_dose?, vet_name?, cost?, description?, next_scheduled_for?
     * @return array{record: HealthRecord, next: ?HealthRecord}
     */
    public function complete(HealthRecord $record, array $data, User $user): array
    {
        $result = DB::transaction(function () use ($record, $data, $user): array {
            $locked = $this->lockOpenTask($record);
            $this->ensureFollowUpAllowed($record->animal, $data['next_scheduled_for'] ?? null);

            $attributes = ['performed_at' => $data['performed_at'] ?? now()->toDateString()];

            foreach (['product_or_dose', 'vet_name', 'cost', 'description'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== null) {
                    $attributes[$field] = $data[$field];
                }
            }

            $this->records->update($locked, $attributes);
            $next = $this->scheduleFollowUp($locked, $data['next_scheduled_for'] ?? null, $user);

            return ['record' => $locked, 'next' => $next];
        });

        return $this->withRelations($result, $record->animal);
    }

    public function skip(HealthRecord $record, string $reason): HealthRecord
    {
        $locked = DB::transaction(function () use ($record, $reason): HealthRecord {
            $locked = $this->lockOpenTask($record);

            return $this->records->update($locked, ['skipped_at' => now(), 'skip_reason' => $reason]);
        });

        return $locked->setRelation('animal', $record->animal)->load('creator:id,name');
    }

    /**
     * Undo a completion or skip: the task becomes open again.
     */
    public function reopen(HealthRecord $record): HealthRecord
    {
        $locked = DB::transaction(function () use ($record): HealthRecord {
            $locked = $this->records->lockForUpdate($record);

            if ($locked->scheduled_for === null) {
                throw BusinessRuleException::withMessages(['task' => 'Catatan ini bukan jadwal, jadi tidak bisa dibuka lagi.']);
            }

            if ($locked->task_status->isOpen()) {
                throw BusinessRuleException::withMessages(['task' => 'Jadwal ini masih menunggu dikerjakan.']);
            }

            return $this->records->update($locked, ['performed_at' => null, 'skipped_at' => null, 'skip_reason' => null]);
        });

        return $locked->setRelation('animal', $record->animal)->load('creator:id,name');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HealthRecord $record, array $data): HealthRecord
    {
        return DB::transaction(function () use ($record, $data): HealthRecord {
            $locked = $this->records->lockForUpdate($record);

            return $this->records->update($locked, $data)->setRelation('animal', $record->animal)->load('creator:id,name');
        });
    }

    public function delete(HealthRecord $record): void
    {
        $this->records->delete($record);
    }

    public function restore(HealthRecord $record): HealthRecord
    {
        $this->records->restore($record);

        return $record->load('creator:id,name');
    }

    private function lockOpenTask(HealthRecord $record): HealthRecord
    {
        $locked = $this->records->lockForUpdate($record);

        if (! $locked->task_status->isOpen()) {
            throw BusinessRuleException::withMessages([
                'task' => 'Jadwal ini sudah tidak menunggu lagi (sudah selesai atau dilewati).',
            ]);
        }

        return $locked;
    }

    /**
     * A follow-up schedule is a new record, so it is refused for sold / archived animals
     * (completing the existing task itself stays possible).
     */
    private function ensureFollowUpAllowed(Animal $animal, ?string $date): void
    {
        $reason = $date === null || $date === '' ? null : RecordingGuard::reasonNotRecordable($animal);

        if ($reason !== null) {
            throw BusinessRuleException::withMessages(['next_scheduled_for' => $reason.' Kosongkan jadwal berikutnya.']);
        }
    }

    private function scheduleFollowUp(HealthRecord $done, ?string $date, User $user): ?HealthRecord
    {
        if ($date === null || $date === '') {
            return null;
        }

        $attributes = [];

        foreach (self::FOLLOW_UP_FIELDS as $field) {
            $attributes[$field] = $done->getAttribute($field);
        }

        return $this->records->create([...$attributes, 'scheduled_for' => $date, 'created_by' => $user->id]);
    }

    /**
     * @param  array{record: HealthRecord, next: ?HealthRecord}  $result
     * @return array{record: HealthRecord, next: ?HealthRecord}
     */
    private function withRelations(array $result, Animal $animal): array
    {
        foreach ($result as $record) {
            $record?->setRelation('animal', $animal)->load('creator:id,name');
        }

        return $result;
    }
}
