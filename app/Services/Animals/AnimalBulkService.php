<?php

namespace App\Services\Animals;

use App\Data\Bulk\BulkActionResult;
use App\Models\Animal;
use App\Repositories\Contracts\AdminAnimalRepository;
use App\Services\Bulk\BulkActionRunner;

/**
 * Bulk actions of the "Ternak" list and "Sampah". Every animal goes through the same
 * AnimalService method as the single action (own transaction, row lock, same rules);
 * animals the rules refuse are reported as skipped with the reason.
 */
class AnimalBulkService
{
    private const string MISSING_REASON = 'Ternak ini sudah tidak ada di daftar. Muat ulang halaman.';

    public function __construct(
        private readonly AnimalService $animals,
        private readonly AdminAnimalRepository $repository,
        private readonly BulkActionRunner $runner,
    ) {}

    /**
     * Show (true) or hide (false) the animals on the public website.
     *
     * @param  list<int>  $ids
     */
    public function setPublished(array $ids, bool $isPublished): BulkActionResult
    {
        return $this->runner->run(
            $ids,
            $this->repository->findManyForBulk($ids),
            self::label(...),
            function (Animal $animal) use ($isPublished): ?string {
                if ($animal->is_published === $isPublished) {
                    return $isPublished ? 'Sudah tampil di website.' : 'Sudah disembunyikan dari website.';
                }

                $this->animals->setPublished($animal, $isPublished);

                return null;
            },
            self::MISSING_REASON,
        );
    }

    /**
     * Move the animals to "Sampah" (booked / sold animals are refused like the single delete).
     *
     * @param  list<int>  $ids
     */
    public function trash(array $ids): BulkActionResult
    {
        return $this->runner->run(
            $ids,
            $this->repository->findManyForBulk($ids),
            self::label(...),
            function (Animal $animal): ?string {
                $this->animals->delete($animal);

                return null;
            },
            self::MISSING_REASON,
        );
    }

    /**
     * Restore animals from "Sampah" (their released QR tag comes back when still free).
     *
     * @param  list<int>  $ids
     */
    public function restore(array $ids): BulkActionResult
    {
        return $this->runner->run(
            $ids,
            $this->repository->findManyForBulk($ids, onlyTrashed: true),
            self::label(...),
            function (Animal $animal): ?string {
                $this->animals->restore($animal);

                return null;
            },
            'Ternak ini sudah tidak ada di Sampah. Muat ulang halaman.',
        );
    }

    /**
     * "Bima (DJF-1001)", or "Sapi DJF-1001" for an unnamed animal.
     */
    public static function label(Animal $animal): string
    {
        return $animal->name ? "{$animal->name} ({$animal->tag_number})" : $animal->display_name;
    }
}
