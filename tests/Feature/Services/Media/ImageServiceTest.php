<?php

namespace Tests\Feature\Services\Media;

use App\Services\Media\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageServiceTest extends TestCase
{
    private ImageService $images;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->images = app(ImageService::class);
    }

    public function test_original_is_stored_privately_with_a_random_name(): void
    {
        $path = $this->images->storeOriginal(UploadedFile::fake()->image('Foto Sapi Saya.JPG', 640, 480), 'animal-photos/5');

        $this->assertStringStartsWith('animal-photos/5/', $path);
        $this->assertStringNotContainsString('Saya', $path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_variants_are_scaled_down_never_up(): void
    {
        $path = $this->images->storeOriginal(UploadedFile::fake()->image('small.jpg', 600, 450), 'tmp');

        $variants = $this->images->makeVariants($path, 'animals/1', 'abc');

        $this->assertSame('animals/1/abc-400.webp', $variants['thumb']);
        $this->assertSame('animals/1/abc-og.jpg', $variants['og']);
        [$width] = getimagesizefromstring(Storage::disk('public')->get($variants['large']));
        $this->assertSame(600, $width);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($variants['og_webp']));
        $this->assertSame([1200, 630, IMAGETYPE_WEBP], [$width, $height, $type]);
    }

    public function test_variants_can_be_limited_to_selected_sizes(): void
    {
        $path = $this->images->storeOriginal(UploadedFile::fake()->image('w.jpg', 1000, 800), 'tmp');

        $variants = $this->images->makeVariants($path, 'weights/1', 'w1', ['thumb', 'card']);

        $this->assertSame(['thumb', 'card'], array_keys($variants));
    }

    public function test_urls_and_srcset(): void
    {
        $variants = ['thumb' => 'a/x-400.webp', 'card' => 'a/x-800.webp', 'large' => 'a/x-1600.webp', 'og' => 'a/x-og.jpg'];

        $srcset = $this->images->srcset($variants);

        $this->assertStringContainsString('a/x-400.webp 400w', $srcset);
        $this->assertStringContainsString('a/x-1600.webp 1600w', $srcset);
        $this->assertStringNotContainsString('og', $srcset);
        $this->assertNull($this->images->url(null));
        $this->assertSame('', $this->images->srcset(null));
    }

    public function test_delete_files_removes_original_and_variants(): void
    {
        Storage::disk('local')->put('o/x.jpg', 'x');
        Storage::disk('public')->put('p/x-400.webp', 'x');

        $this->images->deleteFiles('o/x.jpg', ['thumb' => 'p/x-400.webp']);

        Storage::disk('local')->assertMissing('o/x.jpg');
        Storage::disk('public')->assertMissing('p/x-400.webp');
    }
}
