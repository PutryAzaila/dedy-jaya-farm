<?php

namespace Tests\Feature\Jobs;

use App\Jobs\ProcessAnimalPhoto;
use App\Models\AnimalPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Storage;
use ReflectionClass;
use Tests\TestCase;

class ProcessAnimalPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_job_retries_three_times_with_backoff_and_skips_deleted_photos(): void
    {
        $reflection = new ReflectionClass(ProcessAnimalPhoto::class);

        $this->assertSame(3, $reflection->getAttributes(Tries::class)[0]->newInstance()->tries);
        $this->assertSame([10, 60], $reflection->getAttributes(Backoff::class)[0]->newInstance()->backoff);
        $this->assertCount(1, $reflection->getAttributes(DeleteWhenMissingModels::class));
    }

    public function test_missing_original_marks_the_photo_failed_without_throwing(): void
    {
        $photo = AnimalPhoto::factory()->unprocessed()->create(['path' => 'animal-photos/missing.jpg']);

        app()->call([new ProcessAnimalPhoto($photo), 'handle']);

        $this->assertNotNull($photo->fresh()->processing_failed_at);
        $this->assertNull($photo->fresh()->variants);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_undecodable_original_marks_the_photo_failed_without_throwing(): void
    {
        Storage::disk('local')->put('animal-photos/broken.jpg', 'not an image');
        Storage::disk('local')->put('animal-photos/empty.jpg', '');
        $photo = AnimalPhoto::factory()->unprocessed()->create(['path' => 'animal-photos/broken.jpg']);
        $empty = AnimalPhoto::factory()->unprocessed()->create(['path' => 'animal-photos/empty.jpg']);

        app()->call([new ProcessAnimalPhoto($photo), 'handle']);
        app()->call([new ProcessAnimalPhoto($empty), 'handle']);

        $this->assertNotNull($photo->fresh()->processing_failed_at);
        $this->assertNotNull($empty->fresh()->processing_failed_at);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
