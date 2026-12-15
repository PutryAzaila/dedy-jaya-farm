<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * Define the model's default state. Real permissions come from RbacSeeder (PermissionKey).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'test.'.fake()->unique()->lexify('??????'),
            'name' => fake()->words(3, true),
            'group' => 'Uji',
        ];
    }
}
