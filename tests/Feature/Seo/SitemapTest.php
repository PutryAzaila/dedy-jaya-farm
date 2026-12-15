<?php

namespace Tests\Feature\Seo;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_index_points_to_child_sitemaps(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('<sitemapindex', $response->getContent());
        $this->assertStringContainsString('<loc>'.url('/sitemaps/pages.xml').'</loc>', $response->getContent());
        $this->assertStringContainsString('<loc>'.url('/sitemaps/animals.xml').'</loc>', $response->getContent());
    }

    public function test_pages_sitemap_lists_public_pages_without_priority(): void
    {
        $content = $this->get('/sitemaps/pages.xml')->assertOk()->getContent();

        foreach (['/', '/sapi', '/kambing', '/kontak', '/terjual'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $content);
        }

        $this->assertStringNotContainsString(url('/katalog'), $content);
        $this->assertStringNotContainsString(url('/cari'), $content);

        $this->assertStringNotContainsString('<priority>', $content);
        $this->assertStringNotContainsString('dashboard', $content);
    }

    public function test_animals_sitemap_includes_visible_animals_with_images_and_excludes_hidden(): void
    {
        $available = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->cover()->for($available)->create();
        $booked = Animal::factory()->goat()->booked()->create();
        $sold = Animal::factory()->cow()->sold()->create();
        $unpublished = Animal::factory()->cow()->unpublished()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $trashed = Animal::factory()->cow()->create();
        $trashed->delete();

        $content = $this->get('/sitemaps/animals.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertStringContainsString('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', $content);
        foreach ([$available, $booked, $sold] as $animal) {
            $this->assertStringContainsString('<loc>'.$animal->public_url.'</loc>', $content);
        }
        foreach ([$unpublished, $archived, $trashed] as $animal) {
            $this->assertStringNotContainsString($animal->slug, $content);
        }
        $this->assertStringContainsString('<image:image>', $content);
        $this->assertStringNotContainsString('/q/', $content);
    }

    public function test_animal_lastmod_uses_latest_weight_or_health_change(): void
    {
        $animal = Animal::factory()->cow()->create();
        Animal::query()->whereKey($animal->id)->update(['updated_at' => '2026-01-01 08:00:00']);
        WeightRecord::factory()->for($animal)->create(['updated_at' => '2026-03-05 10:00:00', 'created_at' => '2026-03-05 10:00:00']);
        HealthRecord::factory()->for($animal)->create(['updated_at' => '2026-02-01 10:00:00', 'created_at' => '2026-02-01 10:00:00']);

        $content = $this->get('/sitemaps/animals.xml')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<lastmod>2026-03-05T10:00:00[+-]\d{2}:\d{2}</lastmod>#', $content);
    }

    public function test_sitemap_is_refreshed_when_an_animal_changes(): void
    {
        $this->get('/sitemaps/animals.xml')->assertOk();

        $animal = Animal::factory()->cow()->create();

        $this->assertStringContainsString($animal->public_url, $this->get('/sitemaps/animals.xml')->getContent());

        $animal->update(['is_published' => false]);

        $this->assertStringNotContainsString($animal->public_url, $this->get('/sitemaps/animals.xml')->getContent());
    }

    public function test_unprocessed_photos_are_not_listed_as_images(): void
    {
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->cover()->unprocessed()->for($animal)->create(['path' => 'animals/private-original.jpg']);

        $content = $this->get('/sitemaps/animals.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.$animal->public_url.'</loc>', $content);
        $this->assertStringNotContainsString('<image:image>', $content);
        $this->assertStringNotContainsString('private-original', $content);
    }
}
