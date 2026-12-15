<?php

namespace App\Data;

/**
 * Everything <x-layout.seo> needs to render the head tags of one public page.
 *
 * @phpstan-type SeoImage array{url: string, width?: int, height?: int, alt?: string, type?: string}
 */
final readonly class SeoData
{
    /**
     * @param  string|SeoImage|null  $image  primary og:image (1200×630 recommended)
     * @param  list<string|SeoImage>  $images  extra og:image entries (e.g. JPEG for WhatsApp)
     * @param  array<string, string|int|null>  $og  extra Open Graph properties (product:price:amount …)
     * @param  list<array<string, mixed>>  $jsonLd  JSON-LD objects, each rendered in its own script tag
     */
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?string $canonical = null,
        public ?string $robots = null,
        public string|array|null $image = null,
        public array $images = [],
        public string $type = 'website',
        public ?string $siteName = null,
        public array $og = [],
        public array $jsonLd = [],
        public ?string $prev = null,
        public ?string $next = null,
    ) {}

    /**
     * Snake-case keys understood by the <x-layout.seo> component.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'image' => $this->image,
            'images' => $this->images,
            'type' => $this->type,
            'site_name' => $this->siteName,
            'og' => $this->og,
            'json_ld' => $this->jsonLd,
            'prev' => $this->prev,
            'next' => $this->next,
        ];
    }
}
