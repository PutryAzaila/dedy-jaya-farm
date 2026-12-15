<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\WeightRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeightRecord>
 */
class WeightRecordFactory extends Factory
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
            'weighed_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'weight_kg' => fake()->randomFloat(2, 20, 600),
            'note' => fake()->optional(0.3)->sentence(),
            'photo_path' => null,
            'youtube_url' => null,
            'created_by' => null,
        ];
    }

    public function withVideo(): static
    {
        return $this->state(['youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    }
}
