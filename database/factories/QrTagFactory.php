<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrTag>
 */
class QrTagFactory extends Factory
{
    /**
     * Default state: a free (unassigned) tag.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'Q'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 3, '0', STR_PAD_LEFT),
            'label_note' => null,
        ];
    }

    /**
     * Assigned to an available animal (creates the open assignment row).
     */
    public function assigned(?Animal $animal = null): static
    {
        return $this->afterCreating(function (QrTag $tag) use ($animal): void {
            QrTagAssignment::factory()->create([
                'qr_tag_id' => $tag->id,
                'animal_id' => $animal?->id ?? Animal::factory()->available(),
                'assigned_at' => now(),
            ]);
        });
    }
}
