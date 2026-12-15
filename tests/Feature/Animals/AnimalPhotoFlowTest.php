<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Breed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The animal form end to end with real photos (sync queue, real image processing on fake disks):
 * create → upload → reorder → cover → edit → detail. Regression for D3 (processing_failed_at missing).
 */
class AnimalPhotoFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        config(['queue.default' => 'sync']);
        $this->owner = User::factory()->owner()->create();
    }

    public function test_create_upload_reorder_cover_and_edit_an_animal_with_photos(): void
    {
        $animalId = $this->actingAs($this->owner)
            ->postJson('/api/v1/animals', [
                'species' => 'goat',
                'tag_number' => 'DJF-2001',
                'name' => 'Mamat',
                'breed_id' => Breed::factory()->goat()->create()->id,
                'gender' => 'jantan',
                'arrived_at' => now()->subMonth()->toDateString(),
                'is_published' => true,
            ])
            ->assertCreated()
            ->json('data.id');

        $uploaded = $this->actingAs($this->owner)
            ->post("/api/v1/animals/{$animalId}/photos", [
                'photos' => [UploadedFile::fake()->image('a.jpg', 1200, 900), UploadedFile::fake()->image('b.png', 900, 700)],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.is_failed', false)
            ->json('data');

        $this->assertSame(2, AnimalPhoto::query()->where('animal_id', $animalId)->whereNotNull('variants')->count());

        $order = [$uploaded[1]['id'], $uploaded[0]['id']];
        $this->actingAs($this->owner)
            ->patchJson("/api/v1/animals/{$animalId}/photos/order", ['order' => $order])
            ->assertOk()
            ->assertJsonPath('data.*.id', $order);

        $this->actingAs($this->owner)
            ->patchJson("/api/v1/animals/{$animalId}/photos/{$uploaded[1]['id']}/cover")
            ->assertOk();

        $this->actingAs($this->owner)->get("/dashboard/ternak/{$animalId}/ubah")->assertOk();

        $animal = Animal::query()->findOrFail($animalId);
        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$animalId}", [
                'tag_number' => 'DJF-2001',
                'name' => 'Mamat Jaya',
                'breed_id' => $animal->breed_id,
                'gender' => 'jantan',
                'arrived_at' => $animal->arrived_at->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Mamat Jaya');

        $this->actingAs($this->owner)
            ->getJson("/api/v1/animals/{$animalId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.photos')
            ->assertJsonPath('data.photos.0.id', $uploaded[1]['id'])
            ->assertJsonPath('data.photos.0.is_cover', true)
            ->assertJsonPath('data.photos.0.is_processing', false)
            ->assertJsonPath('data.photos.1.is_failed', false);

        $this->actingAs($this->owner)->get("/dashboard/ternak/{$animalId}")->assertOk();
        $this->get("/kambing/{$animal->slug}")->assertOk()->assertSee('srcset', false);
    }

    public function test_guest_gets_401_on_every_photo_endpoint(): void
    {
        $animal = Animal::factory()->cow()->create();
        $photo = AnimalPhoto::factory()->create(['animal_id' => $animal->id]);

        $this->getJson("/api/v1/animals/{$animal->id}/photos")->assertUnauthorized();
        $this->post("/api/v1/animals/{$animal->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->patchJson("/api/v1/animals/{$animal->id}/photos/order", ['order' => [$photo->id]])->assertUnauthorized();
        $this->patchJson("/api/v1/animals/{$animal->id}/photos/{$photo->id}/cover")->assertUnauthorized();
        $this->deleteJson("/api/v1/animals/{$animal->id}/photos/{$photo->id}")->assertUnauthorized();

        $this->assertModelExists($photo);
        $this->assertDatabaseCount('animal_photos', 1);
    }

    public function test_photos_of_a_trashed_animal_are_not_found(): void
    {
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->create(['animal_id' => $animal->id]);
        $animal->delete();

        $this->actingAs($this->owner)->getJson("/api/v1/animals/{$animal->id}/photos")->assertNotFound();
        $this->actingAs($this->owner)
            ->post("/api/v1/animals/{$animal->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])
            ->assertNotFound();
    }

    public function test_spoofed_images_are_rejected_and_nothing_is_stored(): void
    {
        $animal = Animal::factory()->cow()->create();
        $spoofs = [
            $this->realUpload('shell.jpg', "<?php echo 'x';"),
            $this->realUpload('logo.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            $this->realUpload('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ];

        foreach ($spoofs as $file) {
            $this->actingAs($this->owner)
                ->post("/api/v1/animals/{$animal->id}/photos", ['photos' => [$file]], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['photos.0']);
        }

        $this->assertDatabaseCount('animal_photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * A real temporary upload: unlike UploadedFile::fake(), its MIME type is sniffed from the content.
     */
    private function realUpload(string $clientName, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);

        return new UploadedFile($path, $clientName, null, null, true);
    }

    public function test_denied_photo_changes_leave_photos_untouched(): void
    {
        $animal = Animal::factory()->cow()->create();
        $cover = AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id]);
        $other = AnimalPhoto::factory()->create(['animal_id' => $animal->id, 'sort_order' => 1]);
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->post("/api/v1/animals/{$animal->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])->assertForbidden();
        $this->actingAs($worker)->patchJson("/api/v1/animals/{$animal->id}/photos/order", ['order' => [$other->id, $cover->id]])->assertForbidden();
        $this->actingAs($worker)->patchJson("/api/v1/animals/{$animal->id}/photos/{$other->id}/cover")->assertForbidden();
        $this->actingAs($worker)->deleteJson("/api/v1/animals/{$animal->id}/photos/{$cover->id}")->assertForbidden();

        $this->assertDatabaseCount('animal_photos', 2);
        $this->assertTrue($cover->fresh()->is_cover);
        $this->assertSame(1, $other->fresh()->sort_order);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
