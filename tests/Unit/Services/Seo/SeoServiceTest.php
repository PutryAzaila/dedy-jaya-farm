<?php

namespace Tests\Unit\Services\Seo;

use App\Data\SeoData;
use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\Species;
use App\Models\Animal;
use App\Services\Public\PhotoPresenter;
use App\Services\Seo\SeoService;
use App\Services\SettingsService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeoServiceTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    private function service(array $overrides = []): SeoService
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldReceive('farmName')->andReturn('Dedy Jaya Farm');
        $settings->shouldReceive('logoUrl')->andReturn(null);
        $settings->shouldReceive('all')->andReturn(array_merge([
            'farm_tagline' => 'Sapi & kambing sehat',
            'hero_description' => '',
            'whatsapp' => '6281234567890',
            'contact_phone' => '',
            'contact_email' => '',
            'address' => '',
            'google_maps_url' => '',
            'instagram_url' => '',
        ], $overrides));

        return new SeoService($settings, new PhotoPresenter);
    }

    private function animal(AnimalStatus $status, ?int $min, ?int $max): Animal
    {
        $animal = (new Animal)->forceFill([
            'species' => Species::Cow, 'gender' => Gender::Male, 'status' => $status, 'slug' => 'sapi-limosin',
            'tag_number' => 'DJF-1', 'name' => 'Jumbo', 'price_min' => $min, 'price_max' => $max,
        ]);

        return $animal->setRelation('breed', null);
    }

    public function test_title_appends_the_farm_name(): void
    {
        $this->assertSame('Katalog - Dedy Jaya Farm', $this->service()->title('Katalog'));
    }

    public function test_home_builds_title_from_tagline_and_falls_back_for_description(): void
    {
        $seo = $this->service()->home();

        $this->assertSame('Dedy Jaya Farm - Sapi & kambing sehat', $seo->title);
        $this->assertSame('Sapi & kambing sehat', $seo->description);
        $this->assertSame('index, follow', $seo->robots);
        $this->assertSame(url('/'), $seo->canonical);
    }

    public function test_home_uses_the_hero_description_when_present(): void
    {
        $this->assertSame('Ternak sehat', $this->service(['hero_description' => 'Ternak sehat'])->home()->description);
    }

    public function test_seo_data_to_array_uses_the_snake_case_keys_of_the_component(): void
    {
        $data = new SeoData(title: 'T', siteName: 'S', jsonLd: [['@type' => 'Thing']], prev: 'p', next: 'n');
        $array = $data->toArray();

        $this->assertSame('S', $array['site_name']);
        $this->assertSame([['@type' => 'Thing']], $array['json_ld']);
        $this->assertSame('website', $array['type']);
        $this->assertSame(['p', 'n'], [$array['prev'], $array['next']]);
    }

    /**
     * @return array<string, array{AnimalStatus, string}>
     */
    public static function availabilities(): array
    {
        return [
            'available is in stock' => [AnimalStatus::Available, 'https://schema.org/InStock'],
            'booked is limited availability' => [AnimalStatus::Booked, 'https://schema.org/LimitedAvailability'],
            'sold is sold out' => [AnimalStatus::Sold, 'https://schema.org/SoldOut'],
            'archived is sold out' => [AnimalStatus::Archived, 'https://schema.org/SoldOut'],
        ];
    }

    #[DataProvider('availabilities')]
    public function test_product_offer_maps_status_to_schema_availability(AnimalStatus $status, string $expected): void
    {
        $product = $this->service()->product($this->animal($status, 20_000_000, 20_000_000), []);

        $this->assertSame('Product', $product['@type']);
        $this->assertSame($expected, $product['offers']['availability']);
        $this->assertSame('IDR', $product['offers']['priceCurrency']);
        $this->assertSame(20_000_000, $product['offers']['price']);
    }

    public function test_product_offer_uses_the_lowest_known_price_and_adds_a_range_only_when_prices_differ(): void
    {
        $range = $this->service()->product($this->animal(AnimalStatus::Available, 18_000_000, 22_000_000), []);

        $this->assertSame(18_000_000, $range['offers']['price']);
        $this->assertSame(22_000_000, $range['offers']['priceSpecification']['maxPrice']);

        $fixed = $this->service()->product($this->animal(AnimalStatus::Available, null, 22_000_000), []);

        $this->assertSame(22_000_000, $fixed['offers']['price']);
        $this->assertArrayNotHasKey('priceSpecification', $fixed['offers']);
    }

    public function test_product_without_a_price_has_no_offer(): void
    {
        $product = $this->service()->product($this->animal(AnimalStatus::Available, null, null), []);

        $this->assertArrayNotHasKey('offers', $product);
    }

    public function test_product_identifiers_images_and_properties(): void
    {
        $animal = $this->animal(AnimalStatus::Available, 1, 1);
        $product = $this->service()->product($animal, [['url' => 'https://x/a.jpg'], ['url' => 'https://x/a.jpg'], ['url' => 'https://x/b.jpg']]);

        $this->assertSame($animal->public_url.'#product', $product['@id']);
        $this->assertSame('DJF-1', $product['sku']);
        $this->assertSame(['https://x/a.jpg', 'https://x/b.jpg'], $product['image']);
        $this->assertSame('Dedy Jaya Farm', $product['brand']['name']);
        $this->assertContains('Jenis kelamin', array_column($product['additionalProperty'], 'name'));
    }

    public function test_product_omits_image_when_there_are_no_photos(): void
    {
        $this->assertArrayNotHasKey('image', $this->service()->product($this->animal(AnimalStatus::Available, 1, 1), []));
    }

    public function test_organization_drops_empty_fields_and_derives_phone_and_same_as_from_whatsapp(): void
    {
        $organization = $this->service(['instagram_url' => 'https://instagram.com/dedy'])->organization();

        $this->assertSame('LocalBusiness', $organization['@type']);
        $this->assertSame('+6281234567890', $organization['telephone']);
        $this->assertSame(['https://instagram.com/dedy', 'https://wa.me/6281234567890'], $organization['sameAs']);
        $this->assertArrayNotHasKey('email', $organization);
        $this->assertArrayNotHasKey('address', $organization);
        $this->assertArrayNotHasKey('hasMap', $organization);
    }

    public function test_organization_includes_a_postal_address_when_configured(): void
    {
        $organization = $this->service(['address' => 'Jl. Peternakan 1', 'contact_phone' => '+62274000'])->organization();

        $this->assertSame('ID', $organization['address']['addressCountry']);
        $this->assertSame('+62274000', $organization['telephone']);
    }

    public function test_website_declares_a_search_action_and_links_to_the_organization(): void
    {
        $website = $this->service()->website();

        $this->assertSame(url('/cari').'?q={search_term_string}', $website['potentialAction']['target']['urlTemplate']);
        $this->assertSame(url('/').'#organization', $website['publisher']['@id']);
        $this->assertCount(2, $this->service()->sitewide());
    }

    public function test_breadcrumb_list_is_numbered_from_one_and_leaves_out_empty_urls(): void
    {
        $list = $this->service()->breadcrumbList([
            ['label' => 'Beranda', 'url' => 'https://x/'],
            ['label' => 'Sapi', 'url' => null],
        ]);

        $this->assertSame(1, $list['itemListElement'][0]['position']);
        $this->assertSame(2, $list['itemListElement'][1]['position']);
        $this->assertArrayNotHasKey('item', $list['itemListElement'][1]);
    }
}
