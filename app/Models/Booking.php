<?php

namespace App\Models;

use App\Policies\BookingPolicy;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A booking with down payment. Converted = a sale references it (sales.booking_id);
 * active = not cancelled and not converted. Conversion is derived, never stored.
 * An expired booking (past expires_at) stays active: it is only flagged, never auto-cancelled.
 *
 * @property int $id
 * @property int $animal_id
 * @property int $buyer_id
 * @property int $down_payment
 * @property Carbon $booked_at
 * @property ?Carbon $expires_at
 * @property ?Carbon $cancelled_at
 * @property ?string $cancel_reason
 * @property ?string $note
 * @property ?int $created_by
 */
#[Fillable([
    'animal_id', 'buyer_id', 'down_payment', 'booked_at', 'expires_at', 'cancelled_at', 'cancel_reason',
    'note', 'created_by',
])]
#[UsePolicy(BookingPolicy::class)]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'down_payment' => 'integer',
            'booked_at' => 'datetime',
            'expires_at' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Buyer, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<Sale, $this>
     */
    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    /**
     * @return HasOne<BookingRequest, $this>
     */
    public function bookingRequest(): HasOne
    {
        return $this->hasOne(BookingRequest::class);
    }

    public function isActive(): bool
    {
        return $this->cancelled_at === null && ! $this->isConverted();
    }

    /**
     * Whether a sale was recorded from this booking (uses the loaded `sale` relation when present).
     */
    public function isConverted(): bool
    {
        return $this->relationLoaded('sale') ? $this->sale !== null : $this->sale()->exists();
    }

    /**
     * Whether the agreed expiry date has passed (the booking itself stays active).
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->copy()->endOfDay()->isPast();
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('cancelled_at')->whereDoesntHave('sale');
    }

    /**
     * Bookings that were turned into a sale.
     */
    #[Scope]
    protected function converted(Builder $query): void
    {
        $query->whereHas('sale');
    }
}
