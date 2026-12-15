<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;
use InvalidArgumentException;

/**
 * Reusable image pipeline for uploaded photos (animal gallery, weighing photos).
 *
 * - Originals are kept on the PRIVATE disk ("local") because they may carry EXIF data (GPS, device).
 * - Public variants are re-encoded on the "public" disk: auto-oriented, EXIF stripped.
 *   thumb/card/large = WebP scaled down to 400/800/1600 px wide (never up-scaled),
 *   og = 1200×630 JPEG (WhatsApp/Facebook preview), og_webp = 1200×630 WebP.
 */
class ImageService
{
    public const string ORIGINAL_DISK = 'local';

    public const string PUBLIC_DISK = 'public';

    /**
     * Variant key => [width, height|null (null = keep aspect ratio), format].
     *
     * @var array<string, array{int, ?int, string}>
     */
    public const array VARIANTS = [
        'thumb' => [400, null, 'webp'],
        'card' => [800, null, 'webp'],
        'large' => [1600, null, 'webp'],
        'og' => [1200, 630, 'jpg'],
        'og_webp' => [1200, 630, 'webp'],
    ];

    private const int QUALITY = 82;

    public function __construct(private readonly ImageManagerInterface $manager) {}

    /**
     * Store the uploaded file privately under $directory with a random name; returns the path.
     */
    public function storeOriginal(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');

        return Storage::disk(self::ORIGINAL_DISK)->putFileAs(
            trim($directory, '/'),
            $file,
            bin2hex(random_bytes(16)).'.'.$extension,
        );
    }

    public function hasOriginal(string $originalPath): bool
    {
        return Storage::disk(self::ORIGINAL_DISK)->exists($originalPath);
    }

    /**
     * Generate public variants of a stored original.
     *
     * @param  list<string>|null  $only  subset of VARIANTS keys (null = all)
     * @return array<string, string> variant key => public disk path
     */
    public function makeVariants(string $originalPath, string $targetDirectory, string $basename, ?array $only = null): array
    {
        $source = $this->manager->decodeBinary(Storage::disk(self::ORIGINAL_DISK)->get($originalPath) ?? '')->orient();
        $variants = [];

        foreach (self::VARIANTS as $key => [$width, $height, $format]) {
            if ($only !== null && ! in_array($key, $only, true)) {
                continue;
            }

            $image = clone $source;
            $image = $height === null ? $image->scaleDown(width: $width) : $image->cover($width, $height);
            $suffix = $height === null ? (string) $width : 'og';
            $path = trim($targetDirectory, '/')."/{$basename}-{$suffix}.{$format}";

            Storage::disk(self::PUBLIC_DISK)->put($path, $this->encode($image, $format), ['visibility' => 'public']);
            $variants[$key] = $path;
        }

        return $variants;
    }

    /**
     * Remove an original and its public variants. Missing files are ignored.
     *
     * @param  array<string, string>|null  $variants
     */
    public function deleteFiles(?string $originalPath, ?array $variants): void
    {
        if ($originalPath !== null && $originalPath !== '') {
            Storage::disk(self::ORIGINAL_DISK)->delete($originalPath);
        }

        $paths = array_values(array_filter($variants ?? []));

        if ($paths !== []) {
            Storage::disk(self::PUBLIC_DISK)->delete($paths);
        }
    }

    public function url(?string $publicPath): ?string
    {
        return $publicPath === null || $publicPath === '' ? null : Storage::disk(self::PUBLIC_DISK)->url($publicPath);
    }

    /**
     * "url 400w, url 800w, url 1600w" from the width-based variants.
     *
     * @param  array<string, string>|null  $variants
     */
    public function srcset(?array $variants): string
    {
        $entries = [];

        foreach (self::VARIANTS as $key => [$width, $height]) {
            if ($height === null && isset($variants[$key])) {
                $entries[] = $this->url($variants[$key])." {$width}w";
            }
        }

        return implode(', ', $entries);
    }

    private function encode(ImageInterface $image, string $format): string
    {
        $encoded = match ($format) {
            'webp' => $image->encode(new WebpEncoder(quality: self::QUALITY, strip: true)),
            'jpg' => $image->encode(new JpegEncoder(quality: self::QUALITY, progressive: true, strip: true)),
            default => throw new InvalidArgumentException("Unsupported image format [{$format}]."),
        };

        return $encoded->toString();
    }
}
