<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Data\Sales\SaleData;
use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Http\Requests\Api\V1\Sales\Concerns\SalesValidation;
use App\Models\Animal;
use Illuminate\Support\Carbon;

/**
 * Mark an animal sold (POST animals/{animal}/sale). Buyer fields are optional when the
 * animal has an active booking (the booking's buyer is used), required otherwise.
 */
class StoreSaleRequest extends ApiFormRequest
{
    use SalesValidation;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::SalesCreate->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->buyerRules($this->requiresBuyer()),
            'sale_amount' => ['bail', 'required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT],
            'sold_at' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->buyerMessages(),
            'sale_amount.required' => 'Harga jual wajib diisi.',
            'sale_amount.integer' => 'Harga jual harus berupa angka.',
            'sale_amount.min' => 'Harga jual minimal Rp 1.',
            'sale_amount.max' => 'Harga jual terlalu besar.',
            'sold_at.date_format' => 'Tanggal jual harus berupa tanggal.',
            'sold_at.before_or_equal' => 'Tanggal jual tidak boleh setelah hari ini.',
            'note.max' => 'Catatan maksimal 1000 huruf.',
        ];
    }

    public function saleData(): SaleData
    {
        $date = $this->validated('sold_at');
        $soldAt = $date === null || Carbon::parse($date)->isToday()
            ? now()
            : Carbon::parse($date)->setTimeFrom(now());

        return new SaleData(
            saleAmount: (int) $this->validated('sale_amount'),
            soldAt: $soldAt,
            buyer: $this->filled('buyer_whatsapp') ? $this->buyerData() : null,
            note: $this->validated('note'),
        );
    }

    private function requiresBuyer(): bool
    {
        if ($this->filled('buyer_name') || $this->filled('buyer_whatsapp')) {
            return true;
        }

        $animal = $this->route('animal');

        return ! ($animal instanceof Animal && $animal->activeBooking()->exists());
    }
}
