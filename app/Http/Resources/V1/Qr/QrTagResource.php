<?php

namespace App\Http\Resources\V1\Qr;

use App\Models\QrTag;
use App\Services\Qr\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * QR tag for the dashboard. The current animal comes from the eager-loaded open assignment.
 *
 * @mixin QrTag
 */
class QrTagResource extends JsonResource
{
    private bool $includeSvg = false;

    /**
     * Embed the SVG markup (used by the animal QR tab, avoids a second request).
     */
    public function withSvg(): static
    {
        $this->includeSvg = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $qr = app(QrCodeService::class);
        $assignment = $this->relationLoaded('openAssignment') ? $this->openAssignment : null;
        $animal = $assignment?->relationLoaded('animal') ? $assignment->animal : null;
        $lastScan = $this->resource->getAttributes()['scans_max_scanned_at'] ?? null;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'label_note' => $this->label_note,
            'url' => $qr->urlFor($this->code),
            'display_url' => $qr->displayUrlFor($this->code),
            'is_assigned' => $assignment !== null,
            'animal' => $animal ? new QrAnimalResource($animal) : null,
            'assigned_at' => $assignment?->assigned_at?->toIso8601String(),
            'scans_count' => $this->whenCounted('scans'),
            'scans_last_30_days' => $this->whenCounted('scans_last_30_days'),
            'last_scanned_at' => $this->when(
                array_key_exists('scans_max_scanned_at', $this->resource->getAttributes()),
                fn (): ?string => $lastScan ? Carbon::parse($lastScan)->toIso8601String() : null,
            ),
            'svg_url' => route('api.v1.qr-tags.svg', $this->resource),
            'png_url' => route('api.v1.qr-tags.png', $this->resource),
            'download_svg_url' => route('api.v1.qr-tags.svg', [$this->resource, 'download' => 1]),
            'download_png_url' => route('api.v1.qr-tags.png', [$this->resource, 'download' => 1]),
            'print_url' => route('dashboard.qr.print', ['ids' => [$this->id]]),
            'svg' => $this->when($this->includeSvg, fn (): string => $qr->svg($qr->urlFor($this->code))),
            'history' => QrAssignmentResource::collection($this->whenLoaded('assignments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
