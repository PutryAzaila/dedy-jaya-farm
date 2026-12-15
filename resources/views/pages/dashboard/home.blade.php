{{--
    Dashboard home "Hari ini" (shell). Data: GET /api/v1/dashboard/today + /api/v1/dashboard/stats
    loaded by resources/js/pages/dashboard/home.js (Alpine component "dashboardHome").
--}}
@php
    $user = auth()->user();
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name;
    $can = fn (string $permission): bool => $user->can($permission);
    $quickActions = array_values(array_filter([
        ['label' => 'Catat timbang', 'hint' => 'Bobot hari ini', 'icon' => 'scale', 'url' => url('/dashboard/catat/timbang'), 'tone' => 'bg-brand-100 text-brand-800', 'permission' => 'dashboard:weights:create'],
        ['label' => 'Catat vaksin / perawatan', 'hint' => 'Vaksin, obat, vitamin', 'icon' => 'syringe', 'url' => url('/dashboard/catat/kesehatan'), 'tone' => 'bg-success-100 text-success-700', 'permission' => 'dashboard:health:create'],
        ['label' => 'Tambah ternak', 'hint' => 'Sapi atau kambing baru', 'icon' => 'plus', 'url' => url('/dashboard/ternak/baru'), 'tone' => 'bg-accent-100 text-accent-800', 'permission' => 'dashboard:animals:create'],
        ['label' => 'Cetak QR', 'hint' => 'Label untuk kandang', 'icon' => 'printer', 'url' => url('/dashboard/qr/cetak'), 'tone' => 'bg-info-100 text-info-700', 'permission' => 'dashboard:qr:print'],
    ], fn (array $action): bool => $can($action['permission'])));
    $canSeeDashboard = $can('dashboard:home:view');
@endphp
@extends('layouts.dashboard', ['title' => 'Beranda', 'page' => 'dashboard/home'])

