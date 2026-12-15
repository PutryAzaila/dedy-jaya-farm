<?php

namespace App\Repositories\Contracts;

use App\Repositories\Eloquent\EloquentSettingRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * Raw persistence of site settings (serialized string values).
 */
#[Bind(EloquentSettingRepository::class)]
interface SettingRepository
{
    /**
     * @return array<string, ?string>
     */
    public function all(): array;

    /**
     * Insert or update the given keys; a null value deletes the key (falls back to default).
     *
     * @param  array<string, ?string>  $values
     */
    public function putMany(array $values): void;
}
