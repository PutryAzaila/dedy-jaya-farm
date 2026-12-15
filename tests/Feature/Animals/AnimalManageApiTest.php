<?php

namespace Tests\Feature\Animals;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Breed;
use App\Models\Permission;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimalManageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_returns_full_detail_with_photos_and_archive_info(): void
    {
        $animal = Animal::factory()->goat()->withTag('Q010')->create(['name' => 'Mamat']);
        AnimalPhoto::factory()->count(2)->create(['animal_id' => $animal->id]);

        $this->actingAs(User::factory()->worker()->create())
            ->getJson("/api/v1/animals/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $animal->id)
            ->assertJsonPath('data.qr_tag.code', 'Q010')
            ->assertJsonCount(2, 'data.photos')
            ->assertJsonPath('data.archive', null)
            ->assertJsonPath('data.active_booking', null)
            ->assertJsonStructure(['data' => ['photos' => [['id', 'url', 'thumb_url', 'srcset', 'is_cover', 'is_processing', 'sort_order']], 'details' => ['ear_type', 'is_lactating']]]);
    }

    public function test_show_of_booked_animal_hides_buyer_name_from_workers(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->getJson("/api/v1/animals/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.active_booking.buyer_name', null)
            ->assertJsonStructure(['data' => ['active_booking' => ['id', 'expires_at', 'is_expired']]]);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals/{$animal->id}")
            ->assertJsonPath('data.active_booking.buyer_name', $animal->activeBooking->buyer->name);
    }

    public function test_admin_detail_and_photos_require_animals_view_even_for_published_animals(): void
    {
        $animal = Animal::factory()->cow()->create(['is_published' => true]);
        $userWithoutPermission = User::factory()->create();

        $this->actingAs($userWithoutPermission)->getJson("/api/v1/animals/{$animal->id}")->assertForbidden();
        $this->actingAs($userWithoutPermission)->getJson("/api/v1/animals/{$animal->id}/photos")->assertForbidden();
    }

    public function test_guest_gets_401_on_every_animal_endpoint(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->getJson("/api/v1/animals/{$animal->id}")->assertUnauthorized();
        $this->putJson("/api/v1/animals/{$animal->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/v1/animals/{$animal->id}")->assertUnauthorized();
        $this->getJson('/api/v1/animals/trash')->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/restore")->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/archive", ['reason' => 'mati'])->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/unarchive")->assertUnauthorized();
        $this->patchJson("/api/v1/animals/{$animal->id}/publish", ['is_published' => false])->assertUnauthorized();
        $this->patchJson("/api/v1/animals/{$animal->id}/qurban", ['qurban_override' => null])->assertUnauthorized();
        $this->getJson("/api/v1/animals/{$animal->id}/photos")->assertUnauthorized();
    }

    public function test_worker_cannot_use_owner_only_actions(): void
    {
        $animal = Animal::factory()->cow()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $trashed = Animal::factory()->cow()->create();
        $trashed->delete();
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->getJson('/api/v1/animals/trash')->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/animals/{$trashed->id}/restore")->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/animals/{$archived->id}/unarchive")->assertForbidden();
        $this->actingAs($worker)->patchJson("/api/v1/animals/{$animal->id}/publish", ['is_published' => false])->assertForbidden();

        $this->assertTrue($animal->fresh()->is_published);
        $this->assertSame(AnimalStatus::Archived, $archived->fresh()->status);
        $this->assertSoftDeleted($trashed);
    }

    public function test_changing_a_goat_to_male_clears_the_nursing_flag(): void
    {
        $goat = Animal::factory()->goat()->create(['gender' => 'betina']);
        $goat->goat()->update(['is_lactating' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/animals/{$goat->id}", [
                'tag_number' => $goat->tag_number,
                'breed_id' => $goat->breed_id,
                'gender' => 'jantan',
                'arrived_at' => $goat->arrived_at->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.details.is_lactating', false);

        $this->assertFalse((bool) $goat->goat()->sole()->is_lactating);
    }

    public function test_show_of_unknown_or_trashed_animal_is_404(): void
    {
        $user = User::factory()->owner()->create();
        $animal = Animal::factory()->cow()->create();
        $animal->delete();

        $this->actingAs($user)->getJson('/api/v1/animals/99999')->assertNotFound();
        $this->actingAs($user)->getJson("/api/v1/animals/{$animal->id}")->assertNotFound();
    }

    public function test_owner_updates_animal_and_details_but_slug_stays(): void
    {
        $animal = Animal::factory()->cow()->create(['name' => 'Bima', 'tag_number' => 'DJF-1']);
        $slug = $animal->slug;

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/animals/{$animal->id}", [
                'tag_number' => 'DJF-1',
                'name' => 'Bima Sakti',
                'breed_id' => $animal->breed_id,
                'gender' => 'jantan',
                'arrived_at' => now()->subWeek()->toDateString(),
                'price_min' => 30_000_000,
                'price_max' => 35_000_000,
                'details' => ['body_condition_score' => 4, 'is_nose_roped' => false],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Bima Sakti')
            ->assertJsonPath('data.slug', $slug)
            ->assertJsonPath('data.details.body_condition_score', 4)
            ->assertJsonPath('message', 'Perubahan data Sapi Bima Sakti (DJF-1) sudah disimpan.');
    }

    public function test_editor_without_publish_permission_cannot_change_website_visibility_through_the_form(): void
    {
        $this->seed(RbacSeeder::class);
        $animal = Animal::factory()->cow()->create(['tag_number' => 'DJF-1', 'is_published' => true]);
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->where('slug', 'dashboard:animals:update')->pluck('id'));
        $editor = User::factory()->create();
        $editor->roles()->attach($role);

        $this->actingAs($editor)
            ->putJson("/api/v1/animals/{$animal->id}", [
                'tag_number' => 'DJF-1',
                'breed_id' => $animal->breed_id,
                'gender' => 'jantan',
                'arrived_at' => now()->subWeek()->toDateString(),
                'is_published' => false,
            ])
            ->assertOk();

        $this->assertTrue($animal->fresh()->is_published);
        $this->actingAs($editor)->patchJson("/api/v1/animals/{$animal->id}/publish", ['is_published' => false])->assertForbidden();
    }

    public function test_update_cannot_change_species_or_status(): void
    {
        $animal = Animal::factory()->cow()->create();
        $user = User::factory()->owner()->create();
        $base = ['tag_number' => $animal->tag_number, 'breed_id' => $animal->breed_id, 'gender' => 'jantan', 'arrived_at' => now()->toDateString()];

        $this->actingAs($user)->putJson("/api/v1/animals/{$animal->id}", $base + ['species' => 'goat'])->assertUnprocessable();
        $this->actingAs($user)->putJson("/api/v1/animals/{$animal->id}", $base + ['status' => 'sold'])->assertUnprocessable();
        $this->actingAs($user)->putJson("/api/v1/animals/{$animal->id}", $base + ['initial_weight_kg' => 300])->assertUnprocessable();

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
    }

    public function test_update_tag_must_be_unique_but_may_keep_its_own(): void
    {
        Animal::factory()->cow()->create(['tag_number' => 'DJF-9']);
        $animal = Animal::factory()->cow()->create(['tag_number' => 'DJF-1']);
        $user = User::factory()->owner()->create();
        $base = ['breed_id' => $animal->breed_id, 'gender' => 'jantan', 'arrived_at' => now()->toDateString()];

        $this->actingAs($user)->putJson("/api/v1/animals/{$animal->id}", $base + ['tag_number' => 'DJF-9'])
            ->assertUnprocessable()->assertJsonValidationErrors('tag_number');
        $this->actingAs($user)->putJson("/api/v1/animals/{$animal->id}", $base + ['tag_number' => 'DJF-1'])->assertOk();
    }

    public function test_update_rejects_breed_of_other_species(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/animals/{$animal->id}", [
                'tag_number' => $animal->tag_number,
                'breed_id' => Breed::factory()->goat()->create()->id,
                'gender' => 'jantan',
                'arrived_at' => now()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('breed_id');
    }

    public function test_worker_cannot_update(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->putJson("/api/v1/animals/{$animal->id}", ['tag_number' => 'X'])
            ->assertForbidden();

        $this->assertSame($animal->tag_number, $animal->fresh()->tag_number);
        $this->assertEquals($animal->updated_at, $animal->fresh()->updated_at);
    }

    public function test_soft_delete_moves_animal_to_trash_and_releases_qr(): void
    {
        $animal = Animal::factory()->cow()->withTag('Q001')->create();
        $user = User::factory()->owner()->create();

        $this->actingAs($user)
            ->deleteJson("/api/v1/animals/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('message', "{$animal->display_name} dipindahkan ke Sampah. Anda masih bisa memulihkannya.");

        $this->assertSoftDeleted($animal);
        $this->assertNotNull(QrTagAssignment::query()->where('animal_id', $animal->id)->sole()->released_at);
    }

    public function test_booked_or_sold_animal_cannot_be_deleted(): void
    {
        $user = User::factory()->owner()->create();
        $booked = Animal::factory()->cow()->booked()->create();
        $sold = Animal::factory()->cow()->sold()->create();

        $this->actingAs($user)->deleteJson("/api/v1/animals/{$booked->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => 'Ternak yang sudah dipesan tidak bisa dihapus. Batalkan booking-nya dulu.']);
        $this->actingAs($user)->deleteJson("/api/v1/animals/{$sold->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => 'Ternak yang sudah terjual tidak bisa dihapus agar catatan penjualan tetap utuh.']);

        $this->assertNotSoftDeleted($booked);
        $this->assertNotSoftDeleted($sold);
    }

    public function test_worker_cannot_delete(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())->deleteJson("/api/v1/animals/{$animal->id}")->assertForbidden();
        $this->assertNotSoftDeleted($animal);
    }

    public function test_trash_lists_only_deleted_animals(): void
    {
        Animal::factory()->cow()->create();
        $trashed = Animal::factory()->goat()->create();
        $trashed->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals/trash')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $trashed->id)
            ->assertJsonPath('data.0.deleted_at', fn ($value) => $value !== null);

        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/animals/trash')->assertForbidden();
    }

    public function test_restore_brings_animal_back(): void
    {
        $animal = Animal::factory()->cow()->create();
        $animal->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson("/api/v1/animals/{$animal->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('message', "{$animal->display_name} sudah dipulihkan dari Sampah.");

        $this->assertNotSoftDeleted($animal);
    }

    public function test_restore_reattaches_the_qr_tag_released_by_the_trash_when_still_free(): void
    {
        $animal = Animal::factory()->cow()->withTag('Q010')->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->deleteJson("/api/v1/animals/{$animal->id}")->assertOk();
        $tag = QrTag::query()->where('code', 'Q010')->firstOrFail();
        $this->assertDatabaseMissing('qr_tag_assignments', ['qr_tag_id' => $tag->id, 'released_at' => null]);

        $this->postJson("/api/v1/animals/{$animal->id}/restore")
            ->assertOk()
            ->assertJsonPath('qr_code_reattached', 'Q010')
            ->assertJsonPath('message', "{$animal->display_name} sudah dipulihkan dari Sampah. QR Q010 dipasang kembali.");

        $this->assertDatabaseHas('qr_tag_assignments', ['qr_tag_id' => $tag->id, 'animal_id' => $animal->id, 'released_at' => null]);
    }

    public function test_restore_does_not_reattach_a_qr_tag_that_was_taken_meanwhile(): void
    {
        $animal = Animal::factory()->cow()->withTag('Q011')->create();
        $other = Animal::factory()->cow()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->deleteJson("/api/v1/animals/{$animal->id}")->assertOk();
        $tag = QrTag::query()->where('code', 'Q011')->firstOrFail();
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $other->id, 'released_at' => null]);

        $this->postJson("/api/v1/animals/{$animal->id}/restore")
            ->assertOk()
            ->assertJsonPath('qr_code_reattached', null)
            ->assertJsonPath('message', "{$animal->display_name} sudah dipulihkan dari Sampah.");

        $this->assertDatabaseMissing('qr_tag_assignments', ['animal_id' => $animal->id, 'released_at' => null]);
    }

    public function test_restore_of_active_animal_is_404(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson("/api/v1/animals/{$animal->id}/restore")
            ->assertNotFound();
    }

    public function test_archive_records_reason_and_releases_qr(): void
    {
        $animal = Animal::factory()->cow()->withTag('Q002')->create();
        $user = User::factory()->owner()->create();

        $this->actingAs($user)
            ->postJson("/api/v1/animals/{$animal->id}/archive", ['reason' => 'mati', 'note' => 'Sakit kembung'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'archived')
            ->assertJsonPath('data.archive.reason.value', 'mati')
            ->assertJsonPath('data.archive.note', 'Sakit kembung')
            ->assertJsonPath('data.qr_tag', null);

        $this->assertDatabaseHas('animal_archives', [
            'animal_id' => $animal->id, 'reason' => 'mati', 'previous_status' => 'available', 'archived_by' => $user->id, 'restored_at' => null,
        ]);
        $this->assertNotNull(QrTagAssignment::query()->where('animal_id', $animal->id)->sole()->released_at);
    }

    public function test_archiving_a_booked_animal_cancels_its_booking(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;

        $this->actingAs(User::factory()->owner()->create())
            ->postJson("/api/v1/animals/{$animal->id}/archive", ['reason' => 'dipotong'])
            ->assertOk();

        $booking->refresh();
        $this->assertNotNull($booking->cancelled_at);
        $this->assertSame('Ternak diarsipkan: Dipotong', $booking->cancel_reason);
    }

    public function test_archive_validation_and_rules(): void
    {
        $user = User::factory()->owner()->create();
        $sold = Animal::factory()->cow()->sold()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($user)->postJson("/api/v1/animals/{$animal->id}/archive", [])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason' => 'Pilih alasan arsip.']);
        $this->actingAs($user)->postJson("/api/v1/animals/{$animal->id}/archive", ['reason' => 'lainnya'])
            ->assertUnprocessable()->assertJsonValidationErrors(['note' => 'Tulis keterangan singkat untuk alasan "Lainnya".']);
        $this->actingAs($user)->postJson("/api/v1/animals/{$sold->id}/archive", ['reason' => 'mati'])
            ->assertUnprocessable()->assertJsonValidationErrors(['animal' => 'Ternak yang sudah terjual tidak perlu diarsipkan.']);
        $this->actingAs($user)->postJson("/api/v1/animals/{$archived->id}/archive", ['reason' => 'mati'])
            ->assertUnprocessable()->assertJsonValidationErrors(['animal' => 'Ternak ini sudah diarsipkan.']);
    }

    public function test_unarchive_returns_animal_to_available(): void
    {
        $animal = Animal::factory()->cow()->archived()->create();
        $user = User::factory()->owner()->create();

        $this->actingAs($user)
            ->postJson("/api/v1/animals/{$animal->id}/unarchive")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'available')
            ->assertJsonPath('data.archive', null);

        $this->assertDatabaseHas('animal_archives', ['animal_id' => $animal->id, 'restored_by' => $user->id]);
        $this->assertNotNull($animal->archives()->sole()->restored_at);
    }

    public function test_unarchive_of_non_archived_animal_is_422(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->postJson("/api/v1/animals/{$animal->id}/unarchive")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => 'Ternak ini tidak sedang diarsipkan.']);
    }

    public function test_worker_cannot_archive(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->postJson("/api/v1/animals/{$animal->id}/archive", ['reason' => 'mati'])
            ->assertForbidden();

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
        $this->assertDatabaseCount('animal_archives', 0);
    }

    public function test_publish_toggle(): void
    {
        $animal = Animal::factory()->cow()->create(['is_published' => true]);
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/publish", ['is_published' => false])
            ->assertOk()
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('message', "{$animal->display_name} disembunyikan dari website.");

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/publish", ['is_published' => true])
            ->assertOk()
            ->assertJsonPath('message', "{$animal->display_name} sekarang tampil di website.");

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/publish", [])
            ->assertUnprocessable()->assertJsonValidationErrors('is_published');
    }

    public function test_qurban_override_can_be_forced_or_reset_to_auto(): void
    {
        $animal = Animal::factory()->goat()->create(['birth_date' => now()->subMonths(6)->toDateString()]);
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/qurban", ['qurban_override' => true])
            ->assertOk()->assertJsonPath('data.is_qurban_eligible', true)->assertJsonPath('data.qurban_override', true);

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/qurban", ['qurban_override' => null])
            ->assertOk()->assertJsonPath('data.is_qurban_eligible', false)->assertJsonPath('data.qurban_override', null);

        $this->actingAs(User::factory()->worker()->create())
            ->patchJson("/api/v1/animals/{$animal->id}/qurban", ['qurban_override' => true])
            ->assertForbidden();
    }
}
