<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EloquentUserRepository implements UserRepository
{
    /**
     * Roles shown on the users page, with permission slugs for the anti-escalation checks.
     *
     * @var list<string>
     */
    private const array DISPLAY_RELATIONS = ['roles:id,slug,name,is_owner', 'roles.permissions:id,slug'];

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', mb_strtolower(trim($email)))->first();
    }

    /**
     * @param  array{q?: ?string, status?: ?string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;

        return User::query()
            ->with(self::DISPLAY_RELATIONS)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
            })
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderByDesc(
                DB::table('role_user')
                    ->join('roles', 'roles.id', '=', 'role_user.role_id')
                    ->whereColumn('role_user.user_id', 'users.id')
                    ->where('roles.is_owner', true)
                    ->selectRaw('count(*)'),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $roleIds
     */
    public function create(array $attributes, array $roleIds): User
    {
        $user = new User;
        $user->forceFill($attributes)->save();
        $user->roles()->sync($roleIds);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        $user->forceFill($attributes)->save();

        return $user;
    }

    /**
     * @param  list<int>  $roleIds
     */
    public function syncRoles(User $user, array $roleIds): void
    {
        $user->roles()->sync($roleIds);
        $user->unsetRelation('roles');
        $user->flushPermissionCache();
    }

    public function lockForUpdate(User $user): User
    {
        return User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }

    public function countActiveOwnersForUpdate(): int
    {
        return User::query()->active()->owners()->lockForUpdate()->get(['id'])->count();
    }

    public function ownerExists(): bool
    {
        return User::query()->owners()->exists();
    }

    public function signOutEverywhere(User $user, ?string $exceptSessionId = null): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->when($exceptSessionId !== null, fn ($query) => $query->where('id', '!=', $exceptSessionId))
                ->delete();
        }
    }

    public function loadForDisplay(User $user): User
    {
        return $user->load(self::DISPLAY_RELATIONS);
    }
}
