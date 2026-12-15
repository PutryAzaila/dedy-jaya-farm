<?php

namespace Database\Factories;

use App\Enums\HealthCategory;
use App\Models\Animal;
use App\Models\HealthRecord;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthRecord>
 */
class HealthRecordFactory extends Factory
{
    /**
     * Default state: a past record that was performed (history entry).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(HealthCategory::cases());

        return [
            'animal_id' => Animal::factory(),
            'category' => $category,
            'title' => match ($category) {
                HealthCategory::Illness => 'Pemeriksaan nafsu makan',
                HealthCategory::Vaccination => fake()->randomElement(['Vaksin PMK', 'Vaksin LSD', 'Vaksin SE']),
                HealthCategory::Medication => 'Pengobatan luka ringan',
                HealthCategory::Care => fake()->randomElement(['Potong kuku', 'Mandi & sikat', 'Cukur bulu']),
                HealthCategory::Deworming => 'Pemberian obat cacing',
                HealthCategory::Vitamin => 'Suntik vitamin B kompleks',
            },
            'description' => fake()->optional()->sentence(),
            'scheduled_for' => null,
            'performed_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'skipped_at' => null,
            'skip_reason' => null,
            'product_or_dose' => fake()->optional()->randomElement(['2 ml', '5 ml IM', '1 tablet', '10 ml oral']),
            'vet_name' => fake()->optional()->randomElement(['drh. Sari', 'drh. Budi', 'Mantri Hewan Desa']),
            'cost' => fake()->optional()->numberBetween(2, 30) * 10_000,
            'is_public' => true,
            'youtube_url' => null,
            'created_by' => null,
        ];
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'scheduled_for' => null,
            'performed_at' => now()->subDays(fake()->numberBetween(1, 60))->toDateString(),
            'skipped_at' => null,
        ]);
    }

    /**
     * An open task scheduled for the given date (default: two weeks ahead).
     */
    public function scheduled(CarbonInterface|string|null $date = null): static
    {
        return $this->state(fn (): array => [
            'scheduled_for' => $date instanceof CarbonInterface
                ? $date->toDateString()
                : ($date ?? now()->addDays(14)->toDateString()),
            'performed_at' => null,
            'skipped_at' => null,
            'cost' => null,
        ]);
    }

    public function overdue(): static
    {
        return $this->scheduled(now()->subDays(fake()->numberBetween(1, 10)));
    }

    public function skipped(): static
    {
        return $this->state(fn (): array => [
            'scheduled_for' => now()->subDays(5)->toDateString(),
            'performed_at' => null,
            'skipped_at' => now()->subDays(4),
            'skip_reason' => 'Ternak sedang sakit, ditunda',
        ]);
    }

    public function private(): static
    {
        return $this->state(['is_public' => false]);
    }

    public function vaccination(): static
    {
        return $this->state(['category' => HealthCategory::Vaccination, 'title' => 'Vaksin PMK']);
    }
}
