<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Http\Requests\Api\V1\Sales\Concerns\SalesValidation;

/**
 * Confirm a public request into a booking once the down payment is received.
 */
class ConfirmBookingRequestRequest extends ApiFormRequest
{
    use SalesValidation;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingRequestsConfirm->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
        return $this->bookingMessages();
    }
}
