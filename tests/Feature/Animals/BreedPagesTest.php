<?php

namespace Tests\Feature\Animals;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreedPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function userWith(string ...$slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/dashboard/ras')->assertRedirect('/dashboard/masuk');
    }

    public function test_owner_sees_the_breeds_page_with_all_actions_and_a_menu_link(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ras')
            ->assertOk()
            ->assertSee('data-page="dashboard/breeds/index"', false)
            ->assertSee('Ras Ternak')
            ->assertSee('Tambah ras')
            ->assertSee('openEdit(breed)', false)
            ->assertSee('remove(breed)', false)
            ->assertSee(url('/dashboard/ras'), false);
    }

    /**
     * QA (revision 3 follow-up): the disabled "Hapus" on a breed in use gave no reason (a hover title only).
     */
    public function test_a_breed_in_use_shows_why_it_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ras')
            ->assertOk()
            ->assertSee('x-show="!breed.can_delete"', false)
            ->assertSee('Belum bisa dihapus: masih dipakai')
            ->assertSee(':aria-describedby="breed.can_delete ? null : `ras-${breed.id}-alasan`"', false);
    }

    public function test_viewer_without_edit_rights_gets_a_read_only_page(): void
    {
        $this->actingAs($this->userWith('dashboard:home:view', 'dashboard:breeds:view'))
            ->get('/dashboard/ras')
            ->assertOk()
            ->assertDontSee('openCreate()', false)
            ->assertDontSee('openEdit(breed)', false)
            ->assertDontSee('remove(breed)', false);
    }

    public function test_worker_cannot_open_the_breeds_page_or_see_the_menu_link(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/dashboard/ras')->assertForbidden();
        $this->actingAs($worker)->get('/dashboard/ternak')->assertOk()->assertDontSee(url('/dashboard/ras'), false);
    }
}
