<?php

namespace Tests\Feature\Dashboard;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Happy paths of the admin page shells, their 403s and the read-only variant for a view-only role.
 */
class AdminPageShellsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function userWith(PermissionKey ...$permissions): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', array_map(fn (PermissionKey $key): string => $key->value, $permissions))->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * @return array<string, array{string, string, PermissionKey, string}>
     */
    public static function shells(): array
    {
        return [
            'users' => ['/dashboard/pengguna', 'dashboard/rbac/users', PermissionKey::UsersView, 'Pengguna'],
            'roles' => ['/dashboard/peran', 'dashboard/rbac/roles', PermissionKey::RolesView, 'Peran &amp; Akses'],
            'profile' => ['/dashboard/profil', 'dashboard/profile', PermissionKey::ProfileView, 'Profil &amp; kata sandi'],
            'reports' => ['/dashboard/laporan', 'dashboard/reports', PermissionKey::ReportsView, 'Laporan'],
            'settings' => ['/dashboard/pengaturan', 'dashboard/settings/index', PermissionKey::SettingsView, 'Pengaturan'],
        ];
    }

    #[DataProvider('shells')]
    public function test_shell_renders_with_its_page_module_for_the_view_permission(string $url, string $page, PermissionKey $permission, string $title): void
    {
        $this->actingAs($this->userWith($permission))
            ->get($url)
            ->assertOk()
            ->assertSee('data-page="'.$page.'"', false)
            ->assertSee($title, false)
            ->assertSee('noindex', false);
    }

    #[DataProvider('shells')]
    public function test_shell_is_forbidden_without_the_view_permission(string $url, string $page, PermissionKey $permission, string $title): void
    {
        $this->get($url)->assertRedirect('/dashboard/masuk');
        $this->actingAs($this->userWith(PermissionKey::HomeView))->get($url)->assertForbidden();
    }

    public function test_view_only_roles_do_not_get_create_buttons(): void
    {
        $viewer = $this->userWith(PermissionKey::UsersView, PermissionKey::RolesView);

        $this->actingAs($viewer)->get('/dashboard/pengguna')->assertOk()->assertDontSee('icon="plus"', false)->assertDontSeeText('Tambah pengguna', false);
        $this->actingAs($viewer)->get('/dashboard/peran')->assertOk()->assertDontSeeText('Tambah peran', false);

        $manager = $this->userWith(PermissionKey::UsersView, PermissionKey::UsersCreate);
        $this->actingAs($manager)->get('/dashboard/pengguna')->assertOk()->assertSeeText('Tambah pengguna');
    }

    public function test_settings_are_read_only_without_the_update_permission(): void
    {
        $this->actingAs($this->userWith(PermissionKey::SettingsView))
            ->get('/dashboard/pengaturan')
            ->assertOk()
            ->assertSee('Hanya bisa dilihat')
            ->assertSee('<fieldset class="min-w-0" disabled', false);

        $this->actingAs($this->userWith(PermissionKey::SettingsView, PermissionKey::SettingsUpdate))
            ->get('/dashboard/pengaturan')
            ->assertOk()
            ->assertDontSee('Hanya bisa dilihat');
    }

    public function test_home_renders_for_a_user_with_only_the_home_permission(): void
    {
        $response = $this->actingAs($this->userWith(PermissionKey::HomeView))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-page="dashboard/home"', false);

        $response->assertDontSee('href="'.url('/dashboard/ternak/baru').'"', false);
        $response->assertDontSee('href="'.url('/dashboard/pengaturan').'"', false);
        $response->assertDontSee('href="'.url('/dashboard/pengguna').'"', false);
    }
}
