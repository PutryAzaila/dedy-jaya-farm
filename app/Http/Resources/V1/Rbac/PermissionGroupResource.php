<?php

namespace App\Http\Resources\V1\Rbac;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One feature group of the role checklist ("Ternak", "Timbangan", …) inside its area.
 *
 * @property array{area: string, area_label: string, feature: string, group: string, permissions: list<array{slug: string, action: string, name: string, grantable: bool}>} $resource
 */
class PermissionGroupResource extends JsonResource
{
    /**
     * @return array{area: string, area_label: string, feature: string, group: string, permissions: list<array{slug: string, action: string, name: string, grantable: bool}>}
     */
    public function toArray(Request $request): array
    {
        return [
            'area' => $this->resource['area'],
            'area_label' => $this->resource['area_label'],
            'feature' => $this->resource['feature'],
            'group' => $this->resource['group'],
            'permissions' => $this->resource['permissions'],
        ];
    }
}
