<?php

namespace App\Models;

use Database\Factories\CowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cattle subtype of Animal (shared primary key animal_id).
 *
 * @property int $animal_id
 * @property ?int $body_condition_score
 * @property bool $is_nose_roped
 */
#[Table(key: 'animal_id', incrementing: false)]
#[Fillable(['animal_id', 'body_condition_score', 'is_nose_roped'])]
class Cow extends Model
{
    /** @use HasFactory<CowFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body_condition_score' => 'integer',
            'is_nose_roped' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }
}
