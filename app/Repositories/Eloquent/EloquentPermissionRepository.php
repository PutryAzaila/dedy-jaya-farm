<?php

namespace App\Repositories\Eloquent;

use App\Models\Permission;
use App\Repositories\Contracts\PermissionRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPermissionRepository implements PermissionRepository
{
    /**
     * @return Collection<int, Permission>
     */
    public function all(): Collection
    {
        return Permission::query()->orderBy('id')->get(['id', 'slug', 'name', 'group']);
    }

    /**
     * @param  list<string>  $slugs
     * @return array<string, int>
     */
    public function idsForSlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        return Permission::query()->whereIn('slug', $slugs)->pluck('id', 'slug')->all();
    }
}
