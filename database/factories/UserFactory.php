<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Member of the seeded "Pemilik" role (seeds RBAC if needed).
     */
    public function owner(): static
    {
        return $this->withSystemRole(Role::OWNER_SLUG);
    }

    /**
     * Member of the seeded "Pekerja" role (seeds RBAC if needed).
     */
    public function worker(): static
    {
        return $this->withSystemRole(Role::WORKER_SLUG);
    }

    private function withSystemRole(string $slug): static
    {
        return $this->afterCreating(function (User $user) use ($slug): void {
            $role = Role::query()->where('slug', $slug)->first();

            if ($role === null) {
                app(RbacSeeder::class)->run();
                $role = Role::query()->where('slug', $slug)->sole();
            }

            $user->roles()->syncWithoutDetaching([$role->id]);
            $user->flushPermissionCache();
        });
    }
}
