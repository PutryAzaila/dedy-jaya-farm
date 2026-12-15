<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\HealthRecord;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class HealthRecordPolicyTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Ability => [ability, gate arguments, permissions (any one grants it)].
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', fn (): mixed => HealthRecord::class, [PermissionKey::HealthView]],
            'create' => ['create', fn (): mixed => HealthRecord::class, [PermissionKey::HealthCreate]],
            'update' => ['update', fn (): mixed => HealthRecord::factory()->create(), [PermissionKey::HealthUpdate]],
            'complete' => ['complete', fn (): mixed => HealthRecord::factory()->scheduled()->create(), [PermissionKey::HealthComplete]],
            'complete many' => ['complete', fn (): mixed => HealthRecord::class, [PermissionKey::HealthComplete]],
            'delete' => ['delete', fn (): mixed => HealthRecord::factory()->create(), [PermissionKey::HealthDelete]],
            'restore' => ['restore', fn (): mixed => HealthRecord::factory()->create(), [PermissionKey::HealthDelete]],
        ];
    }

    /**
     * @param  Closure(): mixed  $arguments
     * @param  list<PermissionKey>  $permissions
     */
    #[DataProvider('abilities')]
    public function test_ability_follows_its_permissions(string $ability, Closure $arguments, array $permissions): void
    {
        $this->assertAbilityFollowsPermissions($ability, $arguments, $permissions);
    }
}
