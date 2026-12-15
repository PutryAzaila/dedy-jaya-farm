<?php

namespace App\Http\Resources\V1\Settings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET /api/v1/settings: every settings tab keyed by its slug.
 *
 * @property array<string, array<string, mixed>> $resource
 */
class SettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_map(
            fn (array $values): array => (new SettingsGroupResource($values))->resolve($request),
            $this->resource,
        );
    }
}
