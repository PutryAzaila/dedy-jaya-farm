<?php

namespace Tests\Unit\Enums;

use App\Enums\PermissionKey;
use PHPUnit\Framework\TestCase;

class PermissionKeyTest extends TestCase
{
    public function test_every_permission_uses_the_area_feature_action_format(): void
    {
        foreach (PermissionKey::cases() as $permission) {
            $this->assertMatchesRegularExpression('/^[a-z]+:[a-z-]+:[a-z-]+$/', $permission->value);
            $this->assertSame(
                implode(':', [$permission->area(), $permission->feature(), $permission->action()]),
                $permission->value,
            );
        }
    }

    public function test_every_permission_has_an_indonesian_group_and_label(): void
    {
        foreach (PermissionKey::cases() as $permission) {
            $this->assertNotSame('', $permission->areaLabel(), $permission->value);
            $this->assertNotSame('', $permission->group(), $permission->value);
            $this->assertNotSame('', $permission->label(), $permission->value);
            $this->assertLessThanOrEqual(50, mb_strlen($permission->group()), $permission->value);
            $this->assertLessThanOrEqual(120, mb_strlen($permission->label()), $permission->value);
        }
    }

    public function test_labels_are_unique_within_a_group(): void
    {
        $seen = [];

        foreach (PermissionKey::cases() as $permission) {
            $key = $permission->group().'|'.$permission->label();
            $this->assertArrayNotHasKey($key, $seen, $permission->value);
            $seen[$key] = true;
        }
    }

    public function test_one_feature_always_belongs_to_one_group(): void
    {
        $groups = [];

        foreach (PermissionKey::cases() as $permission) {
            $groups[$permission->feature()][$permission->group()] = true;
        }

        foreach ($groups as $feature => $labels) {
            $this->assertCount(1, $labels, $feature);
        }
    }

    public function test_contains_the_agreed_permission_slugs(): void
    {
        $this->assertEqualsCanonicalizing([
            'dashboard:home:view',
            'dashboard:profile:view', 'dashboard:profile:update',
            'dashboard:animals:view', 'dashboard:animals:create', 'dashboard:animals:update', 'dashboard:animals:delete',
            'dashboard:animals:restore', 'dashboard:animals:archive', 'dashboard:animals:publish',
            'dashboard:animal-photos:manage',
            'dashboard:breeds:view', 'dashboard:breeds:create', 'dashboard:breeds:update', 'dashboard:breeds:delete',
            'dashboard:weights:view', 'dashboard:weights:create', 'dashboard:weights:update', 'dashboard:weights:delete',
            'dashboard:health:view', 'dashboard:health:create', 'dashboard:health:update', 'dashboard:health:delete', 'dashboard:health:complete',
            'dashboard:bookings:view', 'dashboard:bookings:create', 'dashboard:bookings:extend', 'dashboard:bookings:cancel',
            'dashboard:booking-requests:view', 'dashboard:booking-requests:confirm', 'dashboard:booking-requests:reject',
            'dashboard:sales:view', 'dashboard:sales:create',
            'dashboard:sale-corrections:view', 'dashboard:sale-corrections:create',
            'dashboard:qr:view', 'dashboard:qr:create', 'dashboard:qr:update', 'dashboard:qr:assign', 'dashboard:qr:release',
            'dashboard:qr:delete', 'dashboard:qr:print',
            'dashboard:reports:view',
            'dashboard:finance:view',
            'dashboard:settings:view', 'dashboard:settings:update',
            'dashboard:users:view', 'dashboard:users:create', 'dashboard:users:update', 'dashboard:users:deactivate',
            'dashboard:users:reset-password',
            'dashboard:roles:view', 'dashboard:roles:create', 'dashboard:roles:update', 'dashboard:roles:delete',
        ], PermissionKey::values());
    }

    public function test_worker_defaults_cover_daily_animal_care_only(): void
    {
        $this->assertEqualsCanonicalizing([
            PermissionKey::HomeView,
            PermissionKey::ProfileView,
            PermissionKey::ProfileUpdate,
            PermissionKey::AnimalsView,
            PermissionKey::WeightsView,
            PermissionKey::WeightsCreate,
            PermissionKey::WeightsUpdate,
            PermissionKey::HealthView,
            PermissionKey::HealthCreate,
            PermissionKey::HealthUpdate,
            PermissionKey::HealthComplete,
        ], PermissionKey::workerDefaults());
    }

    public function test_cases_keep_the_order_used_by_the_role_editor(): void
    {
        $features = array_values(array_unique(array_map(fn (PermissionKey $permission): string => $permission->feature(), PermissionKey::cases())));

        $this->assertSame([
            'home', 'profile', 'animals', 'animal-photos', 'breeds', 'weights', 'health', 'bookings', 'booking-requests',
            'sales', 'sale-corrections', 'qr', 'reports', 'finance', 'settings', 'users', 'roles',
        ], $features);
    }
}
