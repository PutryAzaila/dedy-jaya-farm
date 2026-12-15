<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\BookingRequestStatus;
use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Booking requests list: ?status=pending (default) | confirmed | rejected
 */
class IndexBookingRequestsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingRequestsView->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(BookingRequestStatus::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.enum' => 'Status permintaan tidak dikenal.'];
    }

    public function status(): BookingRequestStatus
    {
        return BookingRequestStatus::tryFrom((string) $this->validated('status')) ?? BookingRequestStatus::Pending;
    }
}
