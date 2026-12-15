<?php

namespace Tests\Feature\Records;

use App\Models\Animal;
use App\Models\WeightRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class WeightRecordApiTest extends RecordsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 09:00:00');
    }

    public function test_guests_cannot_read_or_write_weights(): void
    {
        $animal = Animal::factory()->cow()->create();
        $weight = WeightRecord::factory()->for($animal)->create();

        $this->getJson("/api/v1/animals/{$animal->id}/weights")->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])->assertUnauthorized();
        $this->patchJson("/api/v1/weights/{$weight->id}", ['weight_kg' => 300])->assertUnauthorized();
        $this->deleteJson("/api/v1/weights/{$weight->id}")->assertUnauthorized();
    }

    public function test_staff_without_animal_access_cannot_list_weights(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->userWith())
            ->getJson("/api/v1/animals/{$animal->id}/weights")
            ->assertForbidden();
    }

    public function test_list_shows_history_newest_first_with_progress_summary(): void
    {
        $animal = Animal::factory()->cow()->create();
        $first = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-11-01', 'weight_kg' => 300]);
        $second = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-01', 'weight_kg' => 315, 'note' => 'Nafsu makan bagus']);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-05', 'weight_kg' => 999])->delete();
        WeightRecord::factory()->create(['weighed_at' => '2026-12-10', 'weight_kg' => 50]);

        $response = $this->actingAs($this->viewer())
            ->getJson("/api/v1/animals/{$animal->id}/weights")
            ->assertOk();

        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.0.weighed_at', '2026-12-01')
            ->assertJsonPath('data.0.weight_kg', 315)
            ->assertJsonPath('data.0.note', 'Nafsu makan bagus')
            ->assertJsonPath('data.0.change_kg', 15)
            ->assertJsonPath('data.0.days_since_previous', 30)
            ->assertJsonPath('data.0.adg_kg', 0.5)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonPath('data.1.change_kg', null)
            ->assertJsonPath('summary.count', 2)
            ->assertJsonPath('summary.latest.weight_kg', 315)
            ->assertJsonPath('summary.total_gain_kg', 15)
            ->assertJsonPath('summary.adg_kg', 0.5)
            ->assertJsonPath('summary.days_since_last_weighing', 13)
            ->assertJsonPath('summary.max_weight_kg', 2000)
            ->assertJsonPath('can', ['create' => false, 'update' => false, 'delete' => false]);
    }

    public function test_worker_records_a_weighing(): void
    {
        $worker = $this->worker();
        $animal = Animal::factory()->goat()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-01', 'weight_kg' => 30]);

        $response = $this->actingAs($worker)->postJson("/api/v1/animals/{$animal->id}/weights", [
            'weighed_at' => '2026-12-14',
            'weight_kg' => '32.5',
            'note' => 'Timbang pagi',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Bobot 32,5 kg untuk '.$animal->display_name.' tersimpan.')
            ->assertJsonPath('data.weight_kg', 32.5)
            ->assertJsonPath('data.weighed_at', '2026-12-14')
            ->assertJsonPath('data.change_kg', 2.5)
            ->assertJsonPath('data.youtube_embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
            ->assertJsonPath('data.created_by.name', $worker->name)
            ->assertJsonPath('data.photo', null);

        $saved = $animal->weightRecords()->latest('id')->first();
        $this->assertSame('2026-12-14', $saved->weighed_at->toDateString());
        $this->assertSame('32.50', $saved->weight_kg);
        $this->assertSame($worker->id, $saved->created_by);
        $this->assertSame(32.5, $animal->fresh()->current_weight_kg);
    }

    public function test_staff_without_weight_permission_cannot_record(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->viewer())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])
            ->assertForbidden();

        $this->assertDatabaseCount('weight_records', 0);
    }

    public function test_required_fields_have_plain_indonesian_messages(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'weighed_at' => 'Isi tanggal timbang.',
                'weight_kg' => 'Isi bobot ternak dalam kg.',
            ]);
    }

    /**
     * @return array<string, array{string, mixed, string, string}>
     */
    public static function invalidWeighings(): array
    {
        return [
            'goat heavier than species max' => ['goat', ['weight_kg' => 501], 'weight_kg', 'Bobot kambing paling berat 500 kg. Periksa lagi angkanya.'],
            'cow heavier than species max' => ['cow', ['weight_kg' => 2000.5], 'weight_kg', 'Bobot sapi paling berat 2000 kg. Periksa lagi angkanya.'],
            'zero weight' => ['cow', ['weight_kg' => 0], 'weight_kg', 'Bobot paling sedikit 1 kg.'],
            'not a number' => ['cow', ['weight_kg' => 'tiga ratus'], 'weight_kg', 'Bobot harus berupa angka, contoh 315 atau 32,5.'],
            'future date' => ['cow', ['weighed_at' => '2026-12-15'], 'weighed_at', 'Tanggal timbang tidak boleh setelah hari ini.'],
            'bad date' => ['cow', ['weighed_at' => 'kemarin'], 'weighed_at', 'Tanggal timbang tidak valid.'],
            'note too long' => ['cow', ['note' => str_repeat('a', 2001)], 'note', 'Catatan paling banyak 2000 huruf.'],
            'not youtube' => ['cow', ['youtube_url' => 'https://vimeo.com/12345'], 'youtube_url', 'Masukkan tautan video YouTube yang valid.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidWeighings')]
    public function test_invalid_weighings_are_rejected(string $species, array $override, string $field, string $message): void
    {
        $animal = Animal::factory()->{$species}()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", array_merge(['weighed_at' => '2026-12-14', 'weight_kg' => 300], $override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    public function test_cow_may_weigh_exactly_the_species_maximum(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 2000])
            ->assertCreated();
    }

    public function test_unknown_fields_are_rejected(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300, 'animal_id' => 99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('animal_id');
    }

    public function test_only_one_weighing_per_animal_per_day(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-14', 'weight_kg' => 300]);

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 301])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weighed_at' => 'Ternak ini sudah ditimbang pada 14 Desember 2026. Ubah catatan yang ada bila angkanya salah.']);

        $this->assertDatabaseCount('weight_records', 1);
    }

    public function test_a_deleted_weighing_does_not_block_the_same_day(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-14'])->delete();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 301])
            ->assertCreated();
    }

    public function test_weighing_before_birth_is_rejected(): void
    {
        $animal = Animal::factory()->goat()->create(['birth_date' => '2026-06-01']);

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-05-01', 'weight_kg' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weighed_at' => 'Tanggal timbang tidak boleh sebelum tanggal lahir ternak (1 Juni 2026).']);
    }

    public function test_sold_and_archived_animals_cannot_get_new_weighings(): void
    {
        $sold = Animal::factory()->cow()->sold()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $worker = $this->worker();

        foreach ([$sold, $archived] as $animal) {
            $this->actingAs($worker)
                ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('animal');
        }

        $this->assertDatabaseCount('weight_records', 0);
    }

    public function test_booked_animals_can_still_be_weighed(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])
            ->assertCreated();
    }

    public function test_animals_in_the_trash_are_not_found(): void
    {
        $animal = Animal::factory()->cow()->create();
        $weight = WeightRecord::factory()->for($animal)->create();
        $animal->delete();
        $worker = $this->worker();

        $this->actingAs($worker)->getJson("/api/v1/animals/{$animal->id}/weights")->assertNotFound();
        $this->actingAs($worker)->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])->assertNotFound();
        $this->actingAs($worker)->patchJson("/api/v1/weights/{$weight->id}", ['weighed_at' => '2026-12-14', 'weight_kg' => 300])->assertNotFound();
        $this->actingAs($worker)->deleteJson("/api/v1/weights/{$weight->id}")->assertNotFound();
    }

    public function test_unknown_animal_or_weight_is_not_found(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker)->getJson('/api/v1/animals/999/weights')->assertNotFound();
        $this->actingAs($worker)->patchJson('/api/v1/weights/999', ['weighed_at' => '2026-12-14', 'weight_kg' => 300])->assertNotFound();
    }

    public function test_photo_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $animal = Animal::factory()->cow()->create();

        $response = $this->actingAs($this->worker())->post("/api/v1/animals/{$animal->id}/weights", [
            'weighed_at' => '2026-12-14',
            'weight_kg' => '310',
            'photo' => UploadedFile::fake()->image('timbangan.jpg', 2400, 1800),
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $path = WeightRecord::query()->sole()->photo_path;
        $this->assertNotNull($path);
        $this->assertStringStartsWith("weights/{$animal->id}/", $path);
        $this->assertStringEndsWith('.webp', $path, 'The photo is re-encoded (EXIF stripped) as WebP.');
        Storage::disk('public')->assertExists($path);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('public')->get($path))[0], 'Large photos are scaled down to 1600px.');
        $this->assertSame([], Storage::disk('local')->allFiles(), 'The private original is not kept.');
        $this->assertStringEndsWith($path, $response->json('data.photo.url'));
    }

    public function test_unreadable_photo_is_rejected_without_saving_the_weighing(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $animal = Animal::factory()->cow()->create();
        $broken = UploadedFile::fake()->createWithContent('rusak.jpg', "\xFF\xD8\xFF\xE0".str_repeat('x', 2048));

        $this->actingAs($this->worker())->post("/api/v1/animals/{$animal->id}/weights", [
            'weighed_at' => '2026-12-14',
            'weight_kg' => '310',
            'photo' => $broken,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo' => 'Foto tidak bisa dibaca. Coba ambil ulang atau pilih foto JPG/PNG.']);

        $this->assertDatabaseCount('weight_records', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photo_must_be_an_image_of_reasonable_size(): void
    {
        Storage::fake('public');
        $animal = Animal::factory()->cow()->create();
        $worker = $this->worker();

        $this->actingAs($worker)->post("/api/v1/animals/{$animal->id}/weights", [
            'weighed_at' => '2026-12-14', 'weight_kg' => '310',
            'photo' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo' => 'Foto harus berupa gambar JPG, PNG atau WebP.']);

        $this->actingAs($worker)->post("/api/v1/animals/{$animal->id}/weights", [
            'weighed_at' => '2026-12-14', 'weight_kg' => '310',
            'photo' => UploadedFile::fake()->image('besar.jpg')->size(13 * 1024),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo' => 'Ukuran foto paling besar 12 MB.']);
    }

    public function test_worker_corrects_a_weighing(): void
    {
        $animal = Animal::factory()->cow()->create();
        $weight = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-10', 'weight_kg' => 31]);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/weights/{$weight->id}", ['weighed_at' => '2026-12-10', 'weight_kg' => 310, 'note' => 'Salah ketik'])
            ->assertOk()
            ->assertJsonPath('message', 'Catatan timbang diperbarui.')
            ->assertJsonPath('data.weight_kg', 310)
            ->assertJsonPath('data.note', 'Salah ketik');
    }

    public function test_correction_cannot_move_onto_a_day_that_already_has_a_weighing(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-10']);
        $weight = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-12']);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/weights/{$weight->id}", ['weighed_at' => '2026-12-10', 'weight_kg' => 310])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weighed_at');
    }

    public function test_correction_validates_against_the_animal_species(): void
    {
        $weight = WeightRecord::factory()->for(Animal::factory()->goat())->create(['weighed_at' => '2026-12-10']);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/weights/{$weight->id}", ['weighed_at' => '2026-12-10', 'weight_kg' => 600])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weight_kg' => 'Bobot kambing paling berat 500 kg. Periksa lagi angkanya.']);
    }

    public function test_correction_can_replace_or_remove_the_photo(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('weights/1/lama.jpg', 'x');
        $weight = WeightRecord::factory()->create(['weighed_at' => '2026-12-10', 'photo_path' => 'weights/1/lama.jpg']);
        $worker = $this->worker();

        $this->actingAs($worker)->post("/api/v1/weights/{$weight->id}", [
            '_method' => 'PATCH',
            'weighed_at' => '2026-12-10',
            'weight_kg' => '300',
            'photo' => UploadedFile::fake()->image('baru.jpg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $newPath = $weight->fresh()->photo_path;
        $this->assertNotSame('weights/1/lama.jpg', $newPath);
        Storage::disk('public')->assertMissing('weights/1/lama.jpg');
        Storage::disk('public')->assertExists($newPath);

        $this->actingAs($worker)->patchJson("/api/v1/weights/{$weight->id}", [
            'weighed_at' => '2026-12-10',
            'weight_kg' => 300,
            'remove_photo' => true,
        ])->assertOk()->assertJsonPath('data.photo', null);

        $this->assertNull($weight->fresh()->photo_path);
        Storage::disk('public')->assertMissing($newPath);
    }

    public function test_staff_without_weight_permission_cannot_correct_or_delete(): void
    {
        $weight = WeightRecord::factory()->create(['weighed_at' => '2026-12-10']);
        $viewer = $this->viewer();

        $this->actingAs($viewer)->patchJson("/api/v1/weights/{$weight->id}", ['weighed_at' => '2026-12-10', 'weight_kg' => 300])->assertForbidden();
        $this->actingAs($viewer)->deleteJson("/api/v1/weights/{$weight->id}")->assertForbidden();
        $this->assertNotSoftDeleted($weight);

        $trashed = WeightRecord::factory()->create(['weighed_at' => '2026-12-11']);
        $trashed->delete();
        $this->actingAs($viewer)->postJson("/api/v1/weights/{$trashed->id}/restore")->assertForbidden();
        $this->assertSoftDeleted($trashed);
    }

    public function test_delete_can_be_undone(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-01', 'weight_kg' => 300]);
        $latest = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-10', 'weight_kg' => 320]);
        $worker = $this->recordKeeper();

        $this->actingAs($worker)->deleteJson("/api/v1/weights/{$latest->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Catatan timbang 10 Desember 2026 dihapus.')
            ->assertJsonPath('data.id', $latest->id);

        $this->assertSoftDeleted($latest);
        $this->assertSame(300.0, $animal->fresh()->current_weight_kg);

        $this->actingAs($worker)->postJson("/api/v1/weights/{$latest->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Catatan timbang dikembalikan.')
            ->assertJsonPath('data.id', $latest->id);

        $this->assertNotSoftDeleted($latest);
        $this->assertSame(320.0, $animal->fresh()->current_weight_kg);
    }

    public function test_restore_is_refused_when_the_day_was_weighed_again(): void
    {
        $animal = Animal::factory()->cow()->create();
        $deleted = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-10']);
        $deleted->delete();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-10']);

        $this->actingAs($this->recordKeeper())->postJson("/api/v1/weights/{$deleted->id}/restore")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weighed_at');

        $this->assertSoftDeleted($deleted);
    }

    public function test_owner_can_record_correct_and_delete_weighings(): void
    {
        $animal = Animal::factory()->goat()->create();
        $owner = $this->owner();

        $id = $this->actingAs($owner)->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => '32,5'])
            ->assertCreated()
            ->assertJsonPath('data.weight_kg', 32.5)
            ->json('data.id');

        $this->actingAs($owner)->patchJson("/api/v1/weights/{$id}", ['weighed_at' => '2026-12-13', 'weight_kg' => '33'])->assertOk();
        $this->actingAs($owner)->deleteJson("/api/v1/weights/{$id}")->assertOk();
    }

    public function test_restoring_a_weighing_that_was_not_deleted_is_not_found(): void
    {
        $weight = WeightRecord::factory()->create(['weighed_at' => '2026-12-10']);

        $this->actingAs($this->worker())->postJson("/api/v1/weights/{$weight->id}/restore")->assertNotFound();
        $this->actingAs($this->worker())->postJson('/api/v1/weights/abc/restore')->assertNotFound();
    }

    public function test_staff_without_weight_permission_cannot_restore(): void
    {
        $weight = WeightRecord::factory()->create(['weighed_at' => '2026-12-10']);
        $weight->delete();

        $this->actingAs($this->viewer())->postJson("/api/v1/weights/{$weight->id}/restore")->assertForbidden();
        $this->assertSoftDeleted($weight);
    }
}
