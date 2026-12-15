<?php

namespace App\Models;

use App\Enums\GoatEarType;
use Database\Factories\GoatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Goat subtype of Animal (shared primary key animal_id).
 *
 * @property int $animal_id
 * @property ?GoatEarType $ear_type
 * @property bool $is_lactating
 */
#[Table(key: 'animal_id', incrementing: false)]
#[Fillable(['animal_id', 'ear_type', 'is_lactating'])]
class Goat extends Model
{
    /** @use HasFactory<GoatFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ear_type' => GoatEarType::class,
            'is_lactating' => 'boolean',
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
