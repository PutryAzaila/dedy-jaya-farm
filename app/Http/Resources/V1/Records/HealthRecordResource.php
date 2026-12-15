<?php

namespace App\Http\Resources\V1\Records;

use App\Enums\PermissionKey;
use App\Models\HealthRecord;
use App\Services\Records\HealthRecordService;
use App\Support\YouTube;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Health history entry and/or scheduled task (dashboard shape). `cost` is private and only
 * included for staff who record health (dashboard:health:create or :update). `animal` appears when eager loaded via the task list.
 *
 * @mixin HealthRecord
 */
class HealthRecordResource extends JsonResource
{
    /**
     * Include the compact animal identity (task overview lists).
     */
    public bool $withAnimal = false;

    public function withAnimal(bool $withAnimal = true): static
    {
        $this->withAnimal = $withAnimal;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->task_status;
        $isOpen = $status->isOpen();

        return [
            'id' => $this->id,
            'animal_id' => $this->animal_id,
            'category' => ['value' => $this->category->value, 'label' => $this->category->label(), 'tone' => $this->category->color()],
            'title' => $this->title,
            'description' => $this->description,
            'status' => ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->color()],
            'is_task' => $this->scheduled_for !== null,
            'is_open' => $isOpen,
            'date' => HealthRecordService::mainDate($this->resource),
            'scheduled_for' => $this->scheduled_for?->toDateString(),
            'performed_at' => $this->performed_at?->toDateString(),
            'skipped_at' => $this->skipped_at?->toDateString(),
            'skip_reason' => $this->skip_reason,
            'days_until_due' => $isOpen ? (int) now()->startOfDay()->diffInDays($this->scheduled_for->copy()->startOfDay(), false) : null,
            'product_or_dose' => $this->product_or_dose,
            'vet_name' => $this->vet_name,
            'cost' => $this->when((bool) $request->user()?->canAny([PermissionKey::HealthCreate->value, PermissionKey::HealthUpdate->value]), fn (): ?int => $this->cost),
            'is_public' => $this->is_public,
            'youtube_url' => $this->youtube_url,
            'youtube_embed_url' => YouTube::embed($this->youtube_url),
            'created_by' => $this->whenLoaded('creator', fn (): ?array => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            'animal' => $this->when($this->withAnimal && $this->relationLoaded('animal'), fn () => new RecordAnimalSummaryResource($this->animal)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
