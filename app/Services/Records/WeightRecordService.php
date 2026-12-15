<?php

namespace App\Services\Records;

use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\User;
use App\Models\WeightRecord;
use App\Repositories\Contracts\RecordAnimalRepository;
use App\Repositories\Contracts\WeightRecordRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Business rules for weighings: one weighing per animal per day, never before birth,
 * only for animals still on the farm, optional photo, soft delete with undo.
 */
class WeightRecordService
{
    public function __construct(
        private readonly WeightRecordRepository $weights,
        private readonly RecordAnimalRepository $animals,
        private readonly WeightPhotoStorage $photos,
    ) {}

    /**
     * @return array{records: Collection<int, WeightRecord>, progress: WeightProgress}
     */
    public function history(Animal $animal): array
    {
        $records = $this->weights->forAnimal($animal);

        return ['records' => $records, 'progress' => WeightProgress::fromRecords($records)];
    }

    /**
     * Change vs the previous weighing of the same animal.
     *
     * @return array{change_kg: float, days: int, adg_kg: ?float}|null
     */
    public function progressFor(WeightRecord $record): ?array
    {
        $animal = $record->animal;

        return WeightProgress::fromRecords($this->weights->forAnimal($animal))->changeFor($record->id);
    }

    /**
     * @param  array{weighed_at: string, weight_kg: float|string, note?: ?string, youtube_url?: ?string}  $data
     */
    public function record(Animal $animal, array $data, ?UploadedFile $photo, User $user): WeightRecord
    {
        RecordingGuard::ensureRecordable($animal);
        $this->ensureNotBeforeBirth($animal, $data['weighed_at']);

        $photoPath = $photo ? $this->photos->store($photo, $animal->id) : null;

        try {
            $record = DB::transaction(function () use ($animal, $data, $photoPath, $user): WeightRecord {
                $locked = $this->animals->lockForUpdate($animal);
                RecordingGuard::ensureRecordable($locked);
                $this->ensureDayIsFree($locked->id, $data['weighed_at']);

                return $this->weights->create([
                    'animal_id' => $locked->id,
                    'weighed_at' => $data['weighed_at'],
                    'weight_kg' => $data['weight_kg'],
                    'note' => $data['note'] ?? null,
                    'youtube_url' => $data['youtube_url'] ?? null,
                    'photo_path' => $photoPath,
                    'created_by' => $user->id,
                ]);
            });
        } catch (Throwable $exception) {
            $this->photos->delete($photoPath);

            throw $exception;
        }

        return $record->setRelation('animal', $animal)->load('creator:id,name');
    }

    /**
     * @param  array{weighed_at: string, weight_kg: float|string, note?: ?string, youtube_url?: ?string, remove_photo?: bool}  $data
     */
    public function update(WeightRecord $record, array $data, ?UploadedFile $photo): WeightRecord
    {
        $animal = $record->animal;
        $this->ensureNotBeforeBirth($animal, $data['weighed_at']);

        $newPath = $photo ? $this->photos->store($photo, $animal->id) : null;
        $oldPath = null;
        $updated = $record;
        $removePhoto = (bool) ($data['remove_photo'] ?? false);

        try {
            DB::transaction(function () use ($record, $animal, $data, $newPath, $removePhoto, &$oldPath, &$updated): void {
                $this->animals->lockForUpdate($animal);
                $locked = $this->weights->lockForUpdate($record);
                $oldPath = $locked->photo_path;
                $this->ensureDayIsFree($animal->id, $data['weighed_at'], $record->id);

                $attributes = [
                    'weighed_at' => $data['weighed_at'],
                    'weight_kg' => $data['weight_kg'],
                ];

                foreach (['note', 'youtube_url'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $attributes[$field] = $data[$field];
                    }
                }

                if ($newPath !== null) {
                    $attributes['photo_path'] = $newPath;
                } elseif ($removePhoto) {
                    $attributes['photo_path'] = null;
                }

                $updated = $this->weights->update($locked, $attributes);
            });
        } catch (Throwable $exception) {
            $this->photos->delete($newPath);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $updated->photo_path) {
            $this->photos->delete($oldPath);
        }

        return $updated->setRelation('animal', $animal)->load('creator:id,name');
    }

    /**
     * Soft delete (the photo is kept so the undo can bring everything back).
     */
    public function delete(WeightRecord $record): void
    {
        $this->weights->delete($record);
    }

    public function restore(WeightRecord $record): WeightRecord
    {
        DB::transaction(function () use ($record): void {
            $this->animals->lockForUpdate($record->animal);
            $this->ensureDayIsFree($record->animal_id, $record->weighed_at->toDateString(), $record->id);
            $this->weights->restore($record);
        });

        return $record->load('creator:id,name');
    }

    private function ensureDayIsFree(int $animalId, string $date, ?int $exceptId = null): void
    {
        if ($this->weights->existsOnDate($animalId, $date, $exceptId)) {
            throw BusinessRuleException::withMessages([
                'weighed_at' => 'Ternak ini sudah ditimbang pada '.RecordFormat::date($date).'. Ubah catatan yang ada bila angkanya salah.',
            ]);
        }
    }

    private function ensureNotBeforeBirth(Animal $animal, string $date): void
    {
        if ($animal->birth_date !== null && Carbon::parse($date)->startOfDay()->lt($animal->birth_date->copy()->startOfDay())) {
            throw BusinessRuleException::withMessages([
                'weighed_at' => 'Tanggal timbang tidak boleh sebelum tanggal lahir ternak ('.RecordFormat::date($animal->birth_date).').',
            ]);
        }
    }
}
