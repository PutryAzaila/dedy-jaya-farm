<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Data\Sales\BuyerData;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Http\Requests\Api\V1\Sales\Concerns\SalesValidation;
use App\Services\SettingsService;
use App\Support\WhatsappNumber;
use Illuminate\Auth\Access\Response;

/**
 * Public "Ajukan booking" form (POST booking-requests). Allowed only while booking requests are enabled.
 */
class SubmitBookingRequestRequest extends ApiFormRequest
{
    use SalesValidation;

    public function authorize(SettingsService $settings): Response
    {
        return $settings->isBookingRequestsEnabled()
            ? Response::allow()
            : Response::deny('Booking online sedang ditutup. Silakan hubungi kami lewat WhatsApp.');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'animal_slug' => ['required', 'string', 'max:200'],
            'name' => ['required', 'string', 'max:150'],
            'whatsapp' => $this->whatsappRules(),
            'address' => ['required', 'string', 'max:1000'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'animal_slug.required' => 'Ternak yang ingin dipesan belum dipilih.',
            'animal_slug.max' => 'Ternak ini sudah tidak tersedia.',
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 150 huruf.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.max' => self::INVALID_WHATSAPP,
            'whatsapp.regex' => self::INVALID_WHATSAPP,
            'address.required' => 'Alamat wajib diisi.',
            'address.max' => 'Alamat maksimal 1000 huruf.',
            'message.max' => 'Pesan maksimal 1000 huruf.',
        ];
    }

    public function buyer(): BuyerData
    {
        return new BuyerData(
            name: (string) $this->validated('name'),
            whatsapp: (string) WhatsappNumber::normalize((string) $this->validated('whatsapp')),
            address: $this->validated('address'),
        );
    }
}
