<?php

namespace App\Http\Resources\V1\Rbac;

use App\Models\Role;
use App\Models\User;
use App\Services\Rbac\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff account as shown on the users management page. Expects `roles` loaded.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $service = app(UserManagementService::class);
        $actor = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'is_owner' => $service->hasOwnerRole($this->resource),
            'is_self' => $actor?->is($this->resource) ?? false,
            'roles' => $this->roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'slug' => $role->slug,
                'name' => $role->name,
                'is_owner' => $role->is_owner,
            ])->values(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'abilities' => $actor ? $service->abilitiesFor($actor, $this->resource) : ['update' => false, 'deactivate' => false, 'reset_password' => false],
        ];
    }
}
