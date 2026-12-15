<?php

namespace Tests\Unit\Services\Seo;

use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\Species;
use App\Models\Animal;
use App\Repositories\Contracts\PublicCatalogRepository;
use App\Services\Seo\LlmsTxtService;
use App\Services\Seo\SeoCache;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class LlmsTxtServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    /**
     * @param  list<Animal>  $animals
     */
    private function service(array $animals): LlmsTxtService
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldReceive('all')->andReturn(['address' => 'Sleman', 'whatsapp' => null, 'opening_hours' => 'Setiap hari 08.00-17.00']);
        $settings->shouldReceive('farmName')->andReturn('Dedy Jaya Farm');
        $settings->shouldReceive('whatsapp')->andReturn(null);
        $settings->shouldReceive('publicUrl')->andReturn('https://dedyjaya.id');
        $settings->shouldReceive('get')->andReturn(null);

        $catalog = Mockery::mock(PublicCatalogRepository::class);
        $catalog->shouldReceive('llmsAnimals')->andReturn(new Collection($animals));

        return new LlmsTxtService($catalog, $settings, new SeoCache($settings));
    }

    private function animal(Species $species, string $name, AnimalStatus $status = AnimalStatus::Available): Animal
    {
        return (new Animal)->forceFill([
            'species' => $species, 'gender' => Gender::Female, 'status' => $status, 'slug' => 'a-'.strtolower($name),
            'tag_number' => 'T-'.$name, 'name' => $name, 'price_min' => null, 'price_max' => null,
        ])->setRelation('breed', null)->setRelation('latestWeightRecord', null)
            ->setRelation('weightRecords', new Collection)->setRelation('healthRecords', new Collection);
    }

    public function test_summary_is_markdown_with_a_section_per_species_and_a_pages_index(): void
    {
        $text = $this->service([
            $this->animal(Species::Goat, 'Kribo'),
            $this->animal(Species::Cow, 'Jumbo', AnimalStatus::Booked),
        ])->summary();

        $this->assertStringContainsString('## Kambing tersedia', $text);
        $this->assertStringContainsString('## Sapi tersedia', $text);
        $this->assertStringContainsString('- [Kribo]('.url('/kambing/a-kribo').')', $text);
        $this->assertStringContainsString('Sudah dipesan', $text);
        $this->assertStringContainsString('nomor T-Jumbo', $text);
        $this->assertStringContainsString('## Halaman', $text);
        foreach (['/' => 'Beranda', '/sapi' => 'Sapi', '/kambing' => 'Kambing', '/kontak' => 'Kontak & lokasi', '/terjual' => 'Sudah terjual'] as $path => $label) {
            $this->assertStringContainsString('- ['.$label.']('.url($path).'): ', $text);
        }

        $this->assertStringNotContainsString(url('/katalog'), $text);
        $this->assertStringNotContainsString(url('/cari'), $text);
        $this->assertStringContainsString('('.url('/llms-full.txt').')', $text);
    }

    public function test_full_version_describes_every_public_page_in_its_own_section(): void
    {
        $text = $this->service([])->full();

        $this->assertStringContainsString('## Halaman', $text);

        foreach (['/', '/sapi', '/kambing', '/kontak', '/terjual'] as $path) {
            $this->assertStringContainsString('('.url($path).')', $text);
        }

        $this->assertStringContainsString('### [Kontak & lokasi]('.url('/kontak').')', $text);
        $this->assertStringContainsString('Siap qurban', $text);
    }

    public function test_header_describes_the_farm_with_location_and_opening_hours(): void
    {
        $text = $this->service([])->summary();

        $this->assertStringStartsWith("# Dedy Jaya Farm\n\n> Dedy Jaya Farm adalah peternakan sapi dan kambing perseorangan di Sleman.", $text);
        $this->assertStringContainsString('Jam kunjung: Setiap hari 08.00-17.00.', $text);
        $this->assertStringContainsString('Hubungi kami lewat kontak yang tertera di website.', $text);
    }

    public function test_square_brackets_in_names_cannot_break_markdown_links(): void
    {
        $text = $this->service([$this->animal(Species::Goat, 'Si [Hitam]')])->summary();

        $this->assertStringContainsString('- [Si (Hitam)](', $text);
    }

    public function test_empty_species_get_a_placeholder_line(): void
    {
        $text = $this->service([])->summary();

        $this->assertStringContainsString('- Belum ada kambing yang tersedia saat ini.', $text);
        $this->assertStringContainsString('- Belum ada sapi yang tersedia saat ini.', $text);
    }

    public function test_full_version_adds_per_animal_sections_with_empty_history_placeholders(): void
    {
        $text = $this->service([$this->animal(Species::Goat, 'Kribo')])->full();

        $this->assertStringContainsString('### Kribo', $text);
        $this->assertStringContainsString('Riwayat timbang:', $text);
        $this->assertStringContainsString('- Belum ada catatan timbang.', $text);
        $this->assertStringContainsString('- Belum ada catatan kesehatan.', $text);
        $this->assertStringContainsString('Belum ada sapi yang tersedia saat ini.', $text);
    }
}
