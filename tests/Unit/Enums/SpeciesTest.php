<?php

namespace Tests\Unit\Enums;

use App\Enums\Species;
use PHPUnit\Framework\TestCase;

class SpeciesTest extends TestCase
{
    public function test_cow_carries_cattle_rules(): void
    {
        $this->assertSame('cow', Species::Cow->value);
        $this->assertSame('Sapi', Species::Cow->label());
        $this->assertSame(2000, Species::Cow->maxWeightKg());
        $this->assertSame(24, Species::Cow->qurbanMinAgeMonths());
        $this->assertSame('sapi', Species::Cow->urlPrefix());
    }

    public function test_goat_carries_goat_rules(): void
    {
        $this->assertSame('goat', Species::Goat->value);
        $this->assertSame('Kambing', Species::Goat->label());
        $this->assertSame(500, Species::Goat->maxWeightKg());
        $this->assertSame(12, Species::Goat->qurbanMinAgeMonths());
        $this->assertSame('kambing', Species::Goat->urlPrefix());
    }

    public function test_resolves_species_from_url_prefix(): void
    {
        $this->assertSame(Species::Cow, Species::fromUrlPrefix('sapi'));
        $this->assertSame(Species::Goat, Species::fromUrlPrefix('kambing'));
        $this->assertNull(Species::fromUrlPrefix('domba'));
    }

    public function test_every_species_has_a_color_tone(): void
    {
        foreach (Species::cases() as $species) {
            $this->assertNotSame('', $species->color());
        }
    }
}
