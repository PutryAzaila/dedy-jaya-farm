<?php

namespace App\Models;

use Database\Factories\QrScanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Anonymous scan log entry (no personal data).
 *
 * @property int $id
 * @property int $qr_tag_id
 * @property ?int $animal_id
 * @property Carbon $scanned_at
 */
#[Table(timestamps: false)]
#[Fillable(['qr_tag_id', 'animal_id', 'scanned_at'])]
class QrScan extends Model
{
    /** @use HasFactory<QrScanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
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
}
