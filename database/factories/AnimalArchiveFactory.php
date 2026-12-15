<?php

namespace Database\Factories;

use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Models\Animal;
use App\Models\AnimalArchive;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnimalArchive>
 */
class AnimalArchiveFactory extends Factory
{
    /**
     * Default state: an open (current) archive entry.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'reason' => fake()->randomElement(ArchiveReason::cases()),
            'note' => fake()->optional()->sentence(),
            'previous_status' => AnimalStatus::Available,
            'archived_at' => now()->subDays(fake()->numberBetween(0, 30)),
            'archived_by' => null,
            'restored_at' => null,
            'restored_by' => null,
        ];
    }

    public function restored(): static
    {
        return $this->state(fn (): array => ['restored_at' => now()]);
    }
}
