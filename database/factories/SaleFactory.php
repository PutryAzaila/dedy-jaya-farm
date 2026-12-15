<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'booking_id' => null,
            'buyer_id' => Buyer::factory(),
            'sale_amount' => fake()->numberBetween(30, 400) * 100_000,
            'sold_at' => now()->subDays(fake()->numberBetween(0, 150)),
            'note' => null,
            'created_by' => null,
        ];
    }

    /**
     * A sale that converted a booking of the same animal and buyer.
     */
    public function fromBooking(): static
    {
        return $this->afterCreating(function (Sale $sale): void {
            $booking = Booking::factory()->create([
                'animal_id' => $sale->animal_id,
                'buyer_id' => $sale->buyer_id,
                'booked_at' => $sale->sold_at->copy()->subDays(3),
            ]);

            $sale->update(['booking_id' => $booking->id]);
        });
    }
}
