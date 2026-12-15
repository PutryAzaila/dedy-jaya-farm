<?php

namespace Database\Factories;

use App\Enums\AnimalStatus;
use App\Enums\ArchiveReason;
use App\Enums\Gender;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\AnimalArchive;
use App\Models\Booking;
use App\Models\Breed;
use App\Models\Cow;
use App\Models\Goat;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Models\Sale;
use App\Models\WeightRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $species = fake()->randomElement(Species::cases());

        return [
            'species' => $species,
            'tag_number' => fn (array $attributes): string => ($attributes['species'] === Species::Cow ? 'DJF-' : 'DJK-')
                .fake()->unique()->numberBetween(1000, 999999),
            'name' => fake()->optional(0.7)->randomElement([
                'Jumbo', 'Bima', 'Gatot', 'Raja', 'Bento', 'Mamat', 'Kliwon', 'Sapto', 'Bagas', 'Joko',
                'Panjul', 'Dodi', 'Gembul', 'Slamet', 'Togar', 'Bejo', 'Bolang', 'Satria',
            ]),
            'breed_id' => fn (array $attributes): int => $this->breedIdFor($attributes['species']),
            'gender' => fake()->randomElement(Gender::cases()),
            'birth_date' => fake()->dateTimeBetween('-4 years', '-6 months')->format('Y-m-d'),
            'birth_date_is_estimate' => fake()->boolean(30),
            'arrived_at' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'coat_color' => fake()->randomElement(['Putih', 'Cokelat', 'Hitam', 'Belang', 'Merah bata', 'Abu-abu']),
            'price_min' => null,
            'price_max' => null,
            'description' => fake()->optional()->sentence(12),
            'status' => AnimalStatus::Available,
            'is_published' => true,
            'qurban_override' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Animal $animal): void {
            $subtype = $animal->species === Species::Cow ? Cow::class : Goat::class;

            if (! $subtype::query()->whereKey($animal->id)->exists()) {
                $subtype::factory()->create(['animal_id' => $animal->id]);
            }
        });
    }

    public function cow(): static
    {
        return $this->state(fn (): array => [
            'species' => Species::Cow,
            'price_min' => fake()->numberBetween(18, 40) * 1_000_000,
            'price_max' => fn (array $attributes): int => $attributes['price_min'] + 5_000_000,
        ]);
    }

    public function goat(): static
    {
        return $this->state(fn (): array => [
            'species' => Species::Goat,
            'price_min' => fake()->numberBetween(25, 60) * 100_000,
            'price_max' => fn (array $attributes): int => $attributes['price_min'] + 500_000,
        ]);
    }

    public function available(): static
    {
        return $this->state(['status' => AnimalStatus::Available]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }

    /**
     * Booked with an active booking row.
     */
    public function booked(): static
    {
        return $this->state(['status' => AnimalStatus::Booked])
            ->afterCreating(function (Animal $animal): void {
                Booking::factory()->for($animal)->create();
            });
    }

    /**
     * Sold with a sale row (and its tag released, if any was attached by a later state).
     */
    public function sold(): static
    {
        return $this->state(['status' => AnimalStatus::Sold])
            ->afterCreating(function (Animal $animal): void {
                Sale::factory()->for($animal)->create();
            });
    }

    /**
     * Archived with an open archive entry.
     */
    public function archived(ArchiveReason $reason = ArchiveReason::Died): static
    {
        return $this->state(['status' => AnimalStatus::Archived])
            ->afterCreating(function (Animal $animal) use ($reason): void {
                AnimalArchive::factory()->for($animal)->create(['reason' => $reason]);
            });
    }

    /**
     * Attach a QR tag with an open assignment.
     */
    public function withTag(?string $code = null): static
    {
        return $this->afterCreating(function (Animal $animal) use ($code): void {
            $tag = QrTag::factory()->create(array_filter(['code' => $code]));

            QrTagAssignment::factory()->create([
                'qr_tag_id' => $tag->id,
                'animal_id' => $animal->id,
                'assigned_at' => now(),
            ]);
        });
    }

    /**
     * Add $count weighing records, one month apart, ending today, gaining weight.
     */
    public function withWeights(int $count = 3): static
    {
        return $this->afterCreating(function (Animal $animal) use ($count): void {
            $weight = $animal->species === Species::Cow
                ? fake()->numberBetween(250, 450)
                : fake()->numberBetween(18, 35);
            $gain = $animal->species === Species::Cow ? 18 : 2;

            for ($i = $count - 1; $i >= 0; $i--) {
                WeightRecord::factory()->for($animal)->create([
                    'weighed_at' => now()->subMonths($i)->toDateString(),
                    'weight_kg' => $weight,
                ]);

                $weight += $gain + fake()->numberBetween(0, $gain);
            }
        });
    }

    private function breedIdFor(Species $species): int
    {
        return Breed::query()->where('species', $species->value)->inRandomOrder()->value('id')
            ?? Breed::factory()->create(['species' => $species])->id;
    }
}
