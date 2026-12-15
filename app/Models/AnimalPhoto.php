<?php

namespace App\Models;

use Database\Factories\AnimalPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $animal_id
 * @property string $path
 * @property ?array<string, string> $variants
 * @property ?string $caption
 * @property int $sort_order
 * @property bool $is_cover
 */
#[Fillable(['animal_id', 'path', 'variants', 'caption', 'sort_order', 'is_cover'])]
class AnimalPhoto extends Model
{
    /** @use HasFactory<AnimalPhotoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'sort_order' => 'integer',
            'is_cover' => 'boolean',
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
