<?php

namespace Tests\Feature\Models;

use App\Enums\PermissionKey;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_has_permission_through_any_assigned_role(): void
    {
        $user = User::factory()->worker()->create();

        $this->assertTrue($user->hasPermission(PermissionKey::WeightsCreate));
        $this->assertTrue($user->hasPermission('dashboard:health:create'));
        $this->assertFalse($user->hasPermission(PermissionKey::SalesCreate));
    }

    public function test_owner_flag_comes_from_an_owner_role(): void
    {
        $this->assertTrue(User::factory()->owner()->create()->isOwner());
        $this->assertFalse(User::factory()->worker()->create()->isOwner());
    }

    public function test_inactive_user_has_no_permissions_and_is_not_owner(): void
    {
        $user = User::factory()->owner()->inactive()->create();

        $this->assertFalse($user->isOwner());
        $this->assertFalse($user->hasPermission(PermissionKey::AnimalsView));
    }

    public function test_permissions_are_loaded_once_per_user_instance(): void
    {
        $user = User::factory()->worker()->create();

        $user->hasPermission(PermissionKey::AnimalsView);

        DB::enableQueryLog();
        $user->hasPermission(PermissionKey::WeightsCreate);
        $user->hasPermission(PermissionKey::SalesCreate);
        $user->isOwner();

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_flushing_the_permission_cache_picks_up_new_roles(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->hasPermission(PermissionKey::QrView));

        $user->roles()->attach(Role::query()->where('slug', 'pemilik')->sole());
        $user->flushPermissionCache();

        $this->assertTrue($user->hasPermission(PermissionKey::QrView));
    }

    public function test_password_and_remember_token_are_hidden(): void
    {
        $array = User::factory()->create()->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }
}
