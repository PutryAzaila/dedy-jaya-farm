<?php

namespace App\Http\Resources\V1\Rbac;

use App\Models\Role;
use App\Services\Rbac\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Role choice in the user form. `assignable` is false for owner roles unless the actor is an owner,
 * and for roles holding permissions the actor does not have. Expects `permissions` loaded.
 *
 * @mixin Role
 */
class RoleOptionResource extends JsonResource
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
            'is_owner' => $this->is_owner,
            'assignable' => $request->user() !== null && app(UserManagementService::class)->canAssignRole($request->user(), $this->resource),
        ];
    }
}
