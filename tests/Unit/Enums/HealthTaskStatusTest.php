<?php

namespace Tests\Unit\Enums;

use App\Enums\HealthTaskStatus;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HealthTaskStatusTest extends TestCase
{
    private const string TODAY = '2026-06-10';

    /**
     * @return array<string, array{?string, ?string, ?string, HealthTaskStatus}>
     */
    public static function derivationCases(): array
    {
        return [
            'performed record without schedule is done' => [null, '2026-06-01', null, HealthTaskStatus::Done],
            'performed scheduled task is done even if late' => ['2026-05-01', '2026-06-05', null, HealthTaskStatus::Done],
            'skipped task is skipped' => ['2026-06-01', null, '2026-06-02 08:00:00', HealthTaskStatus::Skipped],
            'schedule in the past is overdue' => ['2026-06-09', null, null, HealthTaskStatus::Overdue],
            'schedule today is due' => ['2026-06-10', null, null, HealthTaskStatus::Due],
            'schedule within three days is due' => ['2026-06-13', null, null, HealthTaskStatus::Due],
            'schedule four days away is planned' => ['2026-06-14', null, null, HealthTaskStatus::Planned],
            'schedule next month is planned' => ['2026-07-10', null, null, HealthTaskStatus::Planned],
        ];
    }

    #[DataProvider('derivationCases')]
    public function test_derives_status_from_schedule_and_completion_dates(
        ?string $scheduledFor,
        ?string $performedAt,
        ?string $skippedAt,
        HealthTaskStatus $expected,
    ): void {
        $status = HealthTaskStatus::derive(
            $scheduledFor ? CarbonImmutable::parse($scheduledFor) : null,
            $performedAt ? CarbonImmutable::parse($performedAt) : null,
            $skippedAt ? CarbonImmutable::parse($skippedAt) : null,
            CarbonImmutable::parse(self::TODAY.' 23:59:00'),
        );

        $this->assertSame($expected, $status);
    }

    public function test_open_statuses_need_attention(): void
    {
        $this->assertTrue(HealthTaskStatus::Overdue->isOpen());
        $this->assertTrue(HealthTaskStatus::Due->isOpen());
        $this->assertTrue(HealthTaskStatus::Planned->isOpen());
        $this->assertFalse(HealthTaskStatus::Done->isOpen());
        $this->assertFalse(HealthTaskStatus::Skipped->isOpen());
    }

    public function test_labels_are_indonesian(): void
    {
        $this->assertSame('Terjadwal', HealthTaskStatus::Planned->label());
        $this->assertSame('Segera', HealthTaskStatus::Due->label());
        $this->assertSame('Terlambat', HealthTaskStatus::Overdue->label());
        $this->assertSame('Selesai', HealthTaskStatus::Done->label());
        $this->assertSame('Dilewati', HealthTaskStatus::Skipped->label());
    }
}
