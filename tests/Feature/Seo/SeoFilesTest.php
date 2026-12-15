<?php

namespace Tests\Feature\Seo;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Services\Seo\PublicPages;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Headers, well-formed XML and absolute links of the generated SEO files.
 */
class SeoFilesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function files(): array
    {
        return [
            'robots' => ['/robots.txt', 'text/plain; charset=UTF-8'],
            'sitemap index' => ['/sitemap.xml', 'application/xml; charset=UTF-8'],
            'pages sitemap' => ['/sitemaps/pages.xml', 'application/xml; charset=UTF-8'],
            'animals sitemap' => ['/sitemaps/animals.xml', 'application/xml; charset=UTF-8'],
            'llms' => ['/llms.txt', 'text/plain; charset=UTF-8'],
            'llms full' => ['/llms-full.txt', 'text/plain; charset=UTF-8'],
        ];
    }

    #[DataProvider('files')]
    public function test_file_has_its_content_type_cache_and_noindex_headers(string $url, string $type): void
    {
        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', $type)
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertStringContainsString('max-age=600', (string) $this->get($url)->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', (string) $this->get($url)->headers->get('Cache-Control'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sitemaps(): array
    {
        return ['index' => ['/sitemap.xml'], 'pages' => ['/sitemaps/pages.xml'], 'animals' => ['/sitemaps/animals.xml']];
    }

    #[DataProvider('sitemaps')]
    public function test_sitemap_is_well_formed_with_absolute_locations_and_w3c_dates(string $url): void
    {
        $animal = Animal::factory()->goat()->create(['name' => 'Kambing & "Jago" <1>', 'is_published' => true]);
        AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id]);

        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($this->get($url)->assertOk()->getContent()), "{$url} must be well-formed XML.");

        $locations = $document->getElementsByTagName('loc');
        $this->assertGreaterThan(0, $locations->length);

        foreach ($locations as $location) {
            $this->assertMatchesRegularExpression('#^https?://#', $location->textContent);
        }

        foreach ($document->getElementsByTagName('lastmod') as $lastmod) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $lastmod->textContent);
        }
    }

    public function test_llms_files_link_every_public_page_with_an_absolute_url(): void
    {
        $summary = $this->get('/llms.txt')->assertOk()->getContent();
        $full = $this->get('/llms-full.txt')->assertOk()->getContent();

        foreach (PublicPages::all() as $page) {
            $this->assertStringContainsString('('.url($page['path']).')', $summary, "llms.txt must link {$page['path']}.");
            $this->assertStringContainsString(url($page['path']), $full, "llms-full.txt must link {$page['path']}.");
            $this->assertStringContainsString($page['label'], $full);
        }

        $this->assertStringNotContainsString('/dashboard', $summary);
        $this->assertStringNotContainsString('/katalog', $summary);
    }
}
