<?php

namespace App\Models;

use App\Enums\BookingRequestStatus;
use App\Policies\BookingRequestPolicy;
use Database\Factories\BookingRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $animal_id
 * @property int $buyer_id
 * @property ?string $message
 * @property BookingRequestStatus $status
 * @property ?int $handled_by
 * @property ?Carbon $handled_at
 * @property ?string $rejection_reason
 * @property ?int $booking_id
 */
#[Fillable([
    'animal_id', 'buyer_id', 'message', 'status', 'handled_by', 'handled_at', 'rejection_reason', 'booking_id',
])]
#[UsePolicy(BookingRequestPolicy::class)]
class BookingRequest extends Model
{
    /** @use HasFactory<BookingRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingRequestStatus::class,
            'handled_at' => 'datetime',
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
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', BookingRequestStatus::Pending->value);
    }
}
