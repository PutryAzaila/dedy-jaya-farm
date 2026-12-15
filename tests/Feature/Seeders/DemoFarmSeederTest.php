<?php

namespace Tests\Feature\Seeders;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoFarmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoFarmSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_demo_users_animals_and_completes_setup(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoFarmSeeder::class);

        $this->assertTrue(User::query()->where('email', 'pemilik@dedyjayafarm.test')->sole()->isOwner());
        $this->assertFalse(User::query()->where('email', 'pekerja@dedyjayafarm.test')->sole()->isOwner());
        $this->assertSame(24, Animal::query()->ofSpecies(Species::Cow)->count());
        $this->assertSame(16, Animal::query()->ofSpecies(Species::Goat)->count());
        $this->assertGreaterThan(0, Animal::query()->withStatus(AnimalStatus::Sold)->count());
        $this->assertGreaterThan(0, Animal::query()->withStatus(AnimalStatus::Booked)->count());
        $this->assertTrue(app(SettingsService::class)->isSetupComplete());
        $this->assertNotNull(app(SettingsService::class)->whatsapp());
    }

    public function test_running_twice_does_not_duplicate_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoFarmSeeder::class);
        $counts = [User::query()->count(), Animal::query()->count()];

        $this->seed(DemoFarmSeeder::class);

        $this->assertSame($counts, [User::query()->count(), Animal::query()->count()]);
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->app->make(DemoFarmSeeder::class)->run();

        $this->assertSame(0, Animal::query()->count());
        $this->assertSame(0, User::query()->count());
    }
}
