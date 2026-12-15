<?php

namespace App\Services\Public;

use App\Models\AnimalPhoto;
use Illuminate\Support\Facades\Storage;

/**
 * Turns stored animal photos (path + generated variants) into public URLs / srcset.
 *
 * Variant keys are matched leniently so this keeps working whatever naming the image
 * pipeline uses: thumb|400|w400 (400w), card|800|w800 (800w), large|1600|w1600 (1600w),
 * og_jpg|og-jpg|og_jpeg|og|og_webp (1200×630 social image).
 */
class PhotoPresenter
{
    /** @var array<int, list<string>> */
    private const array WIDTH_KEYS = [
        400 => ['thumb', '400', 'w400', 'sm'],
        800 => ['card', '800', 'w800', 'md'],
        1600 => ['large', '1600', 'w1600', 'lg'],
    ];

    /** @var list<string> */
    private const array OG_KEYS = ['og_jpg', 'og-jpg', 'og_jpeg', 'og', 'og_webp'];

    /**
     * Whether the image job already produced public variants. Until then only the private
     * original exists (on the "local" disk), so the photo must not be shown publicly.
     */
    public function isReady(?AnimalPhoto $photo): bool
    {
        return $photo !== null && collect((array) $photo->variants)->filter(fn (mixed $path): bool => is_string($path) && $path !== '')->isNotEmpty();
    }

    /**
     * Processed photos only, in their gallery order.
     *
     * @param  iterable<AnimalPhoto>  $photos
     * @return list<AnimalPhoto>
     */
    public function ready(iterable $photos): array
    {
        return collect($photos)->filter(fn (AnimalPhoto $photo): bool => $this->isReady($photo))->values()->all();
    }

    /**
     * Card-sized image data: url/src (800w), srcset, alt, width, height.
     *
     * @return array{url: string, src: string, srcset: ?string, alt: string, width: int, height: int}
     */
    public function card(AnimalPhoto $photo, string $alt): array
    {
        $url = $this->variantUrl($photo, 800) ?? $this->url($photo->path);

        return [
            'url' => $url,
            'src' => $url,
            'srcset' => $this->srcset($photo),
            'alt' => $photo->caption ?: $alt,
            'width' => 800,
            'height' => 600,
        ];
    }

    /**
     * Gallery-sized image data (largest variant as url, plus a thumbnail).
     *
     * @return array{id: int, url: string, src: string, thumb_url: string, srcset: ?string, alt: string, caption: ?string, width: int, height: int}
     */
    public function full(AnimalPhoto $photo, string $alt): array
    {
        $url = $this->variantUrl($photo, 1600) ?? $this->variantUrl($photo, 800) ?? $this->url($photo->path);

        return [
            'id' => $photo->id,
            'url' => $url,
            'src' => $url,
            'thumb_url' => $this->variantUrl($photo, 400) ?? $url,
            'srcset' => $this->srcset($photo),
            'alt' => $photo->caption ?: $alt,
            'caption' => $photo->caption,
            'width' => 1600,
            'height' => 1200,
        ];
    }

    /**
     * Social sharing image (1200×630 when generated, otherwise the largest available image).
     *
     * @return array{url: string, width?: int, height?: int, alt: string, type?: string}
     */
    public function og(AnimalPhoto $photo, string $alt): array
    {
        $variants = (array) $photo->variants;

        foreach (self::OG_KEYS as $key) {
            if (! empty($variants[$key])) {
                $url = $this->url($variants[$key]);

                return array_filter([
                    'url' => $url,
                    'width' => 1200,
                    'height' => 630,
                    'alt' => $alt,
                    'type' => str_ends_with(strtolower($url), '.webp') ? 'image/webp' : 'image/jpeg',
                ]);
            }
        }

        return ['url' => $this->variantUrl($photo, 1600) ?? $this->url($photo->path), 'alt' => $alt];
    }

    public function srcset(AnimalPhoto $photo): ?string
    {
        $parts = [];

        foreach (array_keys(self::WIDTH_KEYS) as $width) {
            $url = $this->variantUrl($photo, $width);

            if ($url !== null) {
                $parts[] = $url.' '.$width.'w';
            }
        }

        return $parts === [] ? null : implode(', ', $parts);
    }

    private function variantUrl(AnimalPhoto $photo, int $width): ?string
    {
        $variants = (array) $photo->variants;

        foreach (self::WIDTH_KEYS[$width] as $key) {
            if (! empty($variants[$key]) && is_string($variants[$key])) {
                return $this->url($variants[$key]);
            }
        }

        return null;
    }

    private function url(string $path): string
    {
        if (preg_match('#^https?://#', $path) === 1) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
