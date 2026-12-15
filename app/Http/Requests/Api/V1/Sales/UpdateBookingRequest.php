<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Http\Requests\Api\V1\Sales\Concerns\SalesValidation;
use App\Models\Booking;

/**
 * Change the down payment, deadline (extend / remove) or note of an active booking.
 */
class UpdateBookingRequest extends ApiFormRequest
{
    use SalesValidation;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingsExtend->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'down_payment' => $this->downPaymentRules(required: false),
            'expires_at' => ['sometimes', ...$this->expiryRules(mustNotBePast: $this->changesDeadline())],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->bookingMessages();
    }

    /**
     * @return array{down_payment?: int, expires_at?: ?string, note?: ?string}
     */
    public function changes(): array
    {
        $changes = $this->validated();

        if (array_key_exists('down_payment', $changes)) {
            $changes['down_payment'] = (int) $changes['down_payment'];
        }

        return $changes;
    }

    /**
     * Re-sending the current (possibly already passed) deadline while only changing the DP or note is fine.
     */
    private function changesDeadline(): bool
    {
        $booking = $this->route('booking');
        $current = $booking instanceof Booking ? $booking->expires_at?->toDateString() : null;

        return $this->input('expires_at') !== $current;
    }
}
