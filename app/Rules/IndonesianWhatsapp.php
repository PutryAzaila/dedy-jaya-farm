<?php

namespace App\Rules;

use App\Support\WhatsappNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A WhatsApp number that App\Support\WhatsappNumber can normalise (e.g. 0812-3456-7890 or +62 812…).
 */
class IndonesianWhatsapp implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || WhatsappNumber::normalize((string) $value) === null) {
            $fail('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
        }
    }
}
