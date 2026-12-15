<?php

namespace App\Http\Resources\V1\Setup;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{completed: bool, defaults?: array<string, mixed>} $resource
 */
class SetupStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
