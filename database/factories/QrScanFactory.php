<?php

namespace Database\Factories;

use App\Models\QrScan;
use App\Models\QrTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrScan>
 */
class QrScanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qr_tag_id' => QrTag::factory(),
            'animal_id' => null,
            'scanned_at' => now()->subMinutes(fake()->numberBetween(0, 60 * 24 * 30)),
        ];
    }
}
