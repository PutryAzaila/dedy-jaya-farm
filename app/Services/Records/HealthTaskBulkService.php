<?php

namespace App\Services\Records;

use App\Data\Bulk\BulkActionResult;
use App\Models\HealthRecord;
use App\Models\User;
use App\Repositories\Contracts\HealthRecordRepository;
use App\Services\Animals\AnimalBulkService;
use App\Services\Bulk\BulkActionRunner;

/**
 * "Tandai selesai terpilih": completes several open health tasks with one performed date.
 * Each task goes through HealthRecordService::complete() (own transaction + row lock).
 */
class HealthTaskBulkService
{
    public function __construct(
        private readonly HealthRecordService $health,
        private readonly HealthRecordRepository $records,
        private readonly BulkActionRunner $runner,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function complete(array $ids, ?string $performedAt, User $user): BulkActionResult
    {
        return $this->runner->run(
            $ids,
            $this->records->findManyForAliveAnimals($ids),
            self::label(...),
            function (HealthRecord $record) use ($performedAt, $user): ?string {
                if ($record->scheduled_for === null) {
                    return 'Ini catatan riwayat, bukan jadwal.';
                }

                $this->health->complete($record, ['performed_at' => $performedAt ?? now()->toDateString()], $user);

                return null;
            },
            'Jadwal ini sudah tidak ada. Muat ulang halaman.',
        );
    }

    /**
     * "Vaksin PMK · Bima (DJF-1001)"
     */
    public static function label(HealthRecord $record): string
    {
        return $record->title.' · '.AnimalBulkService::label($record->animal);
    }
}
