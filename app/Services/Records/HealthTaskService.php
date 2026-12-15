<?php

namespace App\Services\Records;

use App\Enums\HealthTaskGroup;
use App\Enums\Species;
use App\Models\HealthRecord;
use App\Repositories\Contracts\HealthRecordRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * "Kesehatan & Jadwal" overview: tasks grouped by Terlambat / Hari ini / Minggu ini /
 * Mendatang / Selesai for animals still on the farm.
 */
class HealthTaskService
{
    public const int PER_PAGE = 20;

    public function __construct(private readonly HealthRecordRepository $records) {}

    /**
     * @return LengthAwarePaginator<int, HealthRecord>
     */
    public function list(HealthTaskGroup $group, ?Species $species = null, ?string $search = null): LengthAwarePaginator
    {
        return $this->records->paginateGroup($group, now(), $species, $search, self::PER_PAGE);
    }

    /**
     * @return array<string, int>
     */
    public function summary(?Species $species = null, ?string $search = null): array
    {
        return $this->records->countGroups(now(), $species, $search);
    }
}
