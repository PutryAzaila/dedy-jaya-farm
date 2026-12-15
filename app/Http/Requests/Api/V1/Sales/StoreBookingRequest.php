<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Data\Sales\BuyerData;
use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Http\Requests\Api\V1\Sales\Concerns\SalesValidation;

/**
 * Book an available animal for a buyer (POST animals/{animal}/bookings).
 */
class StoreBookingRequest extends ApiFormRequest
{
    use SalesValidation;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingsCreate->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->buyerRules(),
            'down_payment' => $this->downPaymentRules(),
            'expires_at' => $this->expiryRules(),
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...$this->buyerMessages(), ...$this->bookingMessages()];
    }

    public function buyer(): BuyerData
    {
        return $this->buyerData();
    }
}
