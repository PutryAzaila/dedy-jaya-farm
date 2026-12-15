<?php

namespace Tests\Feature\Qr;

use App\Models\Animal;
use App\Models\QrScan;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrTagApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    public function test_guest_cannot_use_the_qr_api(): void
    {
        $this->getJson('/api/v1/qr-tags')->assertUnauthorized();
        $this->postJson('/api/v1/qr-tags')->assertUnauthorized();
        $this->getJson('/api/v1/qr-tags/stats')->assertUnauthorized();
    }

    public function test_worker_without_qr_permission_is_forbidden(): void
    {
        $tag = QrTag::factory()->create();
        $this->actingAs(User::factory()->worker()->create());

        $this->getJson('/api/v1/qr-tags')->assertForbidden();
        $this->getJson('/api/v1/qr-tags/stats')->assertForbidden();
        $this->postJson('/api/v1/qr-tags')->assertForbidden();
        $this->postJson('/api/v1/qr-tags/bulk', ['count' => 3])->assertForbidden();
        $this->deleteJson("/api/v1/qr-tags/{$tag->id}")->assertForbidden();
        $this->assertDatabaseCount('qr_tags', 1);
    }

    public function test_owner_lists_tags_with_holder_animal_and_scan_counts(): void
    {
        app(SettingsService::class)->set(['public_url' => 'https://dedyjaya.test']);
        $animal = Animal::factory()->cow()->available()->create(['name' => 'Jumbo', 'tag_number' => 'DJF-1001']);
        $tag = QrTag::factory()->assigned($animal)->create(['code' => 'Q001']);
        QrScan::factory()->count(3)->create(['qr_tag_id' => $tag->id, 'animal_id' => $animal->id, 'scanned_at' => now()->subDays(2)]);
        QrScan::factory()->create(['qr_tag_id' => $tag->id, 'scanned_at' => now()->subDays(60)]);
        QrTag::factory()->create(['code' => 'Q002']);

        $response = $this->actingAs($this->owner())->getJson('/api/v1/qr-tags');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'code', 'label_note', 'url', 'display_url', 'is_assigned', 'animal', 'assigned_at', 'scans_count', 'scans_last_30_days', 'last_scanned_at', 'svg_url', 'png_url', 'download_svg_url', 'download_png_url', 'created_at']], 'links', 'meta']);

        $first = collect($response->json('data'))->firstWhere('code', 'Q001');
        $this->assertSame('https://dedyjaya.test/q/Q001', $first['url']);
        $this->assertSame('dedyjaya.test/q/Q001', $first['display_url']);
        $this->assertTrue($first['is_assigned']);
        $this->assertSame('Jumbo', $first['animal']['name']);
        $this->assertSame('DJF-1001', $first['animal']['tag_number']);
        $this->assertSame(['value' => 'cow', 'label' => 'Sapi'], $first['animal']['species']);
        $this->assertSame('available', $first['animal']['status']['value']);
        $this->assertSame(4, $first['scans_count']);
        $this->assertSame(3, $first['scans_last_30_days']);

        $second = collect($response->json('data'))->firstWhere('code', 'Q002');
        $this->assertFalse($second['is_assigned']);
        $this->assertNull($second['animal']);
        $this->assertSame(0, $second['scans_count']);
    }

    public function test_index_filters_assigned_and_free_tags(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q001']);
        QrTag::factory()->create(['code' => 'Q002']);
        QrTag::factory()->create(['code' => 'Q003']);
        $this->actingAs($this->owner());

        $this->getJson('/api/v1/qr-tags?status=terpasang')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'Q001');

        $this->getJson('/api/v1/qr-tags?status=kosong')
            ->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/qr-tags?status=semua')
            ->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_released_tags_count_as_free(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q005']);
        QrTagAssignment::factory()->released()->create(['qr_tag_id' => $tag->id]);

        $this->actingAs($this->owner())
            ->getJson('/api/v1/qr-tags?status=kosong')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'Q005')
            ->assertJsonPath('data.0.animal', null);
    }

    public function test_index_searches_by_code_animal_name_and_tag_number(): void
    {
        $bima = Animal::factory()->available()->create(['name' => 'Bima', 'tag_number' => 'DJF-2001']);
        QrTag::factory()->assigned($bima)->create(['code' => 'Q010']);
        QrTag::factory()->create(['code' => 'Q020']);
        $this->actingAs($this->owner());

        $this->getJson('/api/v1/qr-tags?q=q020')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'Q020');
        $this->getJson('/api/v1/qr-tags?q=bima')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'Q010');
        $this->getJson('/api/v1/qr-tags?q=2001')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'Q010');
        $this->getJson('/api/v1/qr-tags?q=tidak-ada')->assertJsonCount(0, 'data');
    }

    public function test_index_rejects_an_unknown_status_filter(): void
    {
        $this->actingAs($this->owner())
            ->getJson('/api/v1/qr-tags?status=hilang')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_stats_summarise_tags_and_scans(): void
    {
        $tag = QrTag::factory()->assigned()->create(['code' => 'Q001']);
        QrTag::factory()->create(['code' => 'Q002']);
        QrTag::factory()->create(['code' => 'Q003']);
        QrScan::factory()->count(2)->create(['qr_tag_id' => $tag->id, 'scanned_at' => now()->subDay()]);
        QrScan::factory()->create(['qr_tag_id' => $tag->id, 'scanned_at' => now()->subDays(45)]);

        $this->actingAs($this->owner())
            ->getJson('/api/v1/qr-tags/stats')
            ->assertOk()
            ->assertExactJson(['data' => [
                'total' => 3,
                'assigned' => 1,
                'unassigned' => 2,
                'scans_total' => 3,
                'scans_last_30_days' => 2,
                'animals_without_tag' => 0,
                'next_code' => 'Q004',
            ]]);
    }

    public function test_stats_count_available_animals_that_still_need_a_tag(): void
    {
        Animal::factory()->count(2)->available()->create();
        Animal::factory()->available()->withTag('Q001')->create();
        Animal::factory()->sold()->create();

        $this->actingAs($this->owner())
            ->getJson('/api/v1/qr-tags/stats')
            ->assertJsonPath('data.animals_without_tag', 2);
    }

    public function test_creating_a_tag_without_code_uses_the_next_sequential_code(): void
    {
        QrTag::factory()->create(['code' => 'Q001']);
        QrTag::factory()->create(['code' => 'Q007']);

        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags', ['label_note' => 'Kandang belakang'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'Q008')
            ->assertJsonPath('data.label_note', 'Kandang belakang')
            ->assertJsonPath('data.is_assigned', false)
            ->assertJsonPath('message', 'QR Q008 sudah dibuat.');

        $this->assertDatabaseHas('qr_tags', ['code' => 'Q008', 'label_note' => 'Kandang belakang']);
    }

    public function test_first_tag_ever_is_q001(): void
    {
        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags')
            ->assertCreated()
            ->assertJsonPath('data.code', 'Q001');
    }

    public function test_custom_code_is_normalised_to_uppercase(): void
    {
        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags', ['code' => ' q050 '])
            ->assertCreated()
            ->assertJsonPath('data.code', 'Q050');
    }

    public function test_custom_code_must_be_unique_regardless_of_case(): void
    {
        QrTag::factory()->create(['code' => 'Q050']);

        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags', ['code' => 'q050'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'Kode QR Q050 sudah dipakai.']);
    }

    public function test_custom_code_only_allows_letters_numbers_and_dashes(): void
    {
        $this->actingAs($this->owner());

        $this->postJson('/api/v1/qr-tags', ['code' => 'Q/01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'Kode QR hanya boleh berisi huruf, angka, dan tanda minus (-).']);

        $this->postJson('/api/v1/qr-tags', ['code' => str_repeat('A', 21)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_label_note_is_limited(): void
    {
        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags', ['label_note' => str_repeat('a', 151)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label_note']);
    }

    public function test_bulk_creates_consecutive_blank_tags(): void
    {
        QrTag::factory()->create(['code' => 'Q004']);

        $response = $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags/bulk', ['count' => 3]);

        $response->assertCreated()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('message', '3 QR kosong sudah dibuat: Q005 sampai Q007.');
        $this->assertSame(['Q005', 'Q006', 'Q007'], array_column($response->json('data'), 'code'));
        $this->assertDatabaseCount('qr_tags', 4);
    }

    public function test_bulk_count_must_be_between_1_and_50(): void
    {
        $this->actingAs($this->owner());

        $this->postJson('/api/v1/qr-tags/bulk', ['count' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['count' => 'Jumlah QR minimal 1.']);
        $this->postJson('/api/v1/qr-tags/bulk', ['count' => 51])
            ->assertUnprocessable()->assertJsonValidationErrors(['count' => 'Jumlah QR paling banyak 50 sekali buat.']);
        $this->postJson('/api/v1/qr-tags/bulk', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['count' => 'Isi jumlah QR yang mau dibuat.']);
        $this->assertDatabaseCount('qr_tags', 0);
    }

    public function test_show_includes_assignment_history_newest_first(): void
    {
        $old = Animal::factory()->sold()->create(['name' => 'Lama']);
        $current = Animal::factory()->available()->create(['name' => 'Baru']);
        $tag = QrTag::factory()->create(['code' => 'Q001']);
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $old->id, 'assigned_at' => now()->subMonths(3), 'released_at' => now()->subMonth()]);
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $current->id, 'assigned_at' => now()->subWeek()]);

        $this->actingAs($this->owner())
            ->getJson("/api/v1/qr-tags/{$tag->id}")
            ->assertOk()
            ->assertJsonPath('data.animal.name', 'Baru')
            ->assertJsonCount(2, 'data.history')
            ->assertJsonPath('data.history.0.animal.name', 'Baru')
            ->assertJsonPath('data.history.0.released_at', null)
            ->assertJsonPath('data.history.1.animal.name', 'Lama');
    }

    public function test_unknown_tag_is_404(): void
    {
        $this->actingAs($this->owner())->getJson('/api/v1/qr-tags/999')->assertNotFound();
    }

    public function test_owner_updates_the_label_note(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q001']);

        $this->actingAs($this->owner())
            ->patchJson("/api/v1/qr-tags/{$tag->id}", ['label_note' => 'Dilaminasi'])
            ->assertOk()
            ->assertJsonPath('data.label_note', 'Dilaminasi');

        $this->assertSame('Dilaminasi', $tag->fresh()->label_note);
    }

    public function test_unused_tag_can_be_deleted(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q001']);

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/qr-tags/{$tag->id}")
            ->assertOk()
            ->assertJsonPath('message', 'QR Q001 sudah dihapus.');

        $this->assertModelMissing($tag);
    }

    public function test_tag_that_was_ever_used_cannot_be_deleted(): void
    {
        $assigned = QrTag::factory()->assigned()->create(['code' => 'Q001']);
        $used = QrTag::factory()->create(['code' => 'Q002']);
        QrTagAssignment::factory()->released()->create(['qr_tag_id' => $used->id]);
        $this->actingAs($this->owner());

        $this->deleteJson("/api/v1/qr-tags/{$assigned->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qr_tag' => 'QR Q001 sudah pernah dipasang, jadi tidak bisa dihapus. Lepas saja dari ternak, biarkan sebagai QR kosong, lalu pakai lagi.']);
        $this->deleteJson("/api/v1/qr-tags/{$used->id}")->assertUnprocessable();

        $this->assertModelExists($assigned);
        $this->assertModelExists($used);
    }

    public function test_tag_with_scan_history_cannot_be_deleted(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q005']);
        QrScan::query()->create(['qr_tag_id' => $tag->id, 'animal_id' => null, 'scanned_at' => now()]);

        $this->actingAs($this->owner())
            ->deleteJson("/api/v1/qr-tags/{$tag->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qr_tag' => 'QR Q005 sudah pernah dipindai, jadi tidak bisa dihapus. Biarkan saja sebagai QR kosong dan pakai lagi.']);

        $this->assertModelExists($tag);
    }

    public function test_worker_cannot_open_edit_or_release_a_single_tag(): void
    {
        $tag = QrTag::factory()->assigned()->create(['label_note' => 'Lama']);
        $this->actingAs(User::factory()->worker()->create());

        $this->getJson("/api/v1/qr-tags/{$tag->id}")->assertForbidden();
        $this->patchJson("/api/v1/qr-tags/{$tag->id}", ['label_note' => 'Baru'])->assertForbidden();
        $this->postJson("/api/v1/qr-tags/{$tag->id}/release")->assertForbidden();
        $this->getJson('/api/v1/qr-tags/animal-options')->assertForbidden();

        $this->assertSame('Lama', $tag->fresh()->label_note);
        $this->assertTrue($tag->fresh()->isAssigned());
    }

    public function test_guest_cannot_open_single_tags_or_images(): void
    {
        $tag = QrTag::factory()->create();

        $this->getJson("/api/v1/qr-tags/{$tag->id}")->assertUnauthorized();
        $this->getJson("/api/v1/qr-tags/{$tag->id}/svg")->assertUnauthorized();
        $this->getJson("/api/v1/qr-tags/{$tag->id}/png")->assertUnauthorized();
        $this->getJson('/api/v1/qr-tags/animal-options')->assertUnauthorized();
    }

    public function test_updating_the_note_requires_the_field_and_turns_blank_into_empty(): void
    {
        $tag = QrTag::factory()->create(['code' => 'Q001', 'label_note' => 'Kandang 2']);
        $this->actingAs($this->owner());

        $this->patchJson("/api/v1/qr-tags/{$tag->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label_note' => 'Isi catatan untuk QR ini (boleh dikosongkan).']);

        $this->patchJson("/api/v1/qr-tags/{$tag->id}", ['label_note' => str_repeat('a', 151)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label_note' => 'Catatan paling banyak 150 huruf.']);

        $this->patchJson("/api/v1/qr-tags/{$tag->id}", ['label_note' => '   '])
            ->assertOk()
            ->assertJsonPath('data.label_note', null);

        $this->assertNull($tag->fresh()->label_note);
    }

    public function test_extra_fields_cannot_be_smuggled_into_a_new_tag(): void
    {
        $animal = Animal::factory()->available()->create();

        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags', ['code' => 'Q100', 'animal_id' => $animal->id])
            ->assertUnprocessable();

        $this->assertDatabaseCount('qr_tags', 0);
        $this->assertDatabaseCount('qr_tag_assignments', 0);
    }

    public function test_bulk_accepts_exactly_the_upper_limit(): void
    {
        $this->actingAs($this->owner())
            ->postJson('/api/v1/qr-tags/bulk', ['count' => 50])
            ->assertCreated()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('data.49.code', 'Q050');
    }

    public function test_an_extremely_long_custom_number_does_not_break_automatic_codes(): void
    {
        $this->actingAs($this->owner());

        $this->postJson('/api/v1/qr-tags', ['code' => 'Q9999999999999999999'])->assertCreated();
        $this->postJson('/api/v1/qr-tags')->assertCreated()->assertJsonPath('data.code', 'Q001');
    }
}
