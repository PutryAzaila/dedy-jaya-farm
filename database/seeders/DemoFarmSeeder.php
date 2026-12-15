<?php

namespace Database\Seeders;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Models\HealthRecord;
use App\Models\QrTag;
use App\Models\Role;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Realistic demo farm for local development: settings, demo staff, 24 cows and 16 goats
 * with weights, health history and schedules, bookings, sales and QR tags.
 * Idempotent (keyed by email / tag number / QR code) and refuses to run outside local/testing.
 *
 * Demo logins: pemilik@dedyjayafarm.test and pekerja@dedyjayafarm.test, password "DedyJayaDemo!2026".
 */
class DemoFarmSeeder extends Seeder
{
    public const string DEMO_PASSWORD = 'DedyJayaDemo!2026';

    private const int COW_COUNT = 24;

    private const int GOAT_COUNT = 16;

    public function __construct(private readonly SettingsService $settings) {}

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoFarmSeeder hanya untuk lingkungan lokal. Dilewati.');

            return;
        }

        $this->call(DatabaseSeeder::class);

        DB::transaction(function (): void {
            $this->seedSettings();
            $owner = $this->seedUsers();
            $this->seedAnimals(Species::Cow, self::COW_COUNT, 'DJF-', 1001, $owner);
            $this->seedAnimals(Species::Goat, self::GOAT_COUNT, 'DJK-', 2001, $owner);
            $this->seedFreeTags();
            $this->seedBookingRequests();
        });

        $this->settings->markSetupComplete();
    }

    private function seedSettings(): void
    {
        $this->settings->set([
            'farm_name' => 'Dedy Jaya Farm',
            'public_url' => config('app.url'),
            'whatsapp' => '081234567890',
            'address' => 'Dusun Sukamaju RT 02/RW 05, Kec. Sukorejo, Kab. Pasuruan, Jawa Timur',
            'opening_hours' => 'Setiap hari 07.00–17.00 WIB',
            'about_title' => 'Peternakan keluarga sejak 2010',
            'about_description' => 'Kami merawat sapi dan kambing dengan pakan hijauan segar, vaksin teratur, dan pencatatan berat setiap bulan.',
            'booking_requests_enabled' => true,
        ]);
    }

    private function seedUsers(): User
    {
        $owner = User::query()->updateOrCreate(
            ['email' => 'pemilik@dedyjayafarm.test'],
            ['name' => 'Pak Dedy', 'phone' => '6281234567890', 'password' => self::DEMO_PASSWORD, 'is_active' => true],
        );
        $owner->roles()->syncWithoutDetaching([Role::query()->where('slug', Role::OWNER_SLUG)->sole()->id]);

        $worker = User::query()->updateOrCreate(
            ['email' => 'pekerja@dedyjayafarm.test'],
            ['name' => 'Mas Joko', 'phone' => '6281298765432', 'password' => self::DEMO_PASSWORD, 'is_active' => true],
        );
        $worker->roles()->syncWithoutDetaching([Role::query()->where('slug', Role::WORKER_SLUG)->sole()->id]);

        return $owner;
    }

    private function seedAnimals(Species $species, int $count, string $prefix, int $firstNumber, User $owner): void
    {
        for ($i = 0; $i < $count; $i++) {
            $tagNumber = $prefix.($firstNumber + $i);

            if (Animal::withTrashed()->where('tag_number', $tagNumber)->exists()) {
                continue;
            }

            $status = $this->statusFor($i, $count);
            $factory = Animal::factory()
                ->{$species === Species::Cow ? 'cow' : 'goat'}()
                ->withWeights(4)
                ->state(['tag_number' => $tagNumber, 'arrived_at' => now()->subMonths(5)->subDays($i)->toDateString()]);

            $factory = match ($status) {
                AnimalStatus::Booked => $factory->booked(),
                AnimalStatus::Sold => $factory->sold(),
                AnimalStatus::Archived => $factory->archived(),
                AnimalStatus::Available => $factory->available(),
            };

            if ($status === AnimalStatus::Available || $status === AnimalStatus::Booked) {
                $factory = $factory->withTag($this->qrCode($species, $i));
            }

            $animal = $factory->create();

            HealthRecord::factory()->for($animal)->vaccination()->done()->create(['created_by' => $owner->id]);
            HealthRecord::factory()->for($animal)->done()->create(['created_by' => $owner->id]);

            if ($status->isListedInCatalog()) {
                HealthRecord::factory()->for($animal)->scheduled(now()->addDays(($i % 6) * 4 - 3))->create();
            }
        }
    }

    /**
     * Roughly: 60% available, 15% booked, 20% sold, the last one archived.
     */
    private function statusFor(int $index, int $count): AnimalStatus
    {
        $position = $index / $count;

        return match (true) {
            $index === $count - 1 => AnimalStatus::Archived,
            $position < 0.6 => AnimalStatus::Available,
            $position < 0.75 => AnimalStatus::Booked,
            default => AnimalStatus::Sold,
        };
    }

    private function qrCode(Species $species, int $index): string
    {
        $offset = $species === Species::Cow ? 1 : 101;

        return 'Q'.str_pad((string) ($offset + $index), 3, '0', STR_PAD_LEFT);
    }

    private function seedFreeTags(): void
    {
        foreach (range(201, 205) as $number) {
            QrTag::query()->firstOrCreate(['code' => 'Q'.$number]);
        }
    }

    private function seedBookingRequests(): void
    {
        if (BookingRequest::query()->exists()) {
            return;
        }

        Animal::query()
            ->withStatus(AnimalStatus::Available)
            ->orderBy('id')
            ->limit(2)
            ->get()
            ->each(fn (Animal $animal) => BookingRequest::factory()->for($animal)->create([
                'message' => 'Assalamualaikum, apakah masih tersedia untuk qurban?',
            ]));
    }
}
