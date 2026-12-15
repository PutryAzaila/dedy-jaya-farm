<?php

namespace App\Http\Resources\V1\Public;

use App\Models\Breed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Breed
 */
class PublicBreedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'name' => $this->name,
            'slug' => $this->slug,
            'available_count' => (int) ($this->available_count ?? 0),
        ];
    }
}
