<?php

namespace Database\Factories;

use App\Enums\Species;
use App\Models\Breed;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Breed>
 */
class BreedFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Ras '.Str::title(fake()->unique()->lexify('??????'));

        return [
            'species' => fake()->randomElement(Species::cases()),
            'name' => $name,
            'slug' => Str::slug($name),
            'aliases' => [],
            'sort_order' => 0,
        ];
    }

    public function cow(): static
    {
        return $this->state(['species' => Species::Cow]);
    }

    public function goat(): static
    {
        return $this->state(['species' => Species::Goat]);
    }
}
