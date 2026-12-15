<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Compact animal summary used in dashboard task lists and the featured-animal picker.
 *
 * @mixin Animal
 */
class DashboardAnimalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cover = $this->relationLoaded('coverPhoto') ? $this->coverPhoto : null;
        $coverPath = $cover?->variants['thumb'] ?? $cover?->variants['card'] ?? null;

        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'name' => $this->name,
            'tag_number' => $this->tag_number,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->color()],
            'is_published' => $this->is_published,
            // The original upload lives on the private disk; only processed variants are public.
            'cover_url' => filled($coverPath) ? Storage::disk('public')->url($coverPath) : null,
            'admin_url' => url('/dashboard/ternak/'.$this->id),
        ];
    }
}
