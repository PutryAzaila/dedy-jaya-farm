<?php

namespace App\Http\Requests\Api\V1\Sales\Concerns;

use App\Data\Sales\BookingData;
use App\Data\Sales\BuyerData;
use App\Support\WhatsappNumber;
use Closure;

/**
 * Shared buyer / money / deadline rules and Indonesian messages for booking & sale forms.
 */
trait SalesValidation
{
    public const int MAX_AMOUNT = 999_999_999_999;

    public const string INVALID_WHATSAPP = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';

    /**
     * Phone-like characters only, and must normalize to a real number.
     *
     * @return list<mixed>
     */
    protected function whatsappRules(bool $required = true): array
    {
        return [
            'bail',
            $required ? 'required' : 'nullable',
            'string',
            'max:30',
            'regex:/^[0-9+().\s-]{8,30}$/',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (WhatsappNumber::normalize((string) $value) === null) {
                    $fail(self::INVALID_WHATSAPP);
                }
            },
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function buyerRules(bool $required = true): array
    {
        return [
            'buyer_name' => [$required ? 'required' : 'nullable', 'string', 'max:150'],
            'buyer_whatsapp' => $this->whatsappRules($required),
            'buyer_address' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buyerMessages(): array
    {
        return [
            'buyer_name.required' => 'Nama pembeli wajib diisi.',
            'buyer_name.max' => 'Nama pembeli maksimal 150 huruf.',
            'buyer_whatsapp.required' => 'Nomor WhatsApp pembeli wajib diisi.',
            'buyer_whatsapp.max' => self::INVALID_WHATSAPP,
            'buyer_whatsapp.regex' => self::INVALID_WHATSAPP,
            'buyer_address.max' => 'Alamat maksimal 3000 huruf.',
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function downPaymentRules(bool $required = true): array
    {
        return ['bail', $required ? 'required' : 'sometimes', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT];
    }

    /**
     * Deadline as Y-m-d (what a date input sends). $mustNotBePast is false when an unchanged
     * past deadline is re-sent while editing an overdue booking.
     *
     * @return list<mixed>
     */
    protected function expiryRules(bool $mustNotBePast = true): array
    {
        return ['bail', 'nullable', 'date_format:Y-m-d', ...($mustNotBePast ? ['after_or_equal:today'] : [])];
    }

    /**
     * @return array<string, string>
     */
    protected function bookingMessages(): array
    {
        return [
            'down_payment.required' => 'Jumlah DP wajib diisi.',
            'down_payment.integer' => 'Jumlah DP harus berupa angka.',
            'down_payment.min' => 'Jumlah DP minimal Rp 1.',
            'down_payment.max' => 'Jumlah DP terlalu besar.',
            'expires_at.date' => 'Batas waktu booking harus berupa tanggal.',
            'expires_at.date_format' => 'Batas waktu booking harus berupa tanggal.',
            'expires_at.after_or_equal' => 'Batas waktu booking tidak boleh sebelum hari ini.',
            'note.max' => 'Catatan maksimal 1000 huruf.',
        ];
    }

    protected function buyerData(): BuyerData
    {
        return new BuyerData(
            name: (string) $this->validated('buyer_name'),
            whatsapp: (string) WhatsappNumber::normalize((string) $this->validated('buyer_whatsapp')),
            address: $this->validated('buyer_address'),
        );
    }

    /**
     * Booking terms; a missing expires_at means the default deadline, an explicit null means none.
     */
    public function bookingData(): BookingData
    {
        $expiresAt = $this->has('expires_at')
            ? $this->validated('expires_at')
            : today()->addDays((int) config('farm.booking_default_expiry_days', 7))->toDateString();

        return new BookingData(
            downPayment: (int) $this->validated('down_payment'),
            expiresAt: $expiresAt === null ? null : (string) $expiresAt,
            note: $this->validated('note'),
        );
    }
}
