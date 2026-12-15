<?php

namespace Tests\Feature\Animals;

use App\Jobs\ProcessAnimalPhoto;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnimalPhotoApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_upload_stores_private_original_and_queues_processing(): void
    {
        Queue::fake();
        $animal = Animal::factory()->cow()->create();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg', 1200, 900), UploadedFile::fake()->image('b.png', 800, 600)],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.is_cover', true)
            ->assertJsonPath('data.0.is_processing', true)
            ->assertJsonPath('data.1.is_cover', false)
            ->assertJsonPath('message', '2 foto berhasil diunggah.');

        $photo = AnimalPhoto::query()->findOrFail($response->json('data.0.id'));
        Storage::disk('local')->assertExists($photo->path);
        Storage::disk('public')->assertMissing($photo->path);
        Queue::assertPushed(ProcessAnimalPhoto::class, 2);
    }

    public function test_processing_job_creates_webp_and_og_variants(): void
    {
        $animal = Animal::factory()->cow()->create();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg', 2000, 1500)],
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $photo = AnimalPhoto::query()->findOrFail($response->json('data.0.id'));
        $this->assertSame(['thumb', 'card', 'large', 'og', 'og_webp'], array_keys($photo->variants));

        foreach ($photo->variants as $path) {
            Storage::disk('public')->assertExists($path);
        }

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($photo->variants['og']));
        $this->assertSame([1200, 630], [$width, $height]);
        [$width] = getimagesizefromstring(Storage::disk('public')->get($photo->variants['thumb']));
        $this->assertSame(400, $width);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals/{$animal->id}/photos")
            ->assertOk()
            ->assertJsonPath('data.0.is_processing', false)
            ->assertJsonPath('data.0.srcset', fn (string $srcset) => str_contains($srcset, '400w') && str_contains($srcset, '1600w'));
    }

    public function test_new_uploads_keep_the_existing_cover(): void
    {
        Queue::fake();
        $animal = Animal::factory()->cow()->create();
        $cover = AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id]);

        $this->actingAs(User::factory()->owner()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg')],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.0.is_cover', false)
            ->assertJsonPath('data.0.sort_order', 1);

        $this->assertTrue($cover->fresh()->is_cover);
        $this->assertSame(1, $animal->photos()->where('is_cover', true)->count());
    }

    public function test_failed_processing_job_marks_the_photo_and_the_api_reports_it(): void
    {
        $animal = Animal::factory()->cow()->create();
        $photo = AnimalPhoto::factory()->unprocessed()->create(['animal_id' => $animal->id]);

        (new ProcessAnimalPhoto($photo))->failed(new \RuntimeException('boom'));

        $this->assertNotNull($photo->fresh()->processing_failed_at);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals/{$animal->id}/photos")
            ->assertOk()
            ->assertJsonPath('data.0.is_processing', false)
            ->assertJsonPath('data.0.is_failed', true)
            ->assertJsonPath('data.0.failed_message', 'Gagal diproses, coba unggah ulang');
    }

    public function test_failed_handler_does_not_flag_a_photo_that_already_has_variants(): void
    {
        $photo = AnimalPhoto::factory()->create();

        (new ProcessAnimalPhoto($photo))->failed(new \RuntimeException('late'));

        $this->assertNull($photo->fresh()->processing_failed_at);
    }

    public function test_processing_job_cleans_up_when_the_photo_was_deleted_meanwhile(): void
    {
        Queue::fake();
        $animal = Animal::factory()->cow()->create();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg', 900, 600)],
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $photo = AnimalPhoto::query()->findOrFail($response->json('data.0.id'));
        $job = new ProcessAnimalPhoto($photo);
        AnimalPhoto::query()->whereKey($photo->id)->delete();

        app()->call([$job, 'handle']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_validation(): void
    {
        $animal = Animal::factory()->cow()->create();
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->post("/api/v1/animals/{$animal->id}/photos", [], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['photos' => 'Pilih minimal satu foto.']);

        $this->actingAs($user)->post("/api/v1/animals/{$animal->id}/photos", [
            'photos' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['photos.0' => 'File harus berupa foto (JPG, PNG, atau WEBP).']);

        $this->actingAs($user)->post("/api/v1/animals/{$animal->id}/photos", [
            'photos' => [UploadedFile::fake()->image('big.jpg')->size(9000)],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['photos.0' => 'Ukuran foto paling besar 8 MB.']);
    }

    public function test_an_animal_holds_at_most_twelve_photos(): void
    {
        Queue::fake();
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->count(11)->create(['animal_id' => $animal->id]);

        $this->actingAs(User::factory()->owner()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photos' => 'Satu ternak paling banyak 12 foto. Sisa tempat: 1 foto.']);
    }

    public function test_worker_cannot_upload(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->post("/api/v1/animals/{$animal->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])
            ->assertForbidden();

        $this->assertDatabaseCount('animal_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_set_cover_keeps_exactly_one_cover(): void
    {
        $animal = Animal::factory()->cow()->create();
        $first = AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id]);
        $second = AnimalPhoto::factory()->create(['animal_id' => $animal->id, 'sort_order' => 1]);

        $this->actingAs(User::factory()->owner()->create())
            ->patchJson("/api/v1/animals/{$animal->id}/photos/{$second->id}/cover")
            ->assertOk()
            ->assertJsonPath('message', 'Foto sampul sudah diganti.');

        $this->assertFalse($first->fresh()->is_cover);
        $this->assertTrue($second->fresh()->is_cover);
    }

    public function test_photo_of_another_animal_is_404(): void
    {
        $animal = Animal::factory()->cow()->create();
        $foreign = AnimalPhoto::factory()->create(['animal_id' => Animal::factory()->cow()->create()->id]);
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->patchJson("/api/v1/animals/{$animal->id}/photos/{$foreign->id}/cover")->assertNotFound();
        $this->actingAs($user)->deleteJson("/api/v1/animals/{$animal->id}/photos/{$foreign->id}")->assertNotFound();
    }

    public function test_reorder_photos(): void
    {
        $animal = Animal::factory()->cow()->create();
        $photos = AnimalPhoto::factory()->count(3)->sequence(fn ($sequence) => ['sort_order' => $sequence->index])->create(['animal_id' => $animal->id]);
        $order = [$photos[2]->id, $photos[0]->id, $photos[1]->id];

        $this->actingAs(User::factory()->owner()->create())
            ->patchJson("/api/v1/animals/{$animal->id}/photos/order", ['order' => $order])
            ->assertOk()
            ->assertJsonPath('data.*.id', $order);
    }

    public function test_reorder_must_list_exactly_the_animals_photos(): void
    {
        $animal = Animal::factory()->cow()->create();
        $photos = AnimalPhoto::factory()->count(2)->create(['animal_id' => $animal->id]);
        $foreign = AnimalPhoto::factory()->create(['animal_id' => Animal::factory()->cow()->create()->id]);

        $this->actingAs(User::factory()->owner()->create())
            ->patchJson("/api/v1/animals/{$animal->id}/photos/order", ['order' => [$photos[0]->id, $foreign->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order' => 'Urutan foto tidak cocok. Muat ulang halaman lalu coba lagi.']);
    }

    public function test_delete_photo_removes_files_and_promotes_next_cover(): void
    {
        $animal = Animal::factory()->cow()->create();
        $cover = AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id, 'path' => 'animal-photos/x.jpg']);
        $next = AnimalPhoto::factory()->create(['animal_id' => $animal->id, 'sort_order' => 1]);
        Storage::disk('local')->put('animal-photos/x.jpg', 'x');

        foreach ($cover->variants as $path) {
            Storage::disk('public')->put($path, 'x');
        }

        $this->actingAs(User::factory()->owner()->create())
            ->deleteJson("/api/v1/animals/{$animal->id}/photos/{$cover->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Foto sudah dihapus.');

        $this->assertModelMissing($cover);
        Storage::disk('local')->assertMissing('animal-photos/x.jpg');
        Storage::disk('public')->assertMissing($cover->variants['card']);
        $this->assertTrue($next->fresh()->is_cover);
    }
}
