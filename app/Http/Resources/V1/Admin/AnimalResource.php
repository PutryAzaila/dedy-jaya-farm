<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\AnimalArchive;
use App\Models\Booking;
use App\Models\Cow;
use App\Models\Goat;
use App\Services\Media\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin (dashboard) shape of an animal. Relations are only rendered when loaded:
 * qr_tag, cover_photo (list + detail), photos / active_booking / archive (detail only).
 * Buyer name inside active_booking is only shown to users who may view bookings or sales.
 *
 * @mixin Animal
 */
class AnimalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $images = app(ImageService::class);

        return [
            'id' => $this->id,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'tag_number' => $this->tag_number,
            'slug' => $this->slug,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'breed' => $this->whenLoaded('breed', fn () => $this->breed ? ['id' => $this->breed->id, 'name' => $this->breed->name] : null),
            'gender' => ['value' => $this->gender->value, 'label' => $this->gender->label()],
            'birth_date' => $this->birth_date?->toDateString(),
            'birth_date_is_estimate' => $this->birth_date_is_estimate,
            'age_in_months' => $this->age_in_months,
            'age_label' => $this->age_label,
            'arrived_at' => $this->arrived_at?->toDateString(),
            'coat_color' => $this->coat_color,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'price_range_label' => $this->price_range_label,
            'description' => $this->description,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->color()],
            'is_published' => $this->is_published,
            'is_qurban_eligible' => $this->is_qurban_eligible,
            'qurban_override' => $this->qurban_override,
            'current_weight_kg' => $this->whenLoaded('latestWeightRecord', fn () => $this->current_weight_kg),
            'last_weighed_at' => $this->whenLoaded('latestWeightRecord', fn () => $this->latestWeightRecord?->weighed_at?->toDateString()),
            'cover_photo' => $this->whenLoaded('coverPhoto', fn () => $this->coverPhoto ? [
                'id' => $this->coverPhoto->id,
                'url' => $images->url($this->coverPhoto->variants['card'] ?? null),
                'thumb_url' => $images->url($this->coverPhoto->variants['thumb'] ?? null),
                'srcset' => $images->srcset($this->coverPhoto->variants),
                'is_processing' => $this->coverPhoto->variants === null,
            ] : null),
            'details' => $this->detailsPayload(),
            'qr_tag' => $this->whenLoaded('qrTag', fn () => $this->qrTag ? ['id' => $this->qrTag->id, 'code' => $this->qrTag->code] : null),
            'active_booking' => $this->whenLoaded('activeBooking', fn () => $this->bookingPayload($this->activeBooking, $request)),
            'archive' => $this->whenLoaded('currentArchive', fn () => $this->archivePayload($this->currentArchive)),
            'photos' => AnimalPhotoResource::collection($this->whenLoaded('photos')),
            'public_url' => $this->public_url,
            'admin_url' => route('dashboard.animals.show', $this->id),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function detailsPayload(): ?array
    {
        $relation = $this->species->value;

        if (! $this->resource->relationLoaded($relation)) {
            return null;
        }

        $details = $this->resource->getRelation($relation);

        return match (true) {
            $details instanceof Cow => [
                'body_condition_score' => $details->body_condition_score,
                'is_nose_roped' => $details->is_nose_roped,
            ],
            $details instanceof Goat => [
                'ear_type' => $details->ear_type ? ['value' => $details->ear_type->value, 'label' => $details->ear_type->label()] : null,
                'is_lactating' => $details->is_lactating,
            ],
            default => null,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function bookingPayload(?Booking $booking, Request $request): ?array
    {
        if ($booking === null) {
            return null;
        }

        $mayViewBuyer = (bool) $request->user()?->canAny([PermissionKey::BookingsView->value, PermissionKey::SalesView->value]);

        return [
            'id' => $booking->id,
            'buyer_name' => $mayViewBuyer && $booking->relationLoaded('buyer') ? $booking->buyer?->name : null,
            'booked_at' => $booking->booked_at?->toIso8601String(),
            'expires_at' => $booking->expires_at?->toDateString(),
            'is_expired' => $booking->isExpired(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function archivePayload(?AnimalArchive $archive): ?array
    {
        if ($archive === null) {
            return null;
        }

        return [
            'reason' => ['value' => $archive->reason->value, 'label' => $archive->reason->label()],
            'note' => $archive->note,
            'previous_status' => $archive->previous_status->value,
            'archived_at' => $archive->archived_at->toIso8601String(),
        ];
    }
}
