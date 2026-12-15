<?php

namespace App\Services\Seo;

use App\Data\SeoData;
use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Services\Public\PhotoPresenter;
use App\Services\SettingsService;
use App\Support\WhatsappNumber;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Builds SeoData (title, description, canonical, robots, Open Graph, JSON-LD) for every
 * public page. Site-wide JSON-LD (LocalBusiness + WebSite SearchAction) is added to all.
 */
class SeoService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PhotoPresenter $photos,
    ) {}

    public function farmName(): string
    {
        return $this->settings->farmName();
    }

    public function title(string $page): string
    {
        return $page.' - '.$this->farmName();
    }

    public function home(): SeoData
    {
        $settings = $this->settings->all();
        $tagline = $settings['farm_tagline'] ?: 'Peternakan sapi & kambing';

        return new SeoData(
            title: $this->farmName().' - '.$tagline,
            description: $settings['hero_description'] ?: $tagline,
            canonical: url('/'),
            robots: 'index, follow',
            image: $this->defaultImage(),
            siteName: $this->farmName(),
            jsonLd: $this->sitewide(),
        );
    }

    /**
     * /sapi and /kambing. A searched, filtered or re-sorted list is noindex with the plain species
     * page as canonical; plain pages 2+ with results are canonical to themselves with prev/next links; a page past the
     * last is noindex with the plain species page as canonical and no prev/next.
     *
     * @param  LengthAwarePaginator<int, Animal>  $page
     */
    public function catalog(Species $species, LengthAwarePaginator $page, bool $narrowed = false): SeoData
    {
        $heading = $species->label().' dijual';
        $base = url('/'.$species->urlPrefix());
        $current = $page->currentPage();
        $outOfRange = $current > max(1, $page->lastPage());
        $paged = ! $narrowed && ! $outOfRange;
        $crumbs = [['label' => 'Beranda', 'url' => url('/')], ['label' => $species->label(), 'url' => $base]];

        return new SeoData(
            title: $this->title($heading.($current > 1 ? ' - Halaman '.$current : '')),
            description: sprintf(
                'Lihat %d %s siap jual di %s lengkap dengan foto, berat terbaru, umur, riwayat kesehatan, dan harga. Cari dengan kata sehari-hari dan pesan mudah lewat WhatsApp.',
                $page->total(),
                strtolower($species->label()),
                $this->farmName(),
            ),
            canonical: $current > 1 && $paged ? $base.'?page='.$current : $base,
            robots: $narrowed || $outOfRange ? 'noindex, follow' : 'index, follow',
            image: $this->defaultImage(),
            siteName: $this->farmName(),
            jsonLd: [
                ...$this->sitewide(),
                $this->collectionPage($heading, $base, $page),
                $this->breadcrumbList($crumbs),
            ],
            prev: $paged && $current > 1 ? ($current === 2 ? $base : $base.'?page='.($current - 1)) : null,
            next: $paged && $page->hasMorePages() ? $base.'?page='.($current + 1) : null,
        );
    }

    /**
     * @param  LengthAwarePaginator<int, Animal>  $page
     */
    public function sold(LengthAwarePaginator $page): SeoData
    {
        $base = url('/terjual');
        $current = $page->currentPage();
        $outOfRange = $current > max(1, $page->lastPage());

        return new SeoData(
            title: $this->title('Ternak yang sudah terjual'),
            description: 'Galeri sapi dan kambing dari '.$this->farmName().' yang sudah sampai ke pembeli. Riwayat timbang dan kesehatannya tetap bisa dilihat.',
            canonical: $current > 1 && ! $outOfRange ? $base.'?page='.$current : $base,
            robots: $outOfRange ? 'noindex, follow' : 'index, follow',
            image: $this->defaultImage(),
            siteName: $this->farmName(),
            jsonLd: [
                ...$this->sitewide(),
                $this->collectionPage('Ternak yang sudah terjual', $base, $page),
                $this->breadcrumbList([['label' => 'Beranda', 'url' => url('/')], ['label' => 'Sudah terjual', 'url' => $base]]),
            ],
            prev: ! $outOfRange && $current > 1 ? ($current === 2 ? $base : $base.'?page='.($current - 1)) : null,
            next: ! $outOfRange && $page->hasMorePages() ? $base.'?page='.($current + 1) : null,
        );
    }

    /**
     * /kontak: ContactPage (about the LocalBusiness, with opening hours), FAQPage and breadcrumb.
     *
     * @param  list<array{question: string, answer: string}>  $faq
     */
    public function contact(array $faq = []): SeoData
    {
        $settings = $this->settings->all();
        $base = url('/kontak');
        $place = $settings['address'] ? ' di '.$settings['address'] : '';

        return new SeoData(
            title: $this->title('Kontak & lokasi'),
            description: 'Alamat, peta, jam kunjung, dan kontak WhatsApp '.$this->farmName().$place.'. Lihat cara berkunjung ke peternakan dan cara membeli sapi atau kambing.',
            canonical: $base,
            robots: 'index, follow',
            image: $this->defaultImage(),
            siteName: $this->farmName(),
            jsonLd: array_values(array_filter([
                array_filter([
                    ...$this->organization(),
                    'openingHours' => $settings['opening_hours'] ?: null,
                ], fn (mixed $value): bool => $value !== null),
                $this->website(),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'ContactPage',
                    'name' => 'Kontak & lokasi '.$this->farmName(),
                    'url' => $base,
                    'inLanguage' => 'id-ID',
                    'isPartOf' => ['@id' => url('/').'#website'],
                    'about' => ['@id' => $this->organizationId()],
                ],
                $faq === [] ? null : [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                    ], $faq),
                ],
                $this->breadcrumbList([['label' => 'Beranda', 'url' => url('/')], ['label' => 'Kontak', 'url' => $base]]),
            ])),
        );
    }

    public function animal(Animal $animal): SeoData
    {
        $name = $animal->display_name;
        $breed = $animal->breed?->name;
        $speciesLabel = $animal->species->label();
        $weight = $animal->current_weight_kg;
        $priceMin = $animal->price_min ?? $animal->price_max;

        $titleParts = array_filter([
            $name,
            trim($speciesLabel.' '.($breed ?? '').' '.strtolower($animal->gender->label())),
            $weight !== null ? $this->kg($weight) : null,
        ]);

        $images = array_map(fn ($photo): array => $this->photos->og($photo, $name), $this->photos->ready($animal->photos));
        $image = $this->photos->isReady($animal->coverPhoto) ? $this->photos->og($animal->coverPhoto, $name) : ($images[0] ?? $this->defaultImage());

        return new SeoData(
            title: $this->title(implode(' · ', $titleParts)),
            description: $this->animalDescription($animal),
            canonical: $animal->public_url,
            robots: 'index, follow',
            image: $image,
            type: 'product',
            siteName: $this->farmName(),
            og: array_filter([
                'product:price:amount' => $priceMin,
                'product:price:currency' => $priceMin !== null ? 'IDR' : null,
                'product:availability' => match ($animal->status) {
                    AnimalStatus::Available => 'in stock',
                    AnimalStatus::Booked => 'pending',
                    default => 'out of stock',
                },
                'product:category' => $speciesLabel,
            ], fn (mixed $value): bool => $value !== null),
            jsonLd: [
                ...$this->sitewide(),
                $this->product($animal, $images),
                $this->breadcrumbList([
                    ['label' => 'Beranda', 'url' => url('/')],
                    ['label' => $speciesLabel, 'url' => url('/'.$animal->species->urlPrefix())],
                    ['label' => $name, 'url' => $animal->public_url],
                ]),
            ],
        );
    }

    public function animalDescription(Animal $animal): string
    {
        $facts = array_filter([
            trim($animal->species->label().' '.($animal->breed?->name ?? '').' '.strtolower($animal->gender->label())),
            $animal->age_label ? 'umur '.strtolower($animal->age_label) : null,
            $animal->current_weight_kg !== null ? 'berat '.$this->kg($animal->current_weight_kg) : null,
        ]);

        $status = match ($animal->status) {
            AnimalStatus::Available => 'Harga '.$animal->price_range_label.'.',
            AnimalStatus::Booked => 'Sudah dipesan.',
            default => 'Sudah terjual.',
        };

        return sprintf(
            '%s (%s): %s. %s Lihat foto, riwayat timbang, dan kesehatannya di %s.',
            $animal->display_name,
            $animal->tag_number,
            implode(', ', $facts),
            $status,
            $this->farmName(),
        );
    }

    /**
     * LocalBusiness + WebSite (with SearchAction) for every public page.
     *
     * @return list<array<string, mixed>>
     */
    public function sitewide(): array
    {
        return [$this->organization(), $this->website()];
    }

    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        $settings = $this->settings->all();
        $whatsapp = $settings['whatsapp'] ? WhatsappNumber::normalize((string) $settings['whatsapp']) : null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => $this->organizationId(),
            'name' => $this->farmName(),
            'description' => $settings['farm_tagline'] ?: null,
            'url' => url('/'),
            'logo' => $this->absoluteLogoUrl() ?? url('/icons/icon-512.png'),
            'image' => $this->absoluteLogoUrl() ?? url('/icons/icon-512.png'),
            'telephone' => $settings['contact_phone'] ?: ($whatsapp ? '+'.$whatsapp : null),
            'email' => $settings['contact_email'] ?: null,
            'address' => $settings['address'] ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['address'],
                'addressCountry' => 'ID',
            ] : null,
            'hasMap' => $settings['google_maps_url'] ?: null,
            'sameAs' => array_values(array_filter([
                $settings['instagram_url'] ?: null,
                $whatsapp ? WhatsappNumber::link($whatsapp) : null,
            ])) ?: null,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'url' => url('/'),
            'name' => $this->farmName(),
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => $this->organizationId()],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/cari').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * @param  list<array{label: string, url: ?string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbList(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['label'],
                'item' => $item['url'] ?? null,
            ]), $items, array_keys($items)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $images
     * @return array<string, mixed>
     */
    public function product(Animal $animal, array $images): array
    {
        $price = $animal->price_min ?? $animal->price_max;
        $offer = null;

        if ($price !== null) {
            $offer = [
                '@type' => 'Offer',
                'url' => $animal->public_url,
                'priceCurrency' => 'IDR',
                'price' => $price,
                'availability' => match ($animal->status) {
                    AnimalStatus::Available => 'https://schema.org/InStock',
                    AnimalStatus::Booked => 'https://schema.org/LimitedAvailability',
                    default => 'https://schema.org/SoldOut',
                },
                'seller' => ['@id' => $this->organizationId()],
            ];

            if ($animal->price_min !== null && $animal->price_max !== null && $animal->price_min !== $animal->price_max) {
                $offer['priceSpecification'] = [
                    '@type' => 'PriceSpecification',
                    'priceCurrency' => 'IDR',
                    'minPrice' => $animal->price_min,
                    'maxPrice' => $animal->price_max,
                ];
            }
        }

        $properties = array_values(array_filter([
            $animal->breed ? ['@type' => 'PropertyValue', 'name' => 'Ras', 'value' => $animal->breed->name] : null,
            ['@type' => 'PropertyValue', 'name' => 'Jenis kelamin', 'value' => $animal->gender->label()],
            $animal->age_label ? ['@type' => 'PropertyValue', 'name' => 'Umur', 'value' => $animal->age_label] : null,
            $animal->current_weight_kg !== null
                ? ['@type' => 'PropertyValue', 'name' => 'Berat terbaru', 'value' => $animal->current_weight_kg, 'unitCode' => 'KGM', 'unitText' => 'kg']
                : null,
        ]));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $animal->public_url.'#product',
            'name' => $animal->display_name,
            'description' => $animal->description ?: $this->animalDescription($animal),
            'sku' => $animal->tag_number,
            'category' => $animal->species->label(),
            'url' => $animal->public_url,
            'image' => array_values(array_unique(array_column($images, 'url'))) ?: null,
            'brand' => ['@type' => 'Brand', 'name' => $this->farmName()],
            'additionalProperty' => $properties,
            'offers' => $offer,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  LengthAwarePaginator<int, Animal>  $page
     * @return array<string, mixed>
     */
    private function collectionPage(string $name, string $url, LengthAwarePaginator $page): array
    {
        $offset = ($page->currentPage() - 1) * $page->perPage();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'url' => $url,
            'isPartOf' => ['@id' => url('/').'#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $page->total(),
                'itemListElement' => collect($page->items())->values()->map(fn (Animal $animal, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $offset + $index + 1,
                    'url' => $animal->public_url,
                    'name' => $animal->display_name,
                ])->all(),
            ],
        ];
    }

    /**
     * @return array{url: string, width: int, height: int, alt: string}
     */
    private function defaultImage(): array
    {
        $logo = $this->absoluteLogoUrl();

        return $logo !== null
            ? ['url' => $logo, 'alt' => $this->farmName()]
            : ['url' => url('/icons/icon-512.png'), 'width' => 512, 'height' => 512, 'alt' => $this->farmName()];
    }

    private function organizationId(): string
    {
        return url('/').'#organization';
    }

    private function kg(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',').' kg';
    }

    /**
     * Logo as an absolute URL (share previews and JSON-LD need one), or null without a logo.
     */
    private function absoluteLogoUrl(): ?string
    {
        $logo = $this->settings->logoUrl();

        return $logo !== null ? url($logo) : null;
    }
}