@section('content')
    <div x-data="dashboardHome({ canSeeDashboard: @js($canSeeDashboard) })" class="flex flex-col gap-8">
        {{-- Greeting --}}
        <header class="flex flex-col gap-1" x-reveal>
            <p class="text-sm font-bold tracking-wide text-accent-700" x-text="today?.date_label ?? ''">&nbsp;</p>
            <h1 class="text-2xl sm:text-3xl">
                <span x-text="today?.greeting ?? 'Halo'">Halo</span>, {{ $firstName }}
            </h1>
            <p class="text-lg text-ink-muted" aria-live="polite">
                <template x-if="loading.today"><span>Sedang memeriksa pekerjaan hari ini…</span></template>
                <template x-if="!loading.today && today">
                    <span x-text="today.task_count > 0
                        ? `Ada ${today.task_count} hal yang perlu diperhatikan hari ini.`
                        : 'Semua beres. Tidak ada pekerjaan yang mendesak hari ini.'"></span>
                </template>
            </p>
        </header>

        @if ($canSeeDashboard)
            {{-- Stats --}}
            <section aria-labelledby="judul-ringkasan" class="flex flex-col gap-4">
                <h2 id="judul-ringkasan" class="text-lg font-bold text-brand-900">Ringkasan ternak</h2>

                <div x-show="loading.stats" class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-busy="true">
                    <x-ui.skeleton variant="stat" :count="4" />
                </div>

                <template x-if="!loading.stats && errors.stats">
                    <x-ui.alert tone="danger" title="Ringkasan gagal dimuat">
                        Coba muat ulang sebentar lagi.
                        <x-slot:actions><x-ui.button size="sm" variant="secondary" icon="refresh" @click="loadStats()">Coba lagi</x-ui.button></x-slot:actions>
                    </x-ui.alert>
                </template>

                <template x-if="!loading.stats && stats">
                    <div class="flex flex-col gap-6">
                        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" x-reveal.stagger>
                            @include('pages.dashboard.partials.stat', ['label' => 'Ternak aktif', 'icon' => 'grid', 'tone' => 'bg-brand-100 text-brand-800', 'value' => 'stats.stock.total_active', 'hint' => "'Tersedia + sudah dipesan'", 'href' => url('/dashboard/ternak')])
                            <template x-for="row in stats.stock.by_species" :key="row.species.value">
                                @include('pages.dashboard.partials.stat', ['label' => null, 'labelExpr' => 'row.species.label', 'iconExpr' => true, 'tone' => 'bg-accent-100 text-accent-800', 'value' => 'row.total', 'hint' => '`${row.available} tersedia · ${row.booked} dipesan`', 'hrefExpr' => "'".url('/dashboard/ternak')."?species=' + row.species.value"])
                            </template>
                            @include('pages.dashboard.partials.stat', ['label' => 'Ditimbang bulan ini', 'icon' => 'scale', 'tone' => 'bg-info-100 text-info-700', 'value' => 'stats.activity.weights_this_month', 'hint' => '`dari ${stats.stock.total_active} ternak aktif`'])
                        </div>

                        <template x-if="stats.finance">
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                                <x-ui.card class="lg:col-span-2">
                                    <x-slot:header>
                                        <span>Pendapatan 6 bulan terakhir</span>
                                        <a href="{{ url('/dashboard/laporan') }}" class="focus-ring inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:text-brand-900">Lihat laporan</a>
                                    </x-slot:header>
                                    <p class="nums text-2xl font-extrabold text-brand-900" x-text="$fmt.rupiah(stats.finance.revenue_total)"></p>
                                    <p class="mb-4 text-sm text-ink-muted" x-text='`${stats.finance.sales_count} ternak terjual`'></p>
                                    <div class="relative h-56" x-intersect.once="drawRevenue($refs.revenue)">
                                        <canvas x-ref="revenue" role="img" :aria-label="revenueSummary"></canvas>
                                        <div x-show="!chartReady" class="absolute inset-0" aria-hidden="true"><x-ui.skeleton variant="chart" :label="false" class="h-full !p-0 !shadow-none" /></div>
                                    </div>
                                </x-ui.card>
                                <div class="grid grid-cols-2 gap-3 lg:grid-cols-1">
                                    @include('pages.dashboard.partials.stat', ['label' => 'Terjual bulan ini', 'icon' => 'cash', 'tone' => 'bg-success-100 text-success-700', 'value' => 'stats.finance.this_month.total', 'format' => 'rupiahShort', 'hint' => '`${stats.finance.this_month.count} ekor`'])
                                    @include('pages.dashboard.partials.stat', ['label' => 'Uang muka (DP) aktif', 'icon' => 'tag', 'tone' => 'bg-warn-100 text-warn-700', 'value' => 'stats.finance.active_down_payment_total', 'format' => 'rupiahShort', 'hint' => '`dari ${stats.finance.active_bookings_count} booking`', 'href' => url('/dashboard/penjualan#booking')])
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </section>

            {{-- Onboarding checklist --}}
            <template x-if="today?.onboarding && !today.onboarding.completed">
                <section x-data="{ expanded: false }" aria-labelledby="judul-mulai" class="rounded-card bg-brand-800 p-5 text-white shadow-card sm:p-6"
                    x-transition:enter="transition duration-500 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-y-2">
                    <div class="flex flex-col gap-1">
                        <h2 id="judul-mulai" class="text-xl font-bold text-white">Ayo siapkan peternakan Anda</h2>
                        <p class="text-brand-100" x-text='`${today.onboarding.done_count} dari ${today.onboarding.total} langkah selesai`'></p>
                    </div>
                    <div class="mt-3 h-3 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Kemajuan persiapan"
                        :aria-valuenow="today.onboarding.done_count" aria-valuemin="0" :aria-valuemax="today.onboarding.total">
                        <div class="h-full rounded-full bg-accent-400 transition-[width] duration-700 motion-reduce:transition-none"
                            :style='`width: ${Math.round(today.onboarding.done_count / today.onboarding.total * 100)}%`'></div>
                    </div>
                    <button type="button" class="focus-ring mt-3 inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-white/10 px-4 font-semibold text-white hover:bg-white/20"
                        x-show="today.onboarding.done_count >= today.onboarding.total - 1" x-cloak @click="expanded = !expanded" :aria-expanded="expanded.toString()">
                        <span x-text="expanded ? 'Sembunyikan langkah' : 'Tinggal 1 langkah lagi. Lihat'"></span>
                    </button>
                    <ol class="mt-5 flex flex-col gap-2" x-show="expanded || today.onboarding.done_count < today.onboarding.total - 1">
                        <template x-for="step in today.onboarding.steps" :key="step.key">
                            <li class="flex items-center gap-3 rounded-2xl bg-white/8 p-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full"
                                    :class="step.done ? 'bg-success-500 text-white' : 'bg-white/15 text-white'">
                                    <template x-if="step.done"><x-ui.icon name="check" class="size-5" /></template>
                                    <template x-if="!step.done"><span class="size-2.5 rounded-full bg-white/70"></span></template>
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="font-bold" :class="step.done && 'line-through opacity-70'" x-text="step.label"></span>
                                    <span class="text-sm text-brand-100" x-show="!step.done" x-text="step.description"></span>
                                </span>
                                <a x-show="!step.done" :href="step.url"
                                    class="focus-ring inline-flex min-h-12 shrink-0 items-center rounded-xl bg-accent-400 px-4 font-bold text-brand-950 hover:bg-accent-300"
                                    x-text="step.action_label"></a>
                            </li>
                        </template>
                    </ol>
                </section>
            </template>
        @endif

        {{-- Quick actions --}}
        @if (count($quickActions))
            <section aria-labelledby="judul-aksi-cepat" class="flex flex-col gap-3">
                <h2 id="judul-aksi-cepat" class="text-lg font-bold text-brand-900">Aksi cepat</h2>
                <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" x-reveal.stagger>
                    @foreach ($quickActions as $action)
                        <li>
                            <a href="{{ $action['url'] }}"
                                class="hover-lift focus-ring flex h-full min-h-[4.5rem] items-center gap-4 rounded-card border border-brand-900/6 bg-white p-4 shadow-card">
                                <span class="grid size-12 shrink-0 place-items-center rounded-xl {{ $action['tone'] }}"><x-ui.icon :name="$action['icon']" class="size-6" /></span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="font-bold leading-snug text-brand-900">{{ $action['label'] }}</span>
                                    <span class="text-sm text-ink-muted">{{ $action['hint'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($canSeeDashboard)
            {{-- Tasks --}}
            <section aria-labelledby="judul-tugas" class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="judul-tugas" class="text-lg font-bold text-brand-900">Perlu dikerjakan</h2>
                    <button type="button" class="focus-ring inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50"
                        @click="loadToday()" :disabled="loading.today" x-show="!loading.today && today">
                        <x-ui.icon name="refresh" class="size-4" /> Perbarui
                    </button>
                </div>

                <div x-show="loading.today" class="grid grid-cols-1 gap-3 md:grid-cols-2" aria-busy="true">
                    <x-ui.skeleton variant="list-item" :count="4" />
                </div>

                <template x-if="!loading.today && errors.today">
                    <x-ui.card>
                        <x-ui.empty-state title="Daftar tugas gagal dimuat" illustration="broken-fence" compact>
                            Periksa sinyal internet Anda, lalu coba lagi.
                            <x-slot:actions><x-ui.button icon="refresh" @click="loadToday()">Coba lagi</x-ui.button></x-slot:actions>
                        </x-ui.empty-state>
                    </x-ui.card>
                </template>

                <template x-if="!loading.today && today && today.task_count === 0">
                    <x-ui.card tone="cream">
                        <x-ui.empty-state title="Semua beres hari ini" illustration="barn" compact>
                            Tidak ada jadwal yang terlambat, semua ternak sudah ditimbang, dan tidak ada booking yang menunggu.
                            <template x-if="today.health_tasks?.this_week?.length">
                                <span class="mt-2 block font-semibold text-brand-900" x-text="`Jadwal berikutnya: ${today.health_tasks.this_week[0].title} (${today.health_tasks.this_week[0].animal.display_name}), ${$fmt.formatDate(today.health_tasks.this_week[0].scheduled_for)}`"></span>
                            </template>
                        </x-ui.empty-state>
                    </x-ui.card>
                </template>

                <div x-show="!loading.today && today && (today.task_count > 0 || today.health_tasks?.counts.this_week > 0)" x-cloak class="grid grid-cols-1 gap-4 md:grid-cols-2" x-reveal.stagger>
                    {{-- Overdue health --}}
                    <template x-if="today?.health_tasks?.counts.overdue > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'danger', 'icon' => 'alert', 'title' => 'Jadwal kesehatan terlambat',
                            'count' => 'today.health_tasks.counts.overdue', 'list' => 'today.health_tasks.overdue', 'kind' => 'health',
                            'moreUrl' => url('/dashboard/kesehatan?kelompok=overdue'),
                        ])
                    </template>
                    <template x-if="today?.health_tasks?.counts.today > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'warn', 'icon' => 'syringe', 'title' => 'Jadwal kesehatan hari ini',
                            'count' => 'today.health_tasks.counts.today', 'list' => 'today.health_tasks.today', 'kind' => 'health',
                            'moreUrl' => url('/dashboard/kesehatan?kelompok=today'),
                        ])
                    </template>
                    <template x-if="today?.expiring_bookings?.count > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'warn', 'icon' => 'clock', 'title' => 'Booking hampir habis waktunya',
                            'count' => 'today.expiring_bookings.count', 'list' => 'today.expiring_bookings.items', 'kind' => 'booking',
                            'moreUrl' => url('/dashboard/penjualan#booking'),
                        ])
                    </template>
                    <template x-if="today?.booking_requests?.pending_count > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'accent', 'icon' => 'cash', 'title' => 'Permintaan booking dari website',
                            'count' => 'today.booking_requests.pending_count', 'list' => 'today.booking_requests.items', 'kind' => 'request',
                            'moreUrl' => url('/dashboard/penjualan#permintaan'),
                        ])
                    </template>
                    <template x-if="today?.not_weighed?.count > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'info', 'icon' => 'scale', 'title' => 'Sudah lama belum ditimbang',
                            'count' => 'today.not_weighed.count', 'list' => 'today.not_weighed.items', 'kind' => 'weight',
                            'moreUrl' => url('/dashboard/catat/timbang'),
                        ])
                    </template>
                    <template x-if="today?.health_tasks?.counts.this_week > 0">
                        @include('pages.dashboard.partials.task-card', [
                            'tone' => 'brand', 'icon' => 'calendar', 'title' => 'Jadwal 7 hari ke depan',
                            'count' => 'today.health_tasks.counts.this_week', 'list' => 'today.health_tasks.this_week', 'kind' => 'health',
                            'moreUrl' => url('/dashboard/kesehatan?kelompok=week'),
                        ])
                    </template>
                </div>
            </section>
        @endif

        {{-- PWA install --}}
        <section x-data="pwaInstall" x-show="visible" x-cloak aria-labelledby="judul-pasang"
            class="flex flex-col gap-4 rounded-card bg-accent-100 p-5 sm:flex-row sm:items-center">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white text-brand-800 shadow-sm"><x-ui.icon name="install" class="size-7" /></span>
            <div class="flex flex-1 flex-col gap-1">
                <h2 id="judul-pasang" class="text-lg font-bold text-brand-900">Pasang aplikasi di layar HP</h2>
                <p class="text-ink-muted" x-show="canInstall">Buka dashboard langsung dari layar HP, seperti aplikasi biasa.</p>
                <p class="text-ink-muted" x-show="!canInstall && isIos">Ketuk tombol <strong>Bagikan</strong> di Safari, lalu pilih <strong>“Tambah ke Layar Utama”</strong>.</p>
            </div>
            <div class="flex gap-2">
                <x-ui.button icon="install" x-show="canInstall" @click="install()">Pasang aplikasi</x-ui.button>
                <x-ui.button variant="ghost" @click="dismiss()">Nanti saja</x-ui.button>
            </div>
        </section>
    </div>
@endsection
