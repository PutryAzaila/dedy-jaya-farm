<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Compact animal shown on booking, sale and request cards.
 *
 * @mixin Animal
 */
class SalesAnimalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cover = $this->relationLoaded('coverPhoto') ? $this->coverPhoto : null;
        $breed = $this->relationLoaded('breed') ? $this->breed : null;

        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'name' => $this->name,
            'tag_number' => $this->tag_number,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'breed' => $breed?->name,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->color()],
            'photo_url' => $cover ? Storage::disk('public')->url($cover->variants['thumb'] ?? $cover->path) : null,
            'admin_url' => url('/dashboard/ternak/'.$this->id),
            'public_url' => $this->public_url,
            'is_trashed' => $this->trashed(),
        ];
    }
}
