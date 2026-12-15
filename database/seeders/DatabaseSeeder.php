<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Reference data only. Creates no users: on a fresh production install the setup
 * wizard creates the owner account. Demo data lives in DemoFarmSeeder (local only).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            BreedSeeder::class,
        ]);
    }
}
