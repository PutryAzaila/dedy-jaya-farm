<?php

namespace App\Services\Dashboard;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepository;
use App\Services\SettingsService;
use App\Support\IndonesianCalendar;
use Carbon\CarbonInterface;

/**
 * Builds the "Hari ini" overview: what needs attention today, limited to the sections
 * the signed-in user is allowed to act on.
 */
class TodayService
{
    /**
     * Max items returned per list (counts are always complete).
     */
    public const int LIST_LIMIT = 10;

    /**
     * Bookings expiring within this many days (or already expired) are flagged.
     */
    public const int BOOKING_WARNING_DAYS = 2;

    /**
     * "Minggu ini" = the next seven days after today.
     */
    public const int WEEK_DAYS = 7;

    public function __construct(
        private readonly DashboardRepository $dashboard,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array{
     *     greeting: string,
     *     date_label: string,
     *     today: string,
     *     task_count: int,
     *     health_tasks: ?array{counts: array{overdue: int, today: int, this_week: int}, overdue: mixed, today: mixed, this_week: mixed},
     *     not_weighed: ?array{count: int, threshold_days: int, since: string, items: mixed},
     *     expiring_bookings: ?array{count: int, warning_days: int, items: mixed},
     *     booking_requests: ?array{pending_count: int, items: mixed},
     *     onboarding: ?array{completed: bool, done_count: int, total: int, steps: list<array<string, mixed>>},
     * }
     */
    public function overview(User $user): array
    {
        $now = now();
        $today = $now->copy()->startOfDay();

        $healthTasks = $user->can(PermissionKey::HealthManage->value) ? $this->healthTasks($today) : null;
        $notWeighed = $user->can(PermissionKey::WeightsManage->value) ? $this->notWeighed($today) : null;
        $canManageBookings = $user->can(PermissionKey::BookingsManage->value);
        $expiringBookings = $canManageBookings ? $this->expiringBookings($today) : null;
        $bookingRequests = $canManageBookings ? [
            'pending_count' => $this->dashboard->countPendingBookingRequests(),
            'items' => $this->dashboard->pendingBookingRequests(self::LIST_LIMIT),
        ] : null;

        // Upcoming ("this week") health tasks are shown but are not due yet, so they are not counted.
        $taskCount = ($healthTasks ? $healthTasks['counts']['overdue'] + $healthTasks['counts']['today'] : 0)
            + ($notWeighed['count'] ?? 0)
            + ($expiringBookings['count'] ?? 0)
            + ($bookingRequests['pending_count'] ?? 0);

        return [
            'greeting' => $this->greeting($now),
            'date_label' => IndonesianCalendar::longDate($now),
            'today' => $today->toDateString(),
            'task_count' => $taskCount,
            'health_tasks' => $healthTasks,
            'not_weighed' => $notWeighed,
            'expiring_bookings' => $expiringBookings,
            'booking_requests' => $bookingRequests,
            'onboarding' => $user->can(PermissionKey::SettingsManage->value) ? $this->onboarding() : null,
        ];
    }

    public function greeting(CarbonInterface $time): string
    {
        return match (true) {
            $time->hour >= 4 && $time->hour < 11 => 'Selamat pagi',
            $time->hour >= 11 && $time->hour < 15 => 'Selamat siang',
            $time->hour >= 15 && $time->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /**
     * @return array{counts: array{overdue: int, today: int, this_week: int}, overdue: mixed, today: mixed, this_week: mixed}
     */
    private function healthTasks(CarbonInterface $today): array
    {
        $yesterday = $today->copy()->subDay();
        $tomorrow = $today->copy()->addDay();
        $weekEnd = $today->copy()->addDays(self::WEEK_DAYS);

        return [
            'counts' => [
                'overdue' => $this->dashboard->countOpenHealthTasks(null, $yesterday),
                'today' => $this->dashboard->countOpenHealthTasks($today, $today),
                'this_week' => $this->dashboard->countOpenHealthTasks($tomorrow, $weekEnd),
            ],
            'overdue' => $this->dashboard->openHealthTasks(null, $yesterday, self::LIST_LIMIT),
            'today' => $this->dashboard->openHealthTasks($today, $today, self::LIST_LIMIT),
            'this_week' => $this->dashboard->openHealthTasks($tomorrow, $weekEnd, self::LIST_LIMIT),
        ];
    }

    /**
     * @return array{count: int, threshold_days: int, since: string, items: mixed}
     */
    private function notWeighed(CarbonInterface $today): array
    {
        $threshold = (int) config('farm.not_weighed_warning_days', 30);
        $since = $today->copy()->subDays($threshold);

        return [
            'count' => $this->dashboard->countAnimalsNotWeighedSince($since),
            'threshold_days' => $threshold,
            'since' => $since->toDateString(),
            'items' => $this->dashboard->animalsNotWeighedSince($since, self::LIST_LIMIT),
        ];
    }

    /**
     * @return array{count: int, warning_days: int, items: mixed}
     */
    private function expiringBookings(CarbonInterface $today): array
    {
        $until = $today->copy()->addDays(self::BOOKING_WARNING_DAYS);

        return [
            'count' => $this->dashboard->countBookingsExpiringBy($until),
            'warning_days' => self::BOOKING_WARNING_DAYS,
            'items' => $this->dashboard->bookingsExpiringBy($until, self::LIST_LIMIT),
        ];
    }

    /**
     * @return array{completed: bool, done_count: int, total: int, steps: list<array{key: string, label: string, description: string, action_label: string, url: string, done: bool}>}
     */
    private function onboarding(): array
    {
        $steps = [
            [
                'key' => 'whatsapp',
                'label' => 'Isi nomor WhatsApp',
                'description' => 'Pembeli akan menghubungi Anda lewat nomor ini.',
                'action_label' => 'Isi nomor',
                'url' => url('/dashboard/pengaturan#kontak'),
                'done' => filled($this->settings->whatsapp()),
            ],
            [
                'key' => 'address',
                'label' => 'Isi alamat peternakan',
                'description' => 'Supaya pembeli tahu lokasi kandang Anda.',
                'action_label' => 'Isi alamat',
                'url' => url('/dashboard/pengaturan#kontak'),
                'done' => filled($this->settings->get('address')),
            ],
            [
                'key' => 'first_animal',
                'label' => 'Tambah ternak pertama',
                'description' => 'Catat sapi atau kambing pertama Anda.',
                'action_label' => 'Tambah ternak',
                'url' => url('/dashboard/ternak/baru'),
                'done' => $this->dashboard->hasAnyAnimal(),
            ],
            [
                'key' => 'first_qr',
                'label' => 'Pasang QR pertama',
                'description' => 'Tempel QR di kandang supaya pembeli bisa memindai.',
                'action_label' => 'Buat QR',
                'url' => url('/dashboard/qr'),
                'done' => $this->dashboard->hasAnyQrAssignment(),
            ],
        ];

        $done = count(array_filter($steps, fn (array $step): bool => $step['done']));

        return [
            'completed' => $done === count($steps),
            'done_count' => $done,
            'total' => count($steps),
            'steps' => $steps,
        ];
    }
}
