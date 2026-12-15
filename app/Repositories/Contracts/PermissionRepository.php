<?php

namespace App\Repositories\Contracts;

use App\Models\Permission;
use App\Repositories\Eloquent\EloquentPermissionRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

/**
 * The fixed, seeded permission list (App\Enums\PermissionKey).
 */
#[Bind(EloquentPermissionRepository::class)]
interface PermissionRepository
{
    /**
     * @return Collection<int, Permission>
     */
    public function all(): Collection;

    /**
     * @param  list<string>  $slugs
     * @return array<string, int> slug => id
     */
    public function idsForSlugs(array $slugs): array;
}
