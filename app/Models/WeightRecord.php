<?php

namespace App\Models;

use Database\Factories\WeightRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $animal_id
 * @property Carbon $weighed_at
 * @property string $weight_kg
 * @property ?string $note
 * @property ?string $photo_path
 * @property ?string $youtube_url
 * @property ?int $created_by
 */
#[Fillable(['animal_id', 'weighed_at', 'weight_kg', 'note', 'photo_path', 'youtube_url', 'created_by'])]
class WeightRecord extends Model
{
    /** @use HasFactory<WeightRecordFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weighed_at' => 'date',
            'weight_kg' => 'decimal:2',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
