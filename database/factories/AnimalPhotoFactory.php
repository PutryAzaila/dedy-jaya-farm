<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnimalPhoto>
 */
class AnimalPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->uuid();

        return [
            'animal_id' => Animal::factory(),
            'path' => "animals/{$name}.jpg",
            'variants' => [
                'thumb' => "animals/{$name}-400.webp",
                'card' => "animals/{$name}-800.webp",
                'large' => "animals/{$name}-1600.webp",
                'og' => "animals/{$name}-og.jpg",
            ],
            'caption' => fake()->optional()->sentence(4),
            'sort_order' => 0,
            'is_cover' => false,
        ];
    }

    public function cover(): static
    {
        return $this->state(['is_cover' => true]);
    }

    /**
     * Uploaded but variants not generated yet (image job pending).
     */
    public function unprocessed(): static
    {
        return $this->state(['variants' => null]);
    }
}
