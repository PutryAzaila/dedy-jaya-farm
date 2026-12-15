<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\RolePolicy;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class RolePolicyTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Ability => [ability, gate arguments, permissions (any one grants it)] for a custom role.
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', fn (): mixed => Role::class, [PermissionKey::RolesView]],
            'view' => ['view', fn (): mixed => Role::factory()->create(), [PermissionKey::RolesView]],
            'create' => ['create', fn (): mixed => Role::class, [PermissionKey::RolesCreate]],
            'update' => ['update', fn (): mixed => Role::factory()->create(), [PermissionKey::RolesUpdate]],
            'delete' => ['delete', fn (): mixed => Role::factory()->create(), [PermissionKey::RolesDelete]],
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

    public function test_only_owners_may_edit_the_owner_role(): void
    {
        $ownerRole = Role::query()->where('is_owner', true)->sole();
        $response = Gate::forUser($this->userWith(PermissionKey::cases()))->inspect('update', $ownerRole);

        $this->assertTrue($response->denied());
        $this->assertSame(RolePolicy::OWNER_ROLE_MESSAGE, $response->message());
        $this->assertTrue(Gate::forUser(User::factory()->owner()->create())->allows('update', $ownerRole));
    }

    public function test_only_owners_may_assign_the_owner_role(): void
    {
        $ownerRole = Role::query()->where('is_owner', true)->sole();

        $this->assertTrue(Gate::forUser(User::factory()->owner()->create())->allows('assign', $ownerRole));
        $this->assertFalse(Gate::forUser($this->userWith(PermissionKey::cases()))->allows('assign', $ownerRole));
        $this->assertFalse(Gate::forUser(User::factory()->owner()->inactive()->create())->allows('assign', $ownerRole));
    }

    public function test_a_role_may_be_assigned_only_by_someone_holding_all_its_permissions(): void
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', [PermissionKey::AnimalsView->value, PermissionKey::QrView->value])->pluck('id'));

        $this->assertTrue(Gate::forUser($this->userWith([PermissionKey::AnimalsView, PermissionKey::QrView]))->allows('assign', $role));
        $this->assertFalse(Gate::forUser($this->userWith([PermissionKey::AnimalsView]))->allows('assign', $role));
        $this->assertTrue(Gate::forUser($this->userWith([]))->allows('assign', Role::factory()->create()));
    }
}
