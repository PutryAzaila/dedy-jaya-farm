<?php

namespace App\Services\Records;

use App\Enums\AnimalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;

/**
 * New weighings / health records are only accepted for animals still on the farm
 * (available or booked). Existing records of sold/archived animals stay editable.
 */
final class RecordingGuard
{
    public static function reasonNotRecordable(Animal $animal): ?string
    {
        return match ($animal->status) {
            AnimalStatus::Sold => 'Ternak ini sudah terjual, jadi tidak bisa dicatat lagi.',
            AnimalStatus::Archived => 'Ternak ini sudah diarsipkan, jadi tidak bisa dicatat lagi.',
            default => null,
        };
    }

    public static function ensureRecordable(Animal $animal): void
    {
        $reason = self::reasonNotRecordable($animal);

        if ($reason !== null) {
            throw BusinessRuleException::withMessages(['animal' => $reason]);
        }
    }
}
