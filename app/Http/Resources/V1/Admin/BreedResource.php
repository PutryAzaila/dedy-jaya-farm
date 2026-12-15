<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Breed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Breed
 */
class BreedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'species' => $this->species->value,
            'name' => $this->name,
            'slug' => $this->slug,
            'aliases' => array_values($this->aliases ?? []),
            'sort_order' => $this->sort_order,
            'animals_count' => $this->whenCounted('animals'),
            'can_delete' => $this->whenCounted('animals', fn (int $count): bool => $count === 0),
        ];
    }
}
