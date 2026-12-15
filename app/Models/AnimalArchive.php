<?php

namespace App\Models;

use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use Database\Factories\AnimalArchiveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One archive period of an animal; open while restored_at is null.
 *
 * @property int $id
 * @property int $animal_id
 * @property ArchiveReason $reason
 * @property ?string $note
 * @property AnimalStatus $previous_status
 * @property Carbon $archived_at
 * @property ?int $archived_by
 * @property ?Carbon $restored_at
 * @property ?int $restored_by
 */
#[Fillable([
    'animal_id', 'reason', 'note', 'previous_status', 'archived_at', 'archived_by', 'restored_at', 'restored_by',
])]
class AnimalArchive extends Model
{
    /** @use HasFactory<AnimalArchiveFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => ArchiveReason::class,
            'previous_status' => AnimalStatus::class,
            'archived_at' => 'datetime',
            'restored_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function restorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }
}
