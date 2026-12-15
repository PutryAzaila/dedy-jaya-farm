<?php

namespace App\Http\Resources\V1\Records;

use App\Models\Animal;
use App\Services\Records\RecordingGuard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Compact animal identity shown next to records (task lists, picker).
 *
 * @mixin Animal
 */
class RecordAnimalSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tag_number' => $this->tag_number,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'breed' => $this->whenLoaded('breed', fn () => $this->breed?->name),
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->color()],
            'thumb_url' => $this->whenLoaded('coverPhoto', fn (): ?string => $this->thumbUrl()),
            'can_record' => RecordingGuard::reasonNotRecordable($this->resource) === null,
            'cannot_record_reason' => RecordingGuard::reasonNotRecordable($this->resource),
            'dashboard_url' => route('dashboard.animals.show', $this->id),
        ];
    }

    private function thumbUrl(): ?string
    {
        $photo = $this->coverPhoto;

        if ($photo === null) {
            return null;
        }

        $path = $photo->variants['thumb'] ?? $photo->variants['card'] ?? $photo->path;

        return Storage::disk('public')->url($path);
    }
}
