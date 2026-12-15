<?php

namespace App\Http\Resources\V1\Records;

use App\Models\WeightRecord;
use App\Services\Records\WeightPhotoStorage;
use App\Support\YouTube;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One weighing. `change_kg` / `days_since_previous` / `adg_kg` compare with the previous
 * weighing of the same animal (set via withProgress(); null for the first weighing).
 *
 * @mixin WeightRecord
 */
class WeightRecordResource extends JsonResource
{
    /**
     * @var array{change_kg: float, days: int, adg_kg: ?float}|null
     */
    public ?array $progress = null;

    /**
     * @param  array{change_kg: float, days: int, adg_kg: ?float}|null  $progress
     */
    public function withProgress(?array $progress): static
    {
        $this->progress = $progress;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $photoUrl = app(WeightPhotoStorage::class)->url($this->photo_path);

        return [
            'id' => $this->id,
            'animal_id' => $this->animal_id,
            'weighed_at' => $this->weighed_at->toDateString(),
            'weight_kg' => (float) $this->weight_kg,
            'note' => $this->note,
            'photo' => $photoUrl === null ? null : ['url' => $photoUrl],
            'youtube_url' => $this->youtube_url,
            'youtube_embed_url' => YouTube::embed($this->youtube_url),
            'change_kg' => $this->progress['change_kg'] ?? null,
            'days_since_previous' => $this->progress['days'] ?? null,
            'adg_kg' => $this->progress['adg_kg'] ?? null,
            'created_by' => $this->whenLoaded('creator', fn (): ?array => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
