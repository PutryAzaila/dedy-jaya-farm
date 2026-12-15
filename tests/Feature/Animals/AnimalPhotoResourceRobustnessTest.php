<?php

namespace Tests\Feature\Animals;

use App\Http\Resources\V1\Admin\AnimalPhotoResource;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Regression: "The attribute [processing_failed_at] either does not exist or was not retrieved for
 * model [App\Models\AnimalPhoto]" (strict models) broke the photo step of the animal form.
 */
class AnimalPhotoResourceRobustnessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_freshly_created_photo_renders_without_reloading_it(): void
    {
        $photo = AnimalPhoto::factory()->unprocessed()->create();

        $data = AnimalPhotoResource::make($photo)->resolve(Request::create('/'));

        $this->assertTrue($data['is_processing']);
        $this->assertFalse($data['is_failed']);
    }

    public function test_a_photo_loaded_with_a_partial_column_list_renders(): void
    {
        $photo = AnimalPhoto::factory()->unprocessed()->create();
        $partial = AnimalPhoto::query()->select(['id', 'animal_id', 'variants', 'caption', 'sort_order', 'is_cover'])->findOrFail($photo->id);

        $data = AnimalPhotoResource::make($partial)->resolve(Request::create('/'));

        $this->assertTrue($data['is_processing']);
        $this->assertFalse($data['is_failed']);
        $this->assertNull($data['failed_message']);
    }

    public function test_photos_list_api_still_reports_a_failed_photo(): void
    {
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->unprocessed()->create(['animal_id' => $animal->id, 'processing_failed_at' => now()]);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals/{$animal->id}/photos")
            ->assertOk()
            ->assertJsonPath('data.0.is_failed', true);
    }
}
