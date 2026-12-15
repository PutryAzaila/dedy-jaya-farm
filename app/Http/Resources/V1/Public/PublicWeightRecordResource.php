<?php

namespace App\Http\Resources\V1\Public;

use App\Models\WeightRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Public weighing entry. `change_kg` (difference to the previous weighing) is set by the
 * collection builder through withPrevious().
 *
 * @mixin WeightRecord
 */
class PublicWeightRecordResource extends JsonResource
{
    private ?float $previousKg = null;

    public function withPrevious(?float $previousKg): static
    {
        $this->previousKg = $previousKg;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $weight = (float) $this->weight_kg;

        return [
            'id' => $this->id,
            'weighed_at' => $this->weighed_at->toDateString(),
            'weight_kg' => $weight,
            'change_kg' => $this->previousKg === null ? null : round($weight - $this->previousKg, 2),
            'note' => $this->note,
            'photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'youtube_embed_url' => PublicHealthRecordResource::youtubeEmbed($this->youtube_url),
        ];
    }
}
