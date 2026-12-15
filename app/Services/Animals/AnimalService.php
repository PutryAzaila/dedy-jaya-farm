<?php

namespace App\Services\Animals;

use App\Data\Animals\AdminAnimalFilters;
use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Enums\Gender;
use App\Enums\Species;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\User;
use App\Repositories\Contracts\AdminAnimalRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Business rules of the animal register: create (status forced to available, optional
 * initial weight record), edit, soft delete / restore, archive / unarchive, publish and
 * qurban override. Every state change runs in a transaction with the animal row locked.
 */
class AnimalService
{
    public function __construct(private readonly AdminAnimalRepository $animals) {}

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function list(AdminAnimalFilters $filters): LengthAwarePaginator
    {
        return $this->animals->paginate($filters);
    }

    /**
     * @return array{active: int, available: int, booked: int, sold: int, archived: int, all: int}
     */
    public function statusCounts(AdminAnimalFilters $filters): array
    {
        return $this->animals->statusCounts($filters);
    }

    /**
     * @return LengthAwarePaginator<int, Animal>
     */
    public function trash(int $perPage = AdminAnimalFilters::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        return $this->animals->paginateTrashed($perPage);
    }

    public function detail(Animal $animal): Animal
    {
        return $this->animals->loadDetail($animal);
    }

    /**
     * @param  array<string, mixed>  $data  validated StoreAnimalRequest data
     */
    public function create(array $data, ?User $user): Animal
    {
        return $this->guardDuplicateTag(fn (): Animal => DB::transaction(function () use ($data, $user): Animal {
            $attributes = $this->normalizePrices(Arr::except($data, ['details', 'initial_weight_kg']));
            $attributes['status'] = AnimalStatus::Available;

            $animal = $this->animals->create($attributes, (array) ($data['details'] ?? []));

            if (isset($data['initial_weight_kg'])) {
                $this->animals->recordInitialWeight($animal, (float) $data['initial_weight_kg'], $user);
            }

            return $this->animals->loadDetail($animal);
        }));
    }

    /**
     * @param  array<string, mixed>  $data  validated UpdateAnimalRequest data
     */
    public function update(Animal $animal, array $data): Animal
    {
        return $this->guardDuplicateTag(fn (): Animal => DB::transaction(function () use ($animal, $data): Animal {
            $locked = $this->animals->lockForUpdate($animal);
            $attributes = $this->normalizePrices(Arr::except($data, ['details']));
            $details = array_key_exists('details', $data) ? (array) ($data['details'] ?? []) : null;

            if ($locked->species === Species::Goat && ($attributes['gender'] ?? null) === Gender::Male->value) {
                $details = [...($details ?? []), 'is_lactating' => false];
            }

            $this->animals->update($locked, $attributes, $details);

            return $this->animals->loadDetail($locked);
        }));
    }

    /**
     * Move to "Sampah". Booked/sold animals are protected; the QR tag is released so it can be reused.
     */
    public function delete(Animal $animal): void
    {
        DB::transaction(function () use ($animal): void {
            $locked = $this->animals->lockForUpdate($animal);

            match ($locked->status) {
                AnimalStatus::Booked => throw BusinessRuleException::withMessages([
                    'animal' => 'Ternak yang sudah dipesan tidak bisa dihapus. Batalkan booking-nya dulu.',
                ]),
                AnimalStatus::Sold => throw BusinessRuleException::withMessages([
                    'animal' => 'Ternak yang sudah terjual tidak bisa dihapus agar catatan penjualan tetap utuh.',
                ]),
                default => null,
            };

            $this->animals->releaseQrTag($locked);
            $this->animals->softDelete($locked);
        });
    }

