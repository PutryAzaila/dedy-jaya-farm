<?php

namespace Tests\Unit\Enums;

use App\Enums\PermissionKey;
use PHPUnit\Framework\TestCase;

class PermissionKeyTest extends TestCase
{
    public function test_every_permission_has_a_dotted_slug_group_and_label(): void
    {
        foreach (PermissionKey::cases() as $permission) {
            $this->assertMatchesRegularExpression('/^[a-z]+\.[a-z]+$/', $permission->value);
            $this->assertNotSame('', $permission->group());
            $this->assertNotSame('', $permission->label());
        }
    }

    public function test_contains_the_agreed_permission_slugs(): void
    {
        $this->assertEqualsCanonicalizing([
            'dashboard.view', 'dashboard.finance',
            'animals.view', 'animals.create', 'animals.update', 'animals.delete',
            'weights.manage', 'health.manage',
            'bookings.manage', 'sales.manage', 'sales.correct',
            'qr.manage', 'settings.manage', 'users.manage', 'roles.manage',
        ], PermissionKey::values());
    }

    public function test_worker_defaults_cover_daily_animal_care_only(): void
    {
        $this->assertEqualsCanonicalizing([
            PermissionKey::DashboardView,
            PermissionKey::AnimalsView,
            PermissionKey::WeightsManage,
            PermissionKey::HealthManage,
        ], PermissionKey::workerDefaults());
    }
}
