<?php

namespace App\Jobs;

use App\Models\AnimalPhoto;
use App\Repositories\Contracts\AnimalPhotoRepository;
use App\Services\Media\ImageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\Exceptions\InvalidArgumentException as InvalidImageException;

/**
 * Builds the public WebP/OG variants of an uploaded animal photo (orient + strip EXIF).
 * Until it finishes the photo has variants = null and the UI shows "Foto sedang diproses".
 */
#[DeleteWhenMissingModels]
#[Tries(3)]
#[Backoff([10, 60])]
class ProcessAnimalPhoto implements ShouldQueue
{
    use Queueable;

    public function __construct(public AnimalPhoto $photo) {}

    public function handle(ImageService $images, AnimalPhotoRepository $photos): void
    {
        $basename = pathinfo($this->photo->path, PATHINFO_FILENAME);
        $previous = $this->photo->variants;

        if (! $images->hasOriginal($this->photo->path)) {
            $photos->markProcessingFailed($this->photo);

            return;
        }

        try {
            $variants = $images->makeVariants($this->photo->path, "animals/{$this->photo->animal_id}", $basename);
        } catch (DecoderException|InvalidImageException) {
            // A file that cannot be decoded will never succeed: flag it now instead of retrying.
            $photos->markProcessingFailed($this->photo);

            return;
        }

        if (! $photos->saveVariants($this->photo, $variants)) {
            // The photo was deleted while its variants were being built: do not leave orphan files.
            $images->deleteFiles(null, $variants);

            return;
        }

        if ($previous !== null) {
            $stale = array_diff($previous, $variants);
            $images->deleteFiles(null, $stale);
        }
    }

    /**
     * All retries are exhausted: flag the photo so the admin sees "Gagal diproses" instead of a spinner forever.
     */
    public function failed(?\Throwable $exception): void
    {
        app(AnimalPhotoRepository::class)->markProcessingFailed($this->photo);
    }
}
