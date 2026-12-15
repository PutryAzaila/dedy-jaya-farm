<?php

namespace Tests\Feature\Views;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Selection checkboxes and the sticky "N dipilih" bar on the Ternak list, Sampah, Kesehatan & Jadwal
 * and QR pages. Each bulk button is only rendered for users holding its permission.
 */
class BulkSelectionUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_owner_sees_every_bulk_action_on_the_animal_list(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertSee('data-bulk-select', false)
            ->assertSee('data-selection-bar', false)
            ->assertSee('data-bulk-action="publish"', false)
            ->assertSee('data-bulk-action="hide"', false)
            ->assertSee('data-bulk-action="trash"', false)
            ->assertSee('data-bulk-action="print-qr"', false)
            ->assertSee('Pilih semua di halaman ini')
            ->assertSee('dipilih');
    }

    public function test_worker_gets_no_selection_on_the_animal_list(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertDontSee('data-bulk-select', false)
            ->assertDontSee('data-selection-bar', false)
            ->assertDontSee('data-bulk-action', false);
    }

    public function test_animal_list_only_shows_the_actions_the_user_may_use(): void
    {
        $this->actingAs($this->userWith(PermissionKey::AnimalsView, PermissionKey::AnimalsPublish))
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertSee('data-bulk-select', false)
            ->assertSee('data-bulk-action="publish"', false)
            ->assertSee('data-bulk-action="hide"', false)
            ->assertDontSee('data-bulk-action="trash"', false)
            ->assertDontSee('data-bulk-action="print-qr"', false);

        $this->actingAs($this->userWith(PermissionKey::AnimalsView, PermissionKey::QrPrint))
            ->get('/dashboard/ternak')
            ->assertSee('data-bulk-action="print-qr"', false)
            ->assertSee(route('dashboard.qr.print'), false)
            ->assertDontSee('data-bulk-action="publish"', false)
            ->assertDontSee('data-bulk-action="trash"', false);

        $this->actingAs($this->userWith(PermissionKey::AnimalsView, PermissionKey::AnimalsDelete))
            ->get('/dashboard/ternak')
            ->assertSee('data-bulk-action="trash"', false)
            ->assertDontSee('data-bulk-action="publish"', false);
    }

    public function test_trash_page_offers_bulk_restore(): void
    {
        $this->actingAs($this->userWith(PermissionKey::AnimalsView, PermissionKey::AnimalsRestore))
            ->get('/dashboard/ternak/sampah')
            ->assertOk()
            ->assertSee('data-bulk-select', false)
            ->assertSee('data-selection-bar', false)
            ->assertSee('data-bulk-action="restore"', false)
            ->assertSee('Pulihkan terpilih');
    }

    public function test_health_overview_bulk_complete_needs_the_complete_permission(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get('/dashboard/kesehatan')
            ->assertOk()
            ->assertSee('data-bulk-select', false)
            ->assertSee('data-bulk-action="complete"', false)
            ->assertSee('Tandai selesai');

        $this->actingAs($this->userWith(PermissionKey::HealthView, PermissionKey::HealthCreate))
            ->get('/dashboard/kesehatan')
            ->assertOk()
            ->assertDontSee('data-bulk-select', false)
            ->assertDontSee('data-bulk-action', false);
    }

    public function test_qr_page_bulk_buttons_follow_permissions(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr')
            ->assertOk()
            ->assertSee('data-selection-bar', false)
            ->assertSee('data-bulk-action="print-qr"', false)
            ->assertSee('data-bulk-action="delete-qr"', false);

        $this->actingAs($this->userWith(PermissionKey::QrView, PermissionKey::QrPrint))
            ->get('/dashboard/qr')
            ->assertOk()
            ->assertSee('data-bulk-action="print-qr"', false)
            ->assertDontSee('data-bulk-action="delete-qr"', false);

        $this->actingAs($this->userWith(PermissionKey::QrView, PermissionKey::QrDelete))
            ->get('/dashboard/qr')
            ->assertOk()
            ->assertSee('data-bulk-action="delete-qr"', false)
            ->assertDontSee('data-bulk-action="print-qr"', false);
    }

    public function test_bulk_scripts_confirm_and_summarise_results(): void
    {
        $helper = file_get_contents(resource_path('js/lib/bulk.js'));

        $this->assertStringContainsString("Alpine.store('confirm').ask", $helper);
        $this->assertStringContainsString('berhasil', $helper);
        $this->assertStringContainsString('dilewati', $helper);

        foreach (['pages/dashboard/animals/index.js', 'pages/dashboard/animals/trash.js', 'pages/dashboard/records/health-overview.js', 'pages/dashboard/qr/index.js'] as $script) {
            $this->assertStringContainsString('runBulkAction', file_get_contents(resource_path('js/'.$script)), $script);
        }
    }

    private function userWith(PermissionKey ...$permissions): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()
            ->whereIn('slug', array_map(fn (PermissionKey $permission): string => $permission->value, $permissions))
            ->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
