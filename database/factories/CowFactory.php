<?php

namespace Database\Factories;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\Cow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cow>
 */
class CowFactory extends Factory
{
    /**
     * Define the model's default state. Prefer Animal::factory()->cow(), which creates this row.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => fn (): int => $this->animalWithoutDetails(),
            'body_condition_score' => fake()->optional()->numberBetween(1, 5),
            'is_nose_roped' => fake()->boolean(60),
        ];
    }

    /**
     * Animal::factory() creates the subtype row itself; drop it so this factory owns the row.
     */
    private function animalWithoutDetails(): int
    {
        $animal = Animal::factory()->state(['species' => Species::Cow])->create();
        Cow::query()->whereKey($animal->id)->delete();

        return $animal->id;
    }
}
