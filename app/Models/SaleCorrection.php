<?php

namespace App\Models;

use App\Enums\AnimalStatus;
use App\Policies\SaleCorrectionPolicy;
use Database\Factories\SaleCorrectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit snapshot of a cancelled (corrected) sale.
 *
 * @property int $id
 * @property ?int $sale_id
 * @property int $animal_id
 * @property int $buyer_id
 * @property ?int $booking_id
 * @property int $sale_amount
 * @property Carbon $sold_at
 * @property ?string $sale_note
 * @property string $reason
 * @property AnimalStatus $previous_status
 * @property ?int $corrected_by
 * @property Carbon $corrected_at
 */
#[Fillable([
    'sale_id', 'animal_id', 'buyer_id', 'booking_id', 'sale_amount', 'sold_at', 'sale_note', 'reason',
    'previous_status', 'corrected_by', 'corrected_at',
])]
#[UsePolicy(SaleCorrectionPolicy::class)]
class SaleCorrection extends Model
{
    /** @use HasFactory<SaleCorrectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_amount' => 'integer',
            'sold_at' => 'datetime',
            'previous_status' => AnimalStatus::class,
            'corrected_at' => 'datetime',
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
    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
