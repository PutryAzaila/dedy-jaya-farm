<?php

namespace Tests\Unit\Enums;

use App\Enums\AnimalStatus;
use PHPUnit\Framework\TestCase;

class AnimalStatusTest extends TestCase
{
    public function test_labels_are_indonesian(): void
    {
        $this->assertSame('Tersedia', AnimalStatus::Available->label());
        $this->assertSame('Sudah dipesan', AnimalStatus::Booked->label());
        $this->assertSame('Terjual', AnimalStatus::Sold->label());
        $this->assertSame('Diarsipkan', AnimalStatus::Archived->label());
    }

    public function test_only_available_and_booked_are_listed_in_the_catalog(): void
    {
        $this->assertSame(
            [AnimalStatus::Available, AnimalStatus::Booked],
            AnimalStatus::catalogStatuses(),
        );
        $this->assertTrue(AnimalStatus::Booked->isListedInCatalog());
        $this->assertFalse(AnimalStatus::Sold->isListedInCatalog());
        $this->assertFalse(AnimalStatus::Archived->isListedInCatalog());
    }

    public function test_archived_animals_are_not_publicly_accessible(): void
    {
        $this->assertTrue(AnimalStatus::Available->isPubliclyAccessible());
        $this->assertTrue(AnimalStatus::Booked->isPubliclyAccessible());
        $this->assertTrue(AnimalStatus::Sold->isPubliclyAccessible());
        $this->assertFalse(AnimalStatus::Archived->isPubliclyAccessible());
    }

    public function test_only_available_animals_can_be_booked(): void
    {
        $bookable = array_filter(AnimalStatus::cases(), fn (AnimalStatus $status): bool => $status->canBeBooked());

        $this->assertSame([AnimalStatus::Available], array_values($bookable));
    }

    public function test_available_and_booked_animals_can_be_sold(): void
    {
        $sellable = array_filter(AnimalStatus::cases(), fn (AnimalStatus $status): bool => $status->canBeSold());

        $this->assertSame([AnimalStatus::Available, AnimalStatus::Booked], array_values($sellable));
    }

    public function test_sold_and_archived_animals_can_not_be_archived_again_but_others_can(): void
    {
        $this->assertTrue(AnimalStatus::Available->canBeArchived());
        $this->assertTrue(AnimalStatus::Booked->canBeArchived());
        $this->assertFalse(AnimalStatus::Sold->canBeArchived());
        $this->assertFalse(AnimalStatus::Archived->canBeArchived());
    }
}
