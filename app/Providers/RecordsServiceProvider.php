<?php

namespace App\Providers;

use App\Repositories\Contracts\HealthRecordRepository;
use App\Repositories\Contracts\WeightRecordRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Records module (weights & health): route bindings that hide records of animals in the
 * trash (404) and resolve soft-deleted records for the "Urungkan" (undo) endpoints.
 */
class RecordsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $bindings = [
            'weightRecord' => fn (string $value) => app(WeightRecordRepository::class)->findForAliveAnimal((int) $value),
            'deletedWeightRecord' => fn (string $value) => app(WeightRecordRepository::class)->findForAliveAnimal((int) $value, trashed: true),
            'healthRecord' => fn (string $value) => app(HealthRecordRepository::class)->findForAliveAnimal((int) $value),
            'deletedHealthRecord' => fn (string $value) => app(HealthRecordRepository::class)->findForAliveAnimal((int) $value, trashed: true),
        ];

        foreach ($bindings as $parameter => $resolve) {
            Route::bind($parameter, function (string $value) use ($resolve) {
                $record = ctype_digit($value) ? $resolve($value) : null;

                return $record ?? throw new ModelNotFoundException;
            });
        }
    }
}
