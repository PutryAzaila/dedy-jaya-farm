<?php

namespace App\Services\Sales;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use App\Services\SettingsService;
use App\Support\WhatsappNumber;
use Carbon\CarbonInterface;

/**
 * Plain-text receipts the farmer can send to the buyer over WhatsApp (wa.me link with the text).
 */
class ReceiptBuilder
{
    private const array MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @return array{text: string, whatsapp_url: string}
     */
    public function forBooking(Booking $booking): array
    {
        $booking->loadMissing(['animal', 'buyer']);

        $lines = [
            '*Tanda Booking - '.$this->settings->farmName().'*',
            '',
            'Ternak: '.$this->animalLine($booking->animal),
            'Pembeli: '.$booking->buyer->name,
            'DP: '.$this->rupiah($booking->down_payment),
            'Tanggal booking: '.$this->date($booking->booked_at),
        ];

        if ($booking->expires_at !== null) {
            $lines[] = 'Berlaku sampai: '.$this->date($booking->expires_at);
        }

        array_push($lines, '', 'Ternak ini kami simpan untuk Anda. Terima kasih.');

        return $this->receipt($lines, $booking->buyer);
    }

    /**
     * @return array{text: string, whatsapp_url: string}
     */
    public function forSale(Sale $sale): array
    {
        $sale->loadMissing(['animal', 'buyer', 'booking']);

        $lines = [
            '*Bukti Penjualan - '.$this->settings->farmName().'*',
            '',
            'Ternak: '.$this->animalLine($sale->animal),
            'Pembeli: '.$sale->buyer->name,
            'Harga jual: '.$this->rupiah($sale->sale_amount),
        ];

        if ($sale->booking !== null) {
            $lines[] = 'DP sudah dibayar: '.$this->rupiah($sale->booking->down_payment);
            $lines[] = 'Sisa pembayaran: '.$this->rupiah(max(0, $sale->sale_amount - $sale->booking->down_payment));
        }

        $lines[] = 'Tanggal jual: '.$this->date($sale->sold_at);
        array_push($lines, '', 'Terima kasih sudah membeli di '.$this->settings->farmName().'.');

        return $this->receipt($lines, $sale->buyer);
    }

    /**
     * @param  list<string>  $lines
     * @return array{text: string, whatsapp_url: string}
     */
    private function receipt(array $lines, Buyer $buyer): array
    {
        $text = implode("\n", $lines);

        return [
            'text' => $text,
            'whatsapp_url' => WhatsappNumber::link($buyer->whatsapp, $text),
        ];
    }

    private function animalLine(Animal $animal): string
    {
        $label = $animal->name
            ? $animal->species->label().' '.$animal->name.' ('.$animal->tag_number.')'
            : $animal->species->label().' '.$animal->tag_number;

        return $label;
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function date(CarbonInterface $date): string
    {
        return $date->day.' '.self::MONTHS[$date->month - 1].' '.$date->year;
    }
}
