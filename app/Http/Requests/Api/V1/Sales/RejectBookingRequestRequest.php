<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use Illuminate\Foundation\Http\FormRequest;

class RejectBookingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingRequestsReject->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.max' => 'Alasan maksimal 255 huruf.',
        ];
    }
}
