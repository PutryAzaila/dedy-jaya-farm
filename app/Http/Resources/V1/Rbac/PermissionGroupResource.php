<?php

namespace App\Http\Resources\V1\Rbac;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One permission group for the role checklist.
 *
 * @property array{group: string, permissions: list<array{slug: string, name: string, grantable: bool}>} $resource
 */
class PermissionGroupResource extends JsonResource
{
    /**
     * @return array{group: string, permissions: list<array{slug: string, name: string, grantable: bool}>}
     */
    public function toArray(Request $request): array
    {
        return [
            'group' => $this->resource['group'],
            'permissions' => $this->resource['permissions'],
        ];
    }
}
