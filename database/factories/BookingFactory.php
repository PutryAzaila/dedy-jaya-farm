<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Default state: an active booking.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'buyer_id' => Buyer::factory(),
            'down_payment' => fake()->numberBetween(5, 50) * 100_000,
            'booked_at' => now()->subDays(fake()->numberBetween(0, 5)),
            'expires_at' => now()->addDays(config('farm.booking_default_expiry_days'))->toDateString(),
            'cancelled_at' => null,
            'cancel_reason' => null,
            'note' => null,
            'created_by' => null,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'cancelled_at' => now(),
            'cancel_reason' => 'Pembeli membatalkan',
        ]);
    }

    /**
     * Converted into a sale: creates the sales row that references this booking.
     */
    public function converted(): static
    {
        return $this->afterCreating(function (Booking $booking): void {
            Sale::factory()->create([
                'animal_id' => $booking->animal_id,
                'buyer_id' => $booking->buyer_id,
                'booking_id' => $booking->id,
            ]);
        });
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subDays(2)->toDateString()]);
    }
}
