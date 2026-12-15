<?php

namespace App\Http\Resources\V1\Public;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Services\Public\PhotoPresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public animal card (catalog, search, home, similar animals). Never contains buyer,
 * booking or cost data. Relations expected: breed, coverPhoto, latestWeightRecord.
 *
 * Contract keys: id, species{value,label}, slug, url, display_name, name, tag_number, breed{id,name,slug}|null,
 * gender{value,label}, age_label, current_weight_kg, price_range_label, price_min, price_max,
 * status{value,label,tone}, is_qurban_eligible, photo{url,src,srcset,alt,width,height}|null.
 * Flat aliases read by <x-animal.card>/<x-animal.card-template>: species_label, gender_label, weight_kg, price_label.
 *
 * @mixin Animal
 */
class PublicAnimalCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $weight = $this->current_weight_kg;

        return [
            'id' => $this->id,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'species_label' => $this->species->label(),
            'slug' => $this->slug,
            'url' => $this->public_url,
            'display_name' => $this->display_name,
            'name' => $this->name,
            'tag_number' => $this->tag_number,
            'breed' => $this->breed ? ['id' => $this->breed->id, 'name' => $this->breed->name, 'slug' => $this->breed->slug] : null,
            'gender' => ['value' => $this->gender->value, 'label' => $this->gender->label()],
            'gender_label' => $this->gender->label(),
            'age_label' => $this->age_label,
            'current_weight_kg' => $weight,
            'weight_kg' => $weight,
            'price_range_label' => $this->price_range_label,
            'price_label' => $this->price_range_label,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'status' => self::status($this->status),
            'is_qurban_eligible' => $this->is_qurban_eligible,
            'photo' => $this->coverPhotoData(),
        ];
    }

    /**
     * Card image of the cover photo, or null while it has no public variants yet.
     *
     * @return array{url: string, src: string, srcset: ?string, alt: string, width: int, height: int}|null
     */
    private function coverPhotoData(): ?array
    {
        $presenter = app(PhotoPresenter::class);

        return $presenter->isReady($this->coverPhoto)
            ? $presenter->card($this->coverPhoto, $this->display_name)
            : null;
    }

    /**
     * Public wording of a status (e.g. "Sudah terjual" instead of "Terjual").
     *
     * @return array{value: string, label: string, tone: string}
     */
    public static function status(AnimalStatus $status): array
    {
        return [
            'value' => $status->value,
            'label' => match ($status) {
                AnimalStatus::Sold => 'Sudah terjual',
                AnimalStatus::Archived => 'Tidak tersedia',
                default => $status->label(),
            },
            'tone' => $status->color(),
        ];
    }
}
