<?php

namespace App\Services\Seo;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Repositories\Contracts\PublicCatalogRepository;
use App\Services\SettingsService;
use App\Support\WhatsappNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * /llms.txt (llmstxt.org Markdown summary of the farm and its catalog) and
 * /llms-full.txt (adds each animal's weight and public health timeline).
 */
class LlmsTxtService
{
    public function __construct(
        private readonly PublicCatalogRepository $catalog,
        private readonly SettingsService $settings,
        private readonly SeoCache $cache,
    ) {}

    public function summary(): string
    {
        return Cache::flexible($this->cache->key(SeoCache::LLMS), SeoCache::TTL, function (): string {
            $animals = $this->catalog->llmsAnimals();
            $text = $this->header();

            foreach ([Species::Goat, Species::Cow] as $species) {
                $text .= "\n## ".$species->label()." tersedia\n\n";
                $text .= $this->lines($animals->filter(fn (Animal $animal): bool => $animal->species === $species), $species);
            }

            return $text.$this->pagesSection();
        });
    }

    public function full(): string
    {
        return Cache::flexible($this->cache->key(SeoCache::LLMS_FULL), SeoCache::TTL, function (): string {
            $animals = $this->catalog->llmsAnimals(withTimeline: true);
            $text = $this->header();

            foreach ([Species::Goat, Species::Cow] as $species) {
                $text .= "\n## ".$species->label()." tersedia\n";
                $group = $animals->filter(fn (Animal $animal): bool => $animal->species === $species);

                if ($group->isEmpty()) {
                    $text .= "\nBelum ada ".strtolower($species->label())." yang tersedia saat ini.\n";
                }

                foreach ($group as $animal) {
                    $text .= $this->animalSection($animal);
                }
            }

            return $text.$this->pagesSection();
        });
    }

    private function header(): string
    {
        $settings = $this->settings->all();
        $farm = $this->settings->farmName();
        $place = $settings['address'] ? ' di '.$settings['address'] : '';
        $whatsapp = $settings['whatsapp'] ? WhatsappNumber::normalize((string) $settings['whatsapp']) : null;

        $text = '# '.$farm."\n\n";
        $text .= '> '.$farm.' adalah peternakan sapi dan kambing perseorangan'.$place.'. '
            .'Setiap ternak punya halaman sendiri berisi foto, berat terbaru, umur, riwayat kesehatan, dan harga. '
            .'Pembeli memilih ternak di website atau memindai QR di kandang, lalu menghubungi peternak lewat WhatsApp untuk booking (bisa dengan uang muka) dan pembelian.'."\n\n";

        $contact = $whatsapp
            ? 'Hubungi kami lewat WhatsApp '.WhatsappNumber::display($whatsapp).' ('.WhatsappNumber::link($whatsapp).').'
            : 'Hubungi kami lewat kontak yang tertera di website.';

        $text .= $contact.' Semua harga dalam Rupiah (IDR) dan masih bisa dibicarakan. '
            .'Arti status: "Tersedia" = bisa dibeli; "Sudah dipesan" = sedang di-booking pembeli lain; "Sudah terjual" = sudah dibeli.';

        if ($settings['opening_hours']) {
            $text .= ' Jam kunjung: '.$settings['opening_hours'].'.';
        }

        return $text."\n";
    }

    /**
     * @param  Collection<int, Animal>  $animals
     */
    private function lines(Collection $animals, Species $species): string
    {
        if ($animals->isEmpty()) {
            return '- Belum ada '.strtolower($species->label())." yang tersedia saat ini.\n";
        }

        return $animals->map(fn (Animal $animal): string => '- ['.$this->escape($animal->display_name).']('.$animal->public_url.'): '.$this->facts($animal))
            ->implode("\n")."\n";
    }

    private function facts(Animal $animal): string
    {
        $latest = $animal->latestWeightRecord;

        return implode(', ', array_filter([
            $animal->breed?->name,
            strtolower($animal->gender->label()),
            $animal->age_label ? strtolower($animal->age_label) : null,
            $latest ? $this->kg((float) $latest->weight_kg).' ('.$latest->weighed_at->toDateString().')' : null,
            $animal->price_range_label,
            $animal->status->value === 'booked' ? 'Sudah dipesan' : 'Tersedia',
            $animal->is_qurban_eligible ? 'siap qurban' : null,
            'nomor '.$animal->tag_number,
        ]));
    }

    private function animalSection(Animal $animal): string
    {
        $text = "\n### ".$this->escape($animal->display_name)."\n\n";
        $text .= '- Halaman: '.$animal->public_url."\n";
        $text .= '- Ringkasan: '.$this->facts($animal)."\n";

        if ($animal->description) {
            $text .= '- Keterangan: '.str_replace("\n", ' ', $animal->description)."\n";
        }

        $weights = $animal->weightRecords;
        $text .= "\nRiwayat timbang:\n";
        $text .= $weights->isEmpty()
            ? "- Belum ada catatan timbang.\n"
            : $weights->map(fn (WeightRecord $record): string => '- '.$record->weighed_at->toDateString().': '.$this->kg((float) $record->weight_kg))->implode("\n")."\n";

        $health = $animal->healthRecords;
        $text .= "\nRiwayat & jadwal kesehatan:\n";
        $text .= $health->isEmpty()
            ? "- Belum ada catatan kesehatan.\n"
            : $health->map(fn (HealthRecord $record): string => $record->performed_at !== null
                ? '- '.$record->performed_at->toDateString().': '.$record->title.' ('.$record->category->label().')'
                : '- Dijadwalkan '.$record->scheduled_for?->toDateString().': '.$record->title.' ('.$record->category->label().')')
                ->implode("\n")."\n";

        return $text;
    }

    private function pagesSection(): string
    {
        $pages = [
            ['Beranda', '/', 'profil peternakan, cara membeli, dan kontak'],
            ['Katalog sapi & kambing', '/katalog', 'semua ternak yang bisa dibeli'],
            ['Sapi', '/sapi', 'katalog sapi dengan filter ras, berat, harga, dan qurban'],
            ['Kambing', '/kambing', 'katalog kambing dengan filter ras, berat, harga, dan qurban'],
            ['Sudah terjual', '/terjual', 'galeri ternak yang sudah dibeli'],
            ['Cari ternak', '/cari', 'pencarian bebas, misalnya "sapi limosin 25 juta"'],
        ];

        $text = "\n## Halaman\n\n";

        foreach ($pages as [$label, $path, $about]) {
            $text .= '- ['.$label.']('.url($path).'): '.$about."\n";
        }

        return $text."\n## Optional\n\n- [Versi lengkap dengan riwayat timbang & kesehatan](".url('/llms-full.txt')."): data per ternak\n";
    }

    private function kg(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',').' kg';
    }

    private function escape(string $value): string
    {
        return str_replace(['[', ']'], ['(', ')'], $value);
    }
}
