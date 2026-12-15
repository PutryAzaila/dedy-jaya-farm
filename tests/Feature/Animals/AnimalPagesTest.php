<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_away_from_animal_pages(): void
    {
        $this->get('/dashboard/ternak')->assertRedirect();
    }

    public function test_list_page_renders_shell_with_skeleton_and_page_module(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertSee('data-page="dashboard/animals/index"', false)
            ->assertSee('aria-busy', false)
            ->assertSee('Semua aktif')
            ->assertDontSee('Tambah ternak</span>', false);
    }

    public function test_desktop_table_does_not_trap_wheel_scrolling_and_has_sortable_headers(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="[^"]*overflow-x-auto[^"]*"[^>]*>\s*<table/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*scroll-area[^"]*"[^>]*>\s*<table/', $html);

        foreach (['tag_number', 'name', 'breed', 'weight', 'age', 'price', 'arrived_at', 'status'] as $column) {
            $this->assertStringContainsString("sortBy('{$column}')", $html);
        }

        $this->assertStringContainsString('aria-sort', $html);
    }

    public function test_owner_sees_add_button_on_list(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertSee(route('dashboard.animals.create'), false);
    }

    public function test_user_without_permission_gets_403(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard/ternak')->assertForbidden();
    }

    public function test_create_page_is_for_users_who_may_create(): void
    {
        $this->actingAs(User::factory()->worker()->create())->get('/dashboard/ternak/baru')->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak/baru')
            ->assertOk()
            ->assertSee('data-page="dashboard/animals/form"', false)
            ->assertSee('Jenis ternak');
    }

    public function test_edit_page_embeds_the_animal_id(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/ternak/{$animal->id}/ubah")
            ->assertOk()
            ->assertSee('data-page="dashboard/animals/form"', false)
            ->assertSee('"animalId":'.$animal->id, false);

        $this->actingAs(User::factory()->worker()->create())->get("/dashboard/ternak/{$animal->id}/ubah")->assertForbidden();
    }

    public function test_detail_page_renders_tabs_and_owned_partials(): void
    {
        $animal = Animal::factory()->cow()->create(['name' => 'Bima']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->assertSee('data-page="dashboard/animals/show"', false)
            ->assertSee('Bima')
            ->assertSee('Ringkasan')
            ->assertSee('Hapus atau arsipkan');
    }

    public function test_worker_detail_page_has_no_danger_zone(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->assertDontSee('Hapus atau arsipkan');
    }

    /**
     * QA (revision 3 follow-up): a worker saw the cover "Tambah foto" link, which opens the photo tab where they cannot upload.
     */
    public function test_cover_add_photo_link_is_only_for_users_who_may_upload_photos(): void
    {
        $animal = Animal::factory()->cow()->create();
        $coverLink = '<a href="#foto" class="focus-ring absolute inset-0';

        $this->actingAs(User::factory()->worker()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->assertDontSee($coverLink, false)
            ->assertSee('"canManagePhotos":false', false);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->assertSee($coverLink, false)
            ->assertSee('"canManagePhotos":true', false);
    }

    public function test_detail_of_trashed_animal_is_404(): void
    {
        $animal = Animal::factory()->cow()->create();
        $animal->delete();

        $this->actingAs(User::factory()->owner()->create())->get("/dashboard/ternak/{$animal->id}")->assertNotFound();
    }

    public function test_trash_page(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak/sampah')
            ->assertOk()
            ->assertSee('data-page="dashboard/animals/trash"', false);

        $this->actingAs(User::factory()->worker()->create())->get('/dashboard/ternak/sampah')->assertForbidden();
    }

    public function test_list_page_uses_custom_controls_instead_of_native_ones(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->assertSee('Urutkan')
            ->assertSee('Lihat sampah')
            ->getContent();

        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringContainsString('data-form-control="search"', $html);
        $this->assertStringContainsString('data-form-control="select"', $html);
    }

    public function test_create_page_has_three_steps_and_custom_breed_combobox(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak/baru')
            ->assertOk()
            ->assertSee('Data utama')
            ->assertSee('Data tambahan')
            ->assertSee('Cukup 3 langkah')
            ->getContent();

        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringNotContainsString('<datalist', $html);
        $this->assertStringNotContainsString('type="date"', $html);
        $this->assertStringContainsString('data-form-control="combobox"', $html);
        $this->assertStringNotContainsString('>wajib<', $html);
    }

    public function test_detail_page_has_quick_actions_for_a_worker(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->assertSee('Aksi cepat')
            ->assertSee('Catat timbang')
            ->assertSee(route('dashboard.records.weigh', ['ternak' => $animal->id]), false)
            ->assertSee(route('dashboard.records.health', ['ternak' => $animal->id]), false);
    }
}
