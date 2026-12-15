<?php

namespace Database\Factories;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Buyer;
use App\Models\SaleCorrection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleCorrection>
 */
class SaleCorrectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => null,
            'animal_id' => Animal::factory(),
            'buyer_id' => Buyer::factory(),
            'booking_id' => null,
            'sale_amount' => fake()->numberBetween(30, 400) * 100_000,
            'sold_at' => now()->subDays(3),
            'sale_note' => null,
            'reason' => 'Salah input, pembeli belum membayar',
            'previous_status' => AnimalStatus::Available,
            'corrected_by' => null,
            'corrected_at' => now(),
        ];
    }
}
