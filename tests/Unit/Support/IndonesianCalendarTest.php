<?php

namespace Tests\Unit\Support;

use App\Support\IndonesianCalendar;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class IndonesianCalendarTest extends TestCase
{
    public function test_month_names_cover_the_whole_year(): void
    {
        $this->assertSame('Januari', IndonesianCalendar::month(1));
        $this->assertSame('Mei', IndonesianCalendar::month(5));
        $this->assertSame('Desember', IndonesianCalendar::month(12));
        $this->assertSame('Agu', IndonesianCalendar::monthShort(8));
        $this->assertSame('Des', IndonesianCalendar::monthShort(12));
    }

    public function test_day_names_start_on_sunday(): void
    {
        $this->assertSame('Minggu', IndonesianCalendar::dayName(Carbon::parse('2026-12-13')));
        $this->assertSame('Senin', IndonesianCalendar::dayName(Carbon::parse('2026-12-14')));
        $this->assertSame('Sabtu', IndonesianCalendar::dayName(Carbon::parse('2026-12-19')));
    }

    public function test_long_date_reads_like_a_letter_heading(): void
    {
        $this->assertSame('Selasa, 15 Desember 2026', IndonesianCalendar::longDate(Carbon::parse('2026-12-15 23:59')));
        $this->assertSame('Selasa, 29 Februari 2028', IndonesianCalendar::longDate(Carbon::parse('2028-02-29')));
    }
}
