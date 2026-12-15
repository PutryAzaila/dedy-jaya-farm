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
 *
 * Upgrade path: roles still holding the old "feature.action" permissions get the
 * equivalent granular keys before the obsolete rows are deleted, so re-running this
 * seeder (or the upgrade migration) on an existing database keeps every role working.
 */
class RbacSeeder extends Seeder
{
    /**
     * Old permission slug => granular permissions it used to allow.
     *
     * @var array<string, list<PermissionKey>>
     */
    public const array LEGACY_PERMISSIONS = [
        'dashboard.view' => [PermissionKey::HomeView, PermissionKey::ProfileView, PermissionKey::ProfileUpdate],
        'dashboard.finance' => [PermissionKey::ReportsView, PermissionKey::FinanceView],
        'animals.view' => [PermissionKey::AnimalsView, PermissionKey::BreedsView],
        'animals.create' => [PermissionKey::AnimalsCreate, PermissionKey::AnimalPhotosManage, PermissionKey::BreedsCreate],
        'animals.update' => [PermissionKey::AnimalsUpdate, PermissionKey::AnimalsPublish, PermissionKey::AnimalPhotosManage, PermissionKey::BreedsCreate],
        'animals.delete' => [PermissionKey::AnimalsDelete, PermissionKey::AnimalsRestore, PermissionKey::AnimalsArchive],
        'weights.manage' => [PermissionKey::WeightsView, PermissionKey::WeightsCreate, PermissionKey::WeightsUpdate, PermissionKey::WeightsDelete],
        'health.manage' => [PermissionKey::HealthView, PermissionKey::HealthCreate, PermissionKey::HealthUpdate, PermissionKey::HealthDelete, PermissionKey::HealthComplete],
        'bookings.manage' => [
            PermissionKey::BookingsView, PermissionKey::BookingsCreate, PermissionKey::BookingsExtend, PermissionKey::BookingsCancel,
            PermissionKey::BookingRequestsView, PermissionKey::BookingRequestsConfirm, PermissionKey::BookingRequestsReject,
        ],
        'sales.manage' => [PermissionKey::SalesView, PermissionKey::SalesCreate],
        'sales.correct' => [PermissionKey::SaleCorrectionsView, PermissionKey::SaleCorrectionsCreate],
        'qr.manage' => [
            PermissionKey::QrView, PermissionKey::QrCreate, PermissionKey::QrUpdate, PermissionKey::QrAssign,
            PermissionKey::QrRelease, PermissionKey::QrDelete, PermissionKey::QrPrint,
        ],
        'settings.manage' => [PermissionKey::SettingsView, PermissionKey::SettingsUpdate],
        'users.manage' => [
            PermissionKey::UsersView, PermissionKey::UsersCreate, PermissionKey::UsersUpdate,
            PermissionKey::UsersDeactivate, PermissionKey::UsersResetPassword,
        ],
        'roles.manage' => [PermissionKey::RolesView, PermissionKey::RolesCreate, PermissionKey::RolesUpdate, PermissionKey::RolesDelete],
    ];

    /**
     * Old default permissions of the worker role; replaced by PermissionKey::workerDefaults() on upgrade.
     *
     * @var list<string>
     */
    private const array LEGACY_WORKER_DEFAULTS = ['dashboard.view', 'animals.view', 'weights.manage', 'health.manage'];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (PermissionKey::cases() as $permission) {
                Permission::query()->updateOrCreate(
                    ['slug' => $permission->value],
                    ['name' => $permission->label(), 'group' => $permission->group()],
                );
            }

            $this->translateLegacyGrants();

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
                $worker->permissions()->sync($this->permissionIds(PermissionKey::workerDefaults()));
            }
        });
    }

    /**
     * Gives every role holding old-style permissions the granular keys they stand for.
     */
    private function translateLegacyGrants(): void
    {
        $legacyPermissions = Permission::query()
            ->whereIn('slug', array_keys(self::LEGACY_PERMISSIONS))
            ->with('roles:id,slug')
            ->get(['id', 'slug']);

        $legacySlugsByRole = [];
        $roles = [];

        foreach ($legacyPermissions as $permission) {
            foreach ($permission->roles as $role) {
                $legacySlugsByRole[$role->id][] = $permission->slug;
                $roles[$role->id] = $role;
            }
        }

        foreach ($legacySlugsByRole as $roleId => $legacySlugs) {
            $role = $roles[$roleId];
            $keys = [];

            if ($role->slug === Role::WORKER_SLUG) {
                $keys = PermissionKey::workerDefaults();
                $legacySlugs = array_diff($legacySlugs, self::LEGACY_WORKER_DEFAULTS);
            }

            foreach ($legacySlugs as $slug) {
                $keys = [...$keys, ...self::LEGACY_PERMISSIONS[$slug]];
            }

            $role->permissions()->syncWithoutDetaching($this->permissionIds($keys));
        }
    }

    /**
     * @param  list<PermissionKey>  $keys
     * @return list<int>
     */
    private function permissionIds(array $keys): array
    {
        return Permission::query()
            ->whereIn('slug', array_unique(array_map(fn (PermissionKey $key): string => $key->value, $keys)))
            ->pluck('id')
            ->all();
    }
}
