<?php

namespace Database\Seeders;

use App\Enums\Species;
use App\Models\Breed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Idempotent breed catalogue with common spellings/abbreviations used by search.
 */
class BreedSeeder extends Seeder
{
    /**
     * @var array<string, list<array{name: string, aliases: list<string>}>>
     */
    private const array BREEDS = [
        'cow' => [
            ['name' => 'Limousin', 'aliases' => ['limo', 'limosin', 'limousine', 'limusin']],
            ['name' => 'Simental', 'aliases' => ['simmental', 'simen', 'simentel', 'simmenthal']],
            ['name' => 'Brahman', 'aliases' => ['brahma', 'berahman']],
            ['name' => 'Bali', 'aliases' => ['sapi bali']],
            ['name' => 'Madura', 'aliases' => ['sapi madura']],
            ['name' => 'Peranakan Ongole', 'aliases' => ['po', 'ongole', 'sapi po']],
            ['name' => 'Friesian Holstein', 'aliases' => ['fh', 'fries', 'friesian', 'holstein', 'sapi perah']],
            ['name' => 'Angus', 'aliases' => ['aberdeen angus', 'black angus']],
            ['name' => 'Brangus', 'aliases' => ['brangus']],
            ['name' => 'Sapi Lokal', 'aliases' => ['lokal', 'kampung', 'sapi jawa']],
        ],
        'goat' => [
            ['name' => 'Boer', 'aliases' => ['bor', 'boer goat']],
            ['name' => 'Peranakan Etawa', 'aliases' => ['pe', 'etawa', 'etawah', 'ettawa', 'ettawah']],
            ['name' => 'Jawa Randu', 'aliases' => ['jr', 'jawarandu', 'randu']],
            ['name' => 'Kacang', 'aliases' => ['kambing kacang']],
            ['name' => 'Saanen', 'aliases' => ['sanen', 'saenen']],
            ['name' => 'Bligon', 'aliases' => ['blig', 'jawa bligon']],
            ['name' => 'Senduro', 'aliases' => ['sendoro']],
            ['name' => 'Boerka', 'aliases' => ['boer kacang']],
            ['name' => 'Kambing Lokal', 'aliases' => ['lokal', 'kampung']],
        ],
    ];

    public function run(): void
    {
        foreach (self::BREEDS as $species => $breeds) {
            foreach ($breeds as $index => $breed) {
                Breed::query()->updateOrCreate(
                    ['species' => Species::from($species), 'slug' => Str::slug($breed['name'])],
                    [
                        'name' => $breed['name'],
                        'aliases' => $breed['aliases'],
                        'sort_order' => ($index + 1) * 10,
                    ],
                );
            }
        }
    }
}
