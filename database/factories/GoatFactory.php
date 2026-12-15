<?php

namespace Database\Factories;

use App\Enums\GoatEarType;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Goat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goat>
 */
class GoatFactory extends Factory
{
    /**
     * Define the model's default state. Prefer Animal::factory()->goat(), which creates this row.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => fn (): int => $this->animalWithoutDetails(),
            'ear_type' => fake()->optional()->randomElement(GoatEarType::cases()),
            'is_lactating' => false,
        ];
    }

    /**
     * Animal::factory() creates the subtype row itself; drop it so this factory owns the row.
     */
    private function animalWithoutDetails(): int
    {
        $animal = Animal::factory()->state(['species' => Species::Goat])->create();
        Goat::query()->whereKey($animal->id)->delete();

        return $animal->id;
    }
}
