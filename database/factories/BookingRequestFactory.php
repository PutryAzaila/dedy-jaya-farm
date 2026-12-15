<?php

namespace Database\Factories;

use App\Enums\BookingRequestStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Buyer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingRequest>
 */
class BookingRequestFactory extends Factory
{
    /**
     * Default state: a pending public request.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'buyer_id' => Buyer::factory(),
            'message' => fake()->optional()->sentence(),
            'status' => BookingRequestStatus::Pending,
            'handled_by' => null,
            'handled_at' => null,
            'rejection_reason' => null,
            'booking_id' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingRequestStatus::Confirmed,
            'handled_by' => User::factory(),
            'handled_at' => now(),
        ])->afterCreating(function (BookingRequest $request): void {
            $booking = Booking::factory()->create([
                'animal_id' => $request->animal_id,
                'buyer_id' => $request->buyer_id,
            ]);

            $request->update(['booking_id' => $booking->id]);
        });
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingRequestStatus::Rejected,
            'handled_by' => User::factory(),
            'handled_at' => now(),
            'rejection_reason' => 'Ternak sudah dipesan pembeli lain',
        ]);
    }
}
