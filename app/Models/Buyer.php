<?php

namespace App\Models;

use App\Support\WhatsappNumber;
use Database\Factories\BuyerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A buyer (never exposed publicly). Identified by the normalized WhatsApp number.
 *
 * @property int $id
 * @property string $name
 * @property string $whatsapp
 * @property ?string $address
 * @property-read string $whatsapp_display
 */
#[Fillable(['name', 'whatsapp', 'address'])]
class Buyer extends Model
{
    /** @use HasFactory<BuyerFactory> */
    use HasFactory;

    /**
     * Stores the number as international digits; unparsable input is kept as digits only
     * (FormRequests are expected to reject it before it reaches the model).
     *
     * @return Attribute<string, string>
     */
    protected function whatsapp(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => WhatsappNumber::normalize($value) ?? (preg_replace('/\D+/', '', $value) ?? ''),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function whatsappDisplay(): Attribute
    {
        return Attribute::get(fn (): string => WhatsappNumber::display($this->whatsapp));
    }

    #[Scope]
    protected function whereWhatsapp(Builder $query, string $number): void
    {
        $query->where('whatsapp', WhatsappNumber::normalize($number) ?? $number);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<BookingRequest, $this>
     */
    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
