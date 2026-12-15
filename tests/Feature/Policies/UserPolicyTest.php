<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Policies\UserPolicy;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Ability => [ability, gate arguments, permissions (any one grants it)]. The target account has
     * no roles, so the account rule never refuses here.
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', fn (): mixed => User::class, [PermissionKey::UsersView]],
            'view' => ['view', fn (): mixed => User::factory()->create(), [PermissionKey::UsersView]],
            'create' => ['create', fn (): mixed => User::class, [PermissionKey::UsersCreate]],
            'viewRoleOptions' => ['viewRoleOptions', fn (): mixed => User::class, [PermissionKey::UsersCreate, PermissionKey::UsersUpdate]],
            'update' => ['update', fn (): mixed => User::factory()->create(), [PermissionKey::UsersUpdate]],
            'deactivate' => ['deactivate', fn (): mixed => User::factory()->create(), [PermissionKey::UsersDeactivate]],
            'activate' => ['activate', fn (): mixed => User::factory()->create(), [PermissionKey::UsersDeactivate]],
            'resetPassword' => ['resetPassword', fn (): mixed => User::factory()->create(), [PermissionKey::UsersResetPassword]],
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

    public function test_only_owners_may_change_an_owner_account(): void
    {
        $ownerAccount = User::factory()->owner()->create();
        $manager = $this->userWith(PermissionKey::cases());

        foreach (['update', 'deactivate', 'activate', 'resetPassword'] as $ability) {
            $response = Gate::forUser($manager)->inspect($ability, $ownerAccount);

            $this->assertTrue($response->denied(), $ability);
            $this->assertSame(UserPolicy::OWNER_ONLY_MESSAGE, $response->message(), $ability);
            $this->assertTrue(Gate::forUser(User::factory()->owner()->create())->allows($ability, $ownerAccount), $ability);
        }
    }

    public function test_a_manager_may_not_change_an_account_with_more_access(): void
    {
        $chief = $this->userWith([PermissionKey::UsersUpdate, PermissionKey::SaleCorrectionsCreate]);
        $manager = $this->userWith([PermissionKey::UsersUpdate]);

        $response = Gate::forUser($manager)->inspect('update', $chief);

        $this->assertTrue($response->denied());
        $this->assertSame(UserPolicy::HIGHER_ACCESS_MESSAGE, $response->message());
    }

    public function test_a_manager_may_change_an_account_within_their_access(): void
    {
        $worker = User::factory()->worker()->create();
        $manager = $this->userWith([PermissionKey::UsersUpdate, ...PermissionKey::workerDefaults()]);

        $this->assertTrue(Gate::forUser($manager)->allows('update', $worker));
        $this->assertTrue(Gate::forUser($manager)->allows('update', $manager));
        $this->assertFalse(Gate::forUser($manager)->allows('resetPassword', $worker));
    }
}
