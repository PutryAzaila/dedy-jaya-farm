<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\QrTag;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class QrTagPolicyTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Ability => [ability, gate arguments, permissions (any one grants it, all of them when the 4th value is true)].
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>, 3?: bool}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', fn (): mixed => QrTag::class, [PermissionKey::QrView]],
            'view' => ['view', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrView]],
            'viewImage' => ['viewImage', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrView, PermissionKey::QrPrint]],
            'create' => ['create', fn (): mixed => QrTag::class, [PermissionKey::QrCreate]],
            'createAndAssign' => ['createAndAssign', fn (): mixed => QrTag::class, [PermissionKey::QrCreate, PermissionKey::QrAssign], true],
            'update' => ['update', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrUpdate]],
            'assign' => ['assign', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrAssign]],
            'release' => ['release', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrRelease]],
            'delete' => ['delete', fn (): mixed => QrTag::factory()->create(), [PermissionKey::QrDelete]],
            'print' => ['print', fn (): mixed => QrTag::class, [PermissionKey::QrPrint]],
        ];
    }

    /**
     * @param  Closure(): mixed  $arguments
     * @param  list<PermissionKey>  $permissions
     */
    #[DataProvider('abilities')]
    public function test_ability_follows_its_permissions(string $ability, Closure $arguments, array $permissions, bool $needsAll = false): void
    {
        $this->assertAbilityFollowsPermissions($ability, $arguments, $permissions, $needsAll);
    }
}
