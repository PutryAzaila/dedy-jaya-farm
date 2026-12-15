<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrTagAssignment>
 */
class QrTagAssignmentFactory extends Factory
{
    /**
     * Default state: an open assignment.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qr_tag_id' => QrTag::factory(),
            'animal_id' => Animal::factory(),
            'assigned_at' => now()->subDays(fake()->numberBetween(1, 90)),
            'released_at' => null,
            'assigned_by' => null,
        ];
    }

    public function released(): static
    {
        return $this->state(fn (): array => ['released_at' => now()]);
    }
}
