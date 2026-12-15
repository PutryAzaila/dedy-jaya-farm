<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Default state: a custom (non-system) role without permissions.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Peran '.Str::title(fake()->unique()->lexify('?????'));

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => fake()->optional()->sentence(),
            'is_system' => false,
            'is_owner' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(['is_system' => true]);
    }

    public function owner(): static
    {
        return $this->state(['is_system' => true, 'is_owner' => true]);
    }
}
