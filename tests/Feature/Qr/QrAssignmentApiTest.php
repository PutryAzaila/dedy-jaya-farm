<?php

namespace Tests\Feature\Qr;

use App\Enums\ArchiveReason;
use App\Models\Animal;
use App\Models\Permission;
use App\Models\QrScan;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrAssignmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    private function openAssignmentCount(QrTag $tag): int
    {
        return QrTagAssignment::query()->where('qr_tag_id', $tag->id)->whereNull('released_at')->count();
    }

    public function test_owner_attaches_a_free_tag_to_an_available_animal(): void
    {
        $owner = $this->owner();
        $animal = Animal::factory()->goat()->available()->create(['name' => 'Bejo']);
        $tag = QrTag::factory()->create(['code' => 'Q003']);

        $this->actingAs($owner)
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id])
            ->assertOk()
            ->assertJsonPath('data.code', 'Q003')
            ->assertJsonPath('data.is_assigned', true)
            ->assertJsonPath('data.animal.id', $animal->id)
            ->assertJsonPath('message', 'QR Q003 sudah dipasang ke Bejo.');

        $this->assertDatabaseHas('qr_tag_assignments', [
            'qr_tag_id' => $tag->id,
            'animal_id' => $animal->id,
            'assigned_by' => $owner->id,
            'released_at' => null,
        ]);
    }

    public function test_tag_cannot_go_on_an_animal_that_is_not_available(): void
    {
        $tag = QrTag::factory()->create();
        $this->actingAs($this->owner());

        foreach ([
            Animal::factory()->booked()->create(),
            Animal::factory()->sold()->create(),
            Animal::factory()->archived(ArchiveReason::Died)->create(),
        ] as $animal) {
            $this->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['animal_id' => 'QR baru hanya bisa dipasang ke ternak yang masih tersedia (belum dipesan atau terjual).']);
        }

        $this->assertDatabaseCount('qr_tag_assignments', 0);
    }

    public function test_animal_must_exist_and_not_be_in_the_trash(): void
    {
        $tag = QrTag::factory()->create();
        $trashed = Animal::factory()->available()->create();
        $trashed->delete();
        $this->actingAs($this->owner());

        $this->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $trashed->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['animal_id' => 'Ternak yang dipilih tidak ditemukan.']);
        $this->postJson("/api/v1/qr-tags/{$tag->id}/assign", [])
            ->assertUnprocessable()->assertJsonValidationErrors(['animal_id' => 'Pilih ternak yang mau dipasangi QR.']);
    }

    public function test_assigning_a_tag_to_the_animal_that_already_has_it_changes_nothing(): void
    {
        $animal = Animal::factory()->available()->create();
        $tag = QrTag::factory()->assigned($animal)->create();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id])
            ->assertOk()
            ->assertJsonPath('data.animal.id', $animal->id);

        $this->assertDatabaseCount('qr_tag_assignments', 1);
    }

    public function test_moving_a_tag_from_another_active_animal_needs_confirmation(): void
    {
        $holder = Animal::factory()->available()->create(['name' => 'Gatot', 'tag_number' => 'DJF-5000']);
        $target = Animal::factory()->available()->create();
        $tag = QrTag::factory()->assigned($holder)->create(['code' => 'Q001']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $target->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['move' => 'QR Q001 masih terpasang di Gatot (DJF-5000). Pindahkan ke ternak ini?']);

        $this->assertSame($holder->id, $tag->fresh()->openAssignment->animal_id);
    }

    public function test_confirmed_move_releases_the_old_holder_and_attaches_the_new_one(): void
    {
        $holder = Animal::factory()->booked()->create();
        $target = Animal::factory()->available()->create(['name' => 'Raja']);
        $tag = QrTag::factory()->assigned($holder)->create(['code' => 'Q001']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $target->id, 'move' => true])
            ->assertOk()
            ->assertJsonPath('data.animal.id', $target->id)
            ->assertJsonPath('message', 'QR Q001 sudah dipindah ke Raja.');

        $this->assertSame(1, $this->openAssignmentCount($tag));
        $this->assertNotNull(QrTagAssignment::query()->where('animal_id', $holder->id)->value('released_at'));
    }

    public function test_tag_left_on_a_sold_animal_is_released_automatically(): void
    {
        $sold = Animal::factory()->sold()->create();
        $target = Animal::factory()->available()->create();
        $tag = QrTag::factory()->create();
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $sold->id]);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $target->id])
            ->assertOk()
            ->assertJsonPath('data.animal.id', $target->id);

        $this->assertSame(1, $this->openAssignmentCount($tag));
    }

    public function test_animal_keeps_only_one_tag_so_its_previous_tag_is_released(): void
    {
        $animal = Animal::factory()->available()->create();
        $oldTag = QrTag::factory()->assigned($animal)->create(['code' => 'Q001']);
        $newTag = QrTag::factory()->create(['code' => 'Q002']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$newTag->id}/assign", ['animal_id' => $animal->id])
            ->assertOk()
            ->assertJsonPath('released_code', 'Q001');

        $this->assertSame(0, $this->openAssignmentCount($oldTag));
        $this->assertSame(1, $this->openAssignmentCount($newTag));
    }

    public function test_owner_releases_an_attached_tag(): void
    {
        $animal = Animal::factory()->available()->create(['name' => 'Bento']);
        $tag = QrTag::factory()->assigned($animal)->create(['code' => 'Q009']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/release")
            ->assertOk()
            ->assertJsonPath('data.is_assigned', false)
            ->assertJsonPath('data.animal', null)
            ->assertJsonPath('message', 'QR Q009 sudah dilepas dari Bento. QR ini bisa dipakai lagi.');

        $this->assertSame(0, $this->openAssignmentCount($tag));
        $this->assertDatabaseCount('qr_tag_assignments', 1);
    }

    public function test_releasing_a_free_tag_is_rejected(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q002']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/release")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qr_tag' => 'QR Q002 belum dipasang ke ternak mana pun.']);
    }

    public function test_worker_cannot_assign_or_release(): void
    {
        $animal = Animal::factory()->available()->create();
        $tag = QrTag::factory()->create();
        $this->actingAs(User::factory()->worker()->create());

        $this->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id])->assertForbidden();
        $this->postJson("/api/v1/qr-tags/{$tag->id}/release")->assertForbidden();
        $this->postJson("/api/v1/animals/{$animal->id}/qr-tag")->assertForbidden();
        $this->deleteJson("/api/v1/animals/{$animal->id}/qr-tag")->assertForbidden();
        $this->assertDatabaseCount('qr_tag_assignments', 0);
    }

    public function test_animal_qr_tab_without_tag(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->actingAs($this->owner())
            ->getJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertOk()
            ->assertJsonPath('data.tag', null)
            ->assertJsonPath('data.can_manage', true)
            ->assertJsonPath('data.can_attach', true)
            ->assertJsonPath('data.next_code', 'Q001')
            ->assertJsonPath('data.animal.id', $animal->id)
            ->assertJsonPath('data.scans.total', 0);
    }

    public function test_animal_qr_tab_with_tag_includes_inline_svg_and_scan_numbers(): void
    {
        $animal = Animal::factory()->available()->create();
        $tag = QrTag::factory()->assigned($animal)->create(['code' => 'Q012']);
        QrScan::factory()->count(2)->create(['qr_tag_id' => $tag->id, 'animal_id' => $animal->id, 'scanned_at' => now()->subDays(3)]);

        $response = $this->actingAs($this->owner())->getJson("/api/v1/animals/{$animal->id}/qr-tag");

        $response->assertOk()
            ->assertJsonPath('data.tag.code', 'Q012')
            ->assertJsonPath('data.scans.total', 2)
            ->assertJsonPath('data.scans.last_30_days', 2)
            ->assertJsonStructure(['data' => ['tag' => ['svg', 'url', 'download_png_url'], 'scans' => ['last_scanned_at'], 'history']]);
        $this->assertStringStartsWith('<svg', $response->json('data.tag.svg'));
    }

    public function test_worker_without_qr_access_cannot_open_the_animal_qr_tab(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->getJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertForbidden();
    }

    public function test_qr_viewer_sees_the_animal_qr_tab_read_only(): void
    {
        $this->seed(RbacSeeder::class);
        $animal = Animal::factory()->available()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->where('slug', 'dashboard:qr:view')->pluck('id'));
        $viewer = User::factory()->create();
        $viewer->roles()->attach($role);

        $this->actingAs($viewer)
            ->getJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertOk()
            ->assertJsonPath('data.can_manage', false);
    }

    public function test_animal_qr_tab_says_why_a_booked_animal_cannot_get_a_new_tag(): void
    {
        $animal = Animal::factory()->booked()->create();

        $this->actingAs($this->owner())
            ->getJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertJsonPath('data.can_attach', false)
            ->assertJsonPath('data.attach_blocked_reason', 'QR baru hanya bisa dipasang ke ternak yang masih tersedia (belum dipesan atau terjual).');
    }

    public function test_trashed_animal_qr_tab_is_404(): void
    {
        $animal = Animal::factory()->available()->create();
        $animal->delete();

        $this->actingAs($this->owner())->getJson("/api/v1/animals/{$animal->id}/qr-tag")->assertNotFound();
    }

    public function test_create_and_attach_in_one_step(): void
    {
        QrTag::factory()->create(['code' => 'Q004']);
        $animal = Animal::factory()->available()->create(['name' => 'Slamet']);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertCreated()
            ->assertJsonPath('data.tag.code', 'Q005')
            ->assertJsonPath('data.tag.animal.id', $animal->id)
            ->assertJsonPath('message', 'QR Q005 sudah dibuat dan dipasang ke Slamet. Sekarang cetak labelnya.');

        $this->assertSame($animal->id, QrTag::query()->where('code', 'Q005')->sole()->openAssignment->animal_id);
    }

    public function test_create_and_attach_is_refused_when_the_animal_already_has_a_tag(): void
    {
        $animal = Animal::factory()->available()->withTag('Q001')->create();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_id' => 'Ternak ini sudah punya QR Q001.']);

        $this->assertDatabaseCount('qr_tags', 1);
    }

    public function test_create_and_attach_is_refused_for_a_sold_animal_and_creates_no_tag(): void
    {
        $animal = Animal::factory()->sold()->create();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_id']);

        $this->assertDatabaseCount('qr_tags', 0);
    }

    public function test_release_from_the_animal_tab(): void
    {
        $animal = Animal::factory()->available()->withTag('Q001')->create();

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertOk()
            ->assertJsonPath('data.tag', null);

        $this->assertDatabaseHas('qr_tag_assignments', ['animal_id' => $animal->id]);
        $this->assertSame(0, QrTagAssignment::query()->whereNull('released_at')->count());
    }

    public function test_release_from_the_animal_tab_without_tag_is_rejected(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/animals/{$animal->id}/qr-tag")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_id' => 'Ternak ini belum punya QR.']);
    }

    public function test_animal_options_list_only_available_animals_with_their_current_tag(): void
    {
        $withTag = Animal::factory()->available()->withTag('Q001')->create(['name' => 'Bolang']);
        $free = Animal::factory()->available()->create(['name' => 'Bagas']);
        Animal::factory()->sold()->create(['name' => 'Terjual']);
        Animal::factory()->booked()->create(['name' => 'Dipesan']);

        $response = $this->actingAs($this->owner())->getJson('/api/v1/qr-tags/animal-options');

        $response->assertOk()->assertJsonCount(2, 'data');
        $rows = collect($response->json('data'))->keyBy('id');
        $this->assertSame('Q001', $rows[$withTag->id]['qr_code']);
        $this->assertNull($rows[$free->id]['qr_code']);
        $this->assertSame('Bagas', $rows[$free->id]['name']);
    }

    public function test_animal_options_search_and_filter_animals_without_tag(): void
    {
        Animal::factory()->available()->withTag('Q001')->create(['name' => 'Bolang']);
        Animal::factory()->available()->create(['name' => 'Bagas', 'tag_number' => 'DJK-777']);
        $this->actingAs($this->owner());

        $this->getJson('/api/v1/qr-tags/animal-options?q=777')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bagas');
        $this->getJson('/api/v1/qr-tags/animal-options?without_tag=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bagas');
    }

    public function test_guest_cannot_use_the_animal_qr_tab(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->getJson("/api/v1/animals/{$animal->id}/qr-tag")->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/qr-tag")->assertUnauthorized();
        $this->deleteJson("/api/v1/animals/{$animal->id}/qr-tag")->assertUnauthorized();
        $this->assertDatabaseCount('qr_tags', 0);
    }

    public function test_unknown_animal_tab_is_404(): void
    {
        $this->actingAs($this->owner())->getJson('/api/v1/animals/999999/qr-tag')->assertNotFound();
    }

    public function test_tag_left_on_an_archived_animal_is_released_without_asking(): void
    {
        $archived = Animal::factory()->archived(ArchiveReason::Other)->create();
        $target = Animal::factory()->available()->create();
        $tag = QrTag::factory()->create(['code' => 'Q007']);
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $archived->id]);

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $target->id])
            ->assertOk()
            ->assertJsonPath('data.animal.id', $target->id);

        $this->assertSame(1, $this->openAssignmentCount($tag));
        $this->assertNotNull(QrTagAssignment::query()->where('animal_id', $archived->id)->value('released_at'));
    }

    public function test_tag_still_on_a_deleted_animal_can_be_released_from_the_qr_page(): void
    {
        $animal = Animal::factory()->available()->create(['name' => 'Hilang']);
        $tag = QrTag::factory()->assigned($animal)->create(['code' => 'Q008']);
        $animal->delete();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/release")
            ->assertOk()
            ->assertJsonPath('data.is_assigned', false)
            ->assertJsonPath('message', 'QR Q008 sudah dilepas dari Hilang. QR ini bisa dipakai lagi.');

        $this->assertSame(0, $this->openAssignmentCount($tag));
    }

    public function test_move_flag_must_be_a_yes_or_no_value(): void
    {
        $animal = Animal::factory()->available()->create();
        $tag = QrTag::factory()->create();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id, 'move' => 'mungkin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['move' => 'Pilihan pindahkan QR tidak valid.']);

        $this->assertSame(0, $this->openAssignmentCount($tag));
    }

    public function test_animal_id_is_required_to_assign(): void
    {
        $tag = QrTag::factory()->create();

        $this->actingAs($this->owner())
            ->postJson("/api/v1/qr-tags/{$tag->id}/assign", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_id' => 'Pilih ternak yang mau dipasangi QR.']);
    }
}
