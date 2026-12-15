<?php

namespace App\Services\Records;

use App\Exceptions\BusinessRuleException;
use App\Services\Media\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Interfaces\ExceptionInterface as ImageException;

/**
 * Stores the optional photo of a weighing. The upload goes through the shared image
 * pipeline (App\Services\Media\ImageService): auto-oriented, EXIF (GPS, device) stripped
 * and re-encoded as one WebP of at most 1600px wide on the public disk
 * (weights/{animal_id}/{uuid}-1600.webp). The private original is removed right after.
 */
class WeightPhotoStorage
{
    public const string DISK = ImageService::PUBLIC_DISK;

    /**
     * Variant of ImageService::VARIANTS kept for a weighing photo.
     */
    private const string VARIANT = 'large';

    public function __construct(private readonly ImageService $images) {}

    /**
     * Returns the public path of the processed photo.
     *
     * @throws BusinessRuleException when the file cannot be read as an image
     */
    public function store(UploadedFile $photo, int $animalId): string
    {
        $directory = "weights/{$animalId}";
        $original = $this->images->storeOriginal($photo, "{$directory}/originals");

        try {
            $variants = $this->images->makeVariants($original, $directory, (string) Str::uuid(), [self::VARIANT]);
        } catch (ImageException) {
            throw BusinessRuleException::withMessages([
                'photo' => 'Foto tidak bisa dibaca. Coba ambil ulang atau pilih foto JPG/PNG.',
            ]);
        } finally {
            $this->images->deleteFiles($original, null);
        }

        return $variants[self::VARIANT];
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            $this->images->deleteFiles(null, [$path]);
        }
    }

    public function url(?string $path): ?string
    {
        return $this->images->url($path);
    }
}
