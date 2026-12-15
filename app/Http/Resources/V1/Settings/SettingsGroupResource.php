<?php

namespace App\Http\Resources\V1\Settings;

use App\Http\Resources\V1\Dashboard\DashboardAnimalResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Values of one settings tab (see App\Enums\SettingsGroup).
 *
 * @property array<string, mixed> $resource
 */
class SettingsGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $values = $this->resource;

        if (array_key_exists('featured_animals', $values)) {
            $values['featured_animals'] = DashboardAnimalResource::collection($values['featured_animals'])->resolve($request);
        }

        return $values;
    }
}
