<?php

namespace App\Http\Resources\V1\Auth;

use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user as used by $store.auth (GET /api/v1/me).
 *
 * @mixin User
 */
class CurrentUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('roles:id,slug,name,is_owner');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_owner' => $this->resource->isOwner(),
            'roles' => $this->roles->map(fn (Role $role): array => ['id' => $role->id, 'slug' => $role->slug, 'name' => $role->name])->values(),
            'permissions' => app(AuthService::class)->permissionsOf($this->resource),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
        ];
    }
}
