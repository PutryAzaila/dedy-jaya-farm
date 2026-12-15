<?php

namespace App\Models;

use App\Enums\Species;
use Database\Factories\BreedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Breed lookup per species. `aliases` feeds search (e.g. "pe", "etawa").
 *
 * @property int $id
 * @property Species $species
 * @property string $name
 * @property string $slug
 * @property ?list<string> $aliases
 * @property int $sort_order
 */
#[Fillable(['species', 'name', 'slug', 'aliases', 'sort_order'])]
class Breed extends Model
{
    /** @use HasFactory<BreedFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'aliases' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Animal, $this>
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    #[Scope]
    protected function ofSpecies(Builder $query, Species|string $species): void
    {
        $query->where('species', $species instanceof Species ? $species->value : $species);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }
}
