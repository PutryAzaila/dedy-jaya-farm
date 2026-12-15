<?php

namespace App\Http\Resources\V1\Public;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Services\Public\PhotoPresenter;
use App\Services\Public\PublicCatalogService;
use Illuminate\Http\Request;

/**
 * Public animal profile: card fields + description, dates, species details, gallery,
 * weight progress summary, next public health task, WhatsApp link, booking eligibility.
 *
 * @mixin Animal
 */
class PublicAnimalResource extends PublicAnimalCardResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $service = app(PublicCatalogService::class);
        $photos = app(PhotoPresenter::class);
        $next = $service->nextHealthTask($this->resource);

        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'coat_color' => $this->coat_color,
            'birth_date' => $this->birth_date?->toDateString(),
            'birth_date_is_estimate' => $this->birth_date_is_estimate,
            'arrived_at' => $this->arrived_at?->toDateString(),
            'details' => $this->detailsArray(),
            'photos' => array_map(fn (AnimalPhoto $photo): array => $photos->full($photo, $this->display_name), $photos->ready($this->photos)),
            'weight_summary' => $service->weightSummary($this->resource),
            'next_health_task' => $next ? (new PublicHealthRecordResource($next))->resolve($request) : null,
            'whatsapp_url' => $service->whatsappUrl($service->whatsappMessage($this->resource)),
            'booking_request_allowed' => $service->isBookingRequestAllowed($this->resource),
        ];
    }

    /**
     * Public species-specific attributes as label/value rows.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    private function detailsArray(): array
    {
        $details = $this->details();

        if ($details === null) {
            return [];
        }

        $rows = $this->species === Species::Cow
            ? [
                'body_condition_score' => ['Kondisi badan', $details->body_condition_score !== null ? self::conditionLabel($details->body_condition_score).' ('.$details->body_condition_score.'/5)' : null],
                'is_nose_roped' => ['Sudah pakai tali hidung', $details->is_nose_roped ? 'Ya' : 'Belum'],
            ]
            : [
                'ear_type' => ['Bentuk telinga', $details->ear_type?->label()],
                'is_lactating' => ['Sedang menyusui', $details->is_lactating ? 'Ya' : 'Tidak'],
            ];

        $result = [];

        foreach ($rows as $key => [$label, $value]) {
            if ($value !== null) {
                $result[] = ['key' => $key, 'label' => $label, 'value' => $value];
            }
        }

        return $result;
    }

    /**
     * Plain-word label for a 1-5 body condition score.
     */
    private static function conditionLabel(int $score): string
    {
        return match (true) {
            $score <= 1 => 'Sangat kurus',
            $score === 2 => 'Kurus',
            $score === 3 => 'Sedang',
            $score === 4 => 'Gemuk',
            default => 'Sangat gemuk',
        };
    }
}
