<?php

namespace App\Services\Public;

use App\Services\SettingsService;
use App\Support\GoogleMapsEmbed;
use App\Support\WhatsappNumber;

/**
 * Content of the /kontak page: every contact channel from the settings plus the visiting and
 * buying guidance and the FAQ (also used for the FAQPage JSON-LD).
 */
class ContactPageService
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @return array{
     *     farmName: string,
     *     farm: array<string, mixed>,
     *     whatsapp: array{number: string, display: string, url: string}|null,
     *     whatsappMessage: string,
     *     phone: array{display: string, href: string}|null,
     *     mapEmbedUrl: ?string,
     *     visitSteps: list<array{title: string, text: string}>,
     *     buySteps: list<array{icon: string, title: string, text: string}>,
     *     faq: list<array{question: string, answer: string}>
     * }
     */
    public function page(): array
    {
        $farm = $this->settings->all();
        $farmName = $this->settings->farmName();
        $message = 'Halo '.$farmName.', saya ingin bertanya tentang ternak dan rencana berkunjung ke peternakan.';
        $number = filled($farm['whatsapp'] ?? null) ? WhatsappNumber::normalize((string) $farm['whatsapp']) : null;
        $phone = trim((string) ($farm['contact_phone'] ?? ''));

        return [
            'farmName' => $farmName,
            'farm' => $farm,
            'whatsapp' => $number === null ? null : [
                'number' => $number,
                'display' => WhatsappNumber::display($number),
                'url' => WhatsappNumber::link($number, $message),
            ],
            'whatsappMessage' => $message,
            'phone' => $phone === '' ? null : ['display' => $phone, 'href' => 'tel:'.preg_replace('/[^\d+]/', '', $phone)],
            'mapEmbedUrl' => GoogleMapsEmbed::url($farm['google_maps_url'] ?? null, $farm['address'] ?? null),
            'visitSteps' => $this->visitSteps($farm),
            'buySteps' => $this->buySteps(),
            'faq' => $this->faq($farmName, (bool) ($farm['booking_requests_enabled'] ?? false)),
        ];
    }

    /**
     * @param  array<string, mixed>  $farm
     * @return list<array{title: string, text: string}>
     */
    private function visitSteps(array $farm): array
    {
        $hours = filled($farm['opening_hours'] ?? null) ? ' Jam kunjung kami: '.$farm['opening_hours'].'.' : '';

        return [
            ['title' => 'Kabari kami dulu', 'text' => 'Kirim pesan WhatsApp sehari sebelumnya supaya ternak yang ingin Anda lihat sudah kami siapkan.'.$hours],
            ['title' => 'Buka petunjuk arah', 'text' => 'Pakai tombol "Petunjuk arah" di halaman ini. Kalau bingung di jalan, telepon atau WhatsApp kami.'],
            ['title' => 'Lihat dan timbang langsung', 'text' => 'Di kandang Anda bisa melihat ternak, mencocokkan nomor tag atau QR, dan menyaksikan penimbangan.'],
            ['title' => 'Pakai alas kaki tertutup', 'text' => 'Area kandang bisa becek. Demi kesehatan ternak, mohon tidak menyentuh ternak tanpa didampingi peternak.'],
        ];
    }

    /**
     * @return list<array{icon: string, title: string, text: string}>
     */
    private function buySteps(): array
    {
        return [
            ['icon' => 'search', 'title' => 'Pilih ternak', 'text' => 'Cari di halaman Sapi atau Kambing. Setiap ternak punya foto, berat terbaru, umur, riwayat kesehatan, dan harga.'],
            ['icon' => 'whatsapp', 'title' => 'Tanya lewat WhatsApp', 'text' => 'Tekan tombol WhatsApp di halaman ternak. Pesannya sudah berisi nama dan nomor tag ternak tersebut.'],
            ['icon' => 'calendar', 'title' => 'Booking dengan uang muka', 'text' => 'Setelah cocok harga, ternak bisa dipesan dengan uang muka supaya tidak dibeli orang lain.'],
            ['icon' => 'check', 'title' => 'Pelunasan & serah terima', 'text' => 'Lunasi saat ternak diambil atau diantar. Riwayat ternak tetap bisa Anda lihat setelah dibeli.'],
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faq(string $farmName, bool $bookingRequestsEnabled): array
    {
        return [
            ['question' => 'Apakah harga masih bisa ditawar?', 'answer' => 'Harga di website adalah harga acuan dan masih bisa dibicarakan lewat WhatsApp atau saat berkunjung.'],
            ['question' => 'Bagaimana cara memesan ternak?', 'answer' => $bookingRequestsEnabled
                ? 'Tekan "Ajukan booking" di halaman ternak atau hubungi kami lewat WhatsApp. Ternak dianggap dipesan setelah uang muka kami terima.'
                : 'Hubungi kami lewat WhatsApp dari halaman ternak yang Anda pilih. Ternak dianggap dipesan setelah uang muka kami terima.'],
            ['question' => 'Apakah bisa diantar?', 'answer' => 'Bisa. Ongkos antar tergantung jarak dan jumlah ternak. Tanyakan ke '.$farmName.' lewat WhatsApp.'],
            ['question' => 'Bagaimana saya tahu ternaknya sehat?', 'answer' => 'Setiap ternak punya riwayat timbang, vaksin, dan perawatan yang dicatat dari kandang dan bisa dilihat di halamannya. Pindai QR di kandang untuk membuka halaman ternak tersebut.'],
            ['question' => 'Apakah ada ternak untuk qurban?', 'answer' => 'Ada. Pilih "Siap qurban" di halaman Sapi atau Kambing untuk melihat ternak yang cukup umur (sapi 2 tahun, kambing 1 tahun).'],
            ['question' => 'Bolehkah datang tanpa janji?', 'answer' => 'Boleh pada jam kunjung, tetapi sebaiknya kabari kami dulu agar peternak ada di tempat dan ternak sudah disiapkan.'],
        ];
    }
}