    /**
     * Restore from "Sampah". The QR tag released by the trash action is re-attached when it is still free.
     *
     * @return array{animal: Animal, qr_code: ?string}
     */
    public function restore(Animal $animal): array
    {
        return DB::transaction(function () use ($animal): array {
            $locked = $this->animals->lockForUpdate($animal, withTrashed: true);

            if (! $locked->trashed()) {
                abort(404);
            }

            $deletedAt = $locked->deleted_at;
            $this->animals->restore($locked);
            $qrCode = $this->animals->reattachQrTagReleasedByTrash($locked, $deletedAt);

            return ['animal' => $this->animals->loadDetail($locked), 'qr_code' => $qrCode];
        });
    }

    /**
     * Archive (died / slaughtered / other). An active booking is cancelled and the QR tag released.
     */
    public function archive(Animal $animal, ArchiveReason $reason, ?string $note, ?User $user): Animal
    {
        return DB::transaction(function () use ($animal, $reason, $note, $user): Animal {
            $locked = $this->animals->lockForUpdate($animal);

            if (! $locked->status->canBeArchived()) {
                throw BusinessRuleException::withMessages(['animal' => match ($locked->status) {
                    AnimalStatus::Sold => 'Ternak yang sudah terjual tidak perlu diarsipkan.',
                    default => 'Ternak ini sudah diarsipkan.',
                }]);
            }

            $previous = $locked->status;

            if ($previous === AnimalStatus::Booked) {
                $this->animals->cancelActiveBooking($locked, 'Ternak diarsipkan: '.$reason->label());
            }

            $this->animals->openArchive($locked, $reason, $note, $previous, $user);
            $this->animals->releaseQrTag($locked);
            $this->animals->setStatus($locked, AnimalStatus::Archived);

            return $this->animals->loadDetail($locked);
        });
    }

    /**
     * Bring an archived animal back. Any booking was cancelled on archive, so it returns as available.
     */
    public function unarchive(Animal $animal, ?User $user): Animal
    {
        return DB::transaction(function () use ($animal, $user): Animal {
            $locked = $this->animals->lockForUpdate($animal);

            if ($locked->status !== AnimalStatus::Archived) {
                throw BusinessRuleException::withMessages(['animal' => 'Ternak ini tidak sedang diarsipkan.']);
            }

            $this->animals->closeOpenArchive($locked, $user);
            $this->animals->setStatus($locked, AnimalStatus::Available);

            return $this->animals->loadDetail($locked);
        });
    }

    public function setPublished(Animal $animal, bool $isPublished): Animal
    {
        return DB::transaction(function () use ($animal, $isPublished): Animal {
            $locked = $this->animals->lockForUpdate($animal);
            $this->animals->update($locked, ['is_published' => $isPublished], null);

            return $this->animals->loadDetail($locked);
        });
    }

    /**
     * null = follow the age rule, true/false = force.
     */
    public function setQurbanOverride(Animal $animal, ?bool $override): Animal
    {
        return DB::transaction(function () use ($animal, $override): Animal {
            $locked = $this->animals->lockForUpdate($animal);
            $this->animals->update($locked, ['qurban_override' => $override], null);

            return $this->animals->loadDetail($locked);
        });
    }

    /**
     * Two saves with the same tag number at the same moment both pass validation; the unique
     * index then rejects one. Answer that one with the normal 422 instead of a server error.
     *
     * @param  \Closure(): Animal  $save
     */
    private function guardDuplicateTag(\Closure $save): Animal
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $exception) {
            throw BusinessRuleException::withMessages(str_contains($exception->getMessage(), 'tag_number')
                ? ['tag_number' => 'Nomor ternak ini sudah dipakai. Gunakan nomor lain.']
                : ['animal' => 'Data bentrok dengan penyimpanan lain. Coba simpan sekali lagi.']);
        }
    }

    /**
     * A single price fills both ends of the range.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizePrices(array $attributes): array
    {
        if (! array_key_exists('price_min', $attributes) && ! array_key_exists('price_max', $attributes)) {
            return $attributes;
        }

        $min = $attributes['price_min'] ?? null;
        $max = $attributes['price_max'] ?? null;

        $attributes['price_min'] = $min ?? $max;
        $attributes['price_max'] = $max ?? $min;

        return $attributes;
    }
}
