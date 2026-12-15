<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteSetting;
use App\Repositories\Contracts\SettingRepository;
use Illuminate\Support\Facades\DB;

class EloquentSettingRepository implements SettingRepository
{
    /**
     * @return array<string, ?string>
     */
    public function all(): array
    {
        return SiteSetting::query()->pluck('value', 'key')->all();
    }

    /**
     * @param  array<string, ?string>  $values
     */
    public function putMany(array $values): void
    {
        $toDelete = array_keys(array_filter($values, fn (?string $value): bool => $value === null));
        $toUpsert = array_filter($values, fn (?string $value): bool => $value !== null);

        DB::transaction(function () use ($toDelete, $toUpsert): void {
            if ($toDelete !== []) {
                SiteSetting::query()->whereIn('key', $toDelete)->delete();
            }

            if ($toUpsert !== []) {
                $now = now();

                SiteSetting::query()->upsert(
                    array_map(
                        fn (string $key, string $value): array => [
                            'key' => $key,
                            'value' => $value,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        array_keys($toUpsert),
                        $toUpsert,
                    ),
                    ['key'],
                    ['value', 'updated_at'],
                );
            }
        });
    }
}
