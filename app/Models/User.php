<?php

namespace App\Models;

use App\Enums\PermissionKey;
use App\Policies\UserPolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Farm staff account. Permissions come from roles; members of an `is_owner` role
 * bypass all Gate checks (see AuthorizationServiceProvider). Inactive users have no access.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $phone
 * @property bool $is_active
 * @property ?Carbon $last_login_at
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Per-instance memo of the user's access, so a request loads roles at most once.
     *
     * @var array{owner: bool, permissions: array<string, true>}|null
     */
    private ?array $accessCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Users holding a role flagged as owner.
     */
    #[Scope]
    protected function owners(Builder $query): void
    {
        $query->whereHas('roles', fn (Builder $roles) => $roles->where('is_owner', true));
    }

    public function isOwner(): bool
    {
        return $this->access()['owner'];
    }

    public function hasPermission(PermissionKey|string $permission): bool
    {
        $slug = $permission instanceof PermissionKey ? $permission->value : $permission;

        return isset($this->access()['permissions'][$slug]);
    }

    /**
     * True when the user holds at least one of the permissions (owners are handled by Gate::before).
     */
    public function hasAnyPermission(PermissionKey ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Forget memoized roles/permissions (call after changing this user's roles).
     */
    public function flushPermissionCache(): void
    {
        $this->accessCache = null;
    }

    /**
     * @return array{owner: bool, permissions: array<string, true>}
     */
    private function access(): array
    {
        if ($this->accessCache !== null) {
            return $this->accessCache;
        }

        if (! $this->exists || ! $this->is_active) {
            return $this->accessCache = ['owner' => false, 'permissions' => []];
        }

        $roles = $this->roles()->with('permissions:id,slug')->get(['roles.id', 'roles.is_owner']);
        $permissions = [];

        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[$permission->slug] = true;
            }
        }

        return $this->accessCache = [
            'owner' => $roles->contains(fn (Role $role): bool => $role->is_owner),
            'permissions' => $permissions,
        ];
    }
}
