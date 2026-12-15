<?php

namespace App\Models;

use Database\Factories\QrTagAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tag-to-animal assignment history and the single source of the current holder
 * (open row = released_at null). open_qr_tag_id / open_animal_id are DB-generated
 * uniqueness helpers and must never be written.
 *
 * @property int $id
 * @property int $qr_tag_id
 * @property int $animal_id
 * @property Carbon $assigned_at
 * @property ?Carbon $released_at
 * @property ?int $assigned_by
 */
#[Fillable(['qr_tag_id', 'animal_id', 'assigned_at', 'released_at', 'assigned_by'])]
#[Hidden(['open_qr_tag_id', 'open_animal_id'])]
class QrTagAssignment extends Model
{
    /** @use HasFactory<QrTagAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<QrTag, $this>
     */
    public function qrTag(): BelongsTo
    {
        return $this->belongsTo(QrTag::class);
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
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
