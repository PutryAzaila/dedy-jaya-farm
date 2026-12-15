<?php

namespace App\Http\Resources\V1\Rbac;

use App\Models\Permission;
use App\Models\Role;
use App\Services\Rbac\RoleManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Role with its permission slugs and member count. Expects `permissions` loaded and `users_count`.
 *
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'is_system' => $this->is_system,
            'is_owner' => $this->is_owner,
            'users_count' => (int) ($this->users_count ?? 0),
            'permissions' => $this->permissions->map(fn (Permission $permission): string => $permission->slug)->values(),
            'abilities' => $request->user()
                ? app(RoleManagementService::class)->abilitiesFor($request->user(), $this->resource)
                : ['update' => false, 'delete' => false],
        ];
    }
}
