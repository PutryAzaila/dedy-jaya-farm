<?php

namespace App\Http\Resources\V1\Qr;

use App\Data\Qr\AnimalQrOverview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the animal detail "QR" tab shows.
 *
 * @property-read AnimalQrOverview $resource
 */
class AnimalQrResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $overview = $this->resource;

        return [
            'animal' => new QrAnimalResource($overview->animal),
            'tag' => $overview->tag ? (new QrTagResource($overview->tag))->withSvg() : null,
            'can_manage' => $overview->canManage,
            'can_attach' => $overview->attachBlockedReason === null,
            'attach_blocked_reason' => $overview->attachBlockedReason,
            'next_code' => $overview->nextCode,
            'scans' => [
                'total' => $overview->scans['total'],
                'last_30_days' => $overview->scans['last_30_days'],
                'last_scanned_at' => $overview->scans['last_scanned_at']?->toIso8601String(),
            ],
            'history' => QrAssignmentResource::collection($overview->history),
        ];
    }
}
