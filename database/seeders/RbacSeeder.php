<?php

namespace Database\Seeders;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent: syncs the permissions table with PermissionKey, makes sure the two
 * system roles exist, keeps the owner role complete and gives the worker role its
 * defaults on first creation only (later customisation through the UI is preserved).
 */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (PermissionKey::cases() as $permission) {
                Permission::query()->updateOrCreate(
                    ['slug' => $permission->value],
                    ['name' => $permission->label(), 'group' => $permission->group()],
                );
            }

            Permission::query()->whereNotIn('slug', PermissionKey::values())->delete();

            $owner = Role::query()->updateOrCreate(
                ['slug' => Role::OWNER_SLUG],
                [
                    'name' => 'Pemilik',
                    'description' => 'Pemilik peternakan. Bisa mengakses dan mengatur semuanya.',
                    'is_system' => true,
                    'is_owner' => true,
                ],
            );
            $owner->permissions()->sync(Permission::query()->pluck('id'));

            $worker = Role::query()->firstOrNew(['slug' => Role::WORKER_SLUG]);
            $isNewWorkerRole = ! $worker->exists;
            $worker->fill([
                'name' => 'Pekerja',
                'description' => 'Pekerja kandang. Bisa melihat ternak, mencatat timbangan dan kesehatan.',
                'is_system' => true,
                'is_owner' => false,
            ])->save();

            if ($isNewWorkerRole) {
                $worker->permissions()->sync(
                    Permission::query()
                        ->whereIn('slug', array_map(fn (PermissionKey $key): string => $key->value, PermissionKey::workerDefaults()))
                        ->pluck('id'),
                );
            }
        });
    }
}
