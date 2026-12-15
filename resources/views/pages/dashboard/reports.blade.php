{{--
    /dashboard/laporan (shell, dashboard:reports:view). Data: GET /api/v1/dashboard/reports?year=YYYY
    via resources/js/pages/dashboard/reports.js. Print-friendly (browser print).
--}}
@extends('layouts.dashboard', [
    'title' => 'Laporan',
    'page' => 'dashboard/reports',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Laporan']],
])

@section('content')
    <div x-data="dashboardReports({ year: {{ now()->year }} })" class="flex flex-col gap-6 print:gap-4">
        <x-layout.page-header title="Laporan" subtitle="Ringkasan penjualan, jumlah ternak, dan jadwal kesehatan dalam satu tahun.">
            <x-slot:actions>
                <div class="flex items-center gap-1 rounded-control bg-white p-1 shadow-sm ring-1 ring-cream-300 print:hidden" role="group" aria-label="Pilih tahun" data-print-hide>
                    <button type="button" class="focus-ring grid size-11 place-items-center rounded-xl text-brand-800 transition hover:bg-brand-50 disabled:opacity-40" aria-label="Tahun sebelumnya"
                        :disabled="!canShiftYear(-1)" @click="shiftYear(-1)"><x-ui.icon name="chevron-left" class="size-5" /></button>
                    <span class="nums min-w-20 px-2 text-center text-lg font-extrabold text-brand-900" aria-live="polite" x-text="year"></span>
                    <button type="button" class="focus-ring grid size-11 place-items-center rounded-xl text-brand-800 transition hover:bg-brand-50 disabled:opacity-40" aria-label="Tahun berikutnya"
                        :disabled="!canShiftYear(1)" @click="shiftYear(1)"><x-ui.icon name="chevron-right" class="size-5" /></button>
                </div>
                <x-ui.button variant="secondary" icon="printer" @click="window.print()" x-bind:disabled="loading || !report" class="print:hidden">Cetak</x-ui.button>
            </x-slot:actions>
        </x-layout.page-header>

        <p class="rounded-card bg-brand-50 px-4 py-3 text-lg font-semibold text-brand-900 ring-1 ring-brand-100" x-show="report && !loading" x-cloak x-text="summarySentence"></p>

        <p class="hidden text-sm text-ink-muted print:block" x-show="report" x-text="report ? `Dicetak ${$fmt.formatDateTime(report.generated_at)}` : ''"></p>

        {{-- Loading --}}
        <div x-show="loading" class="flex flex-col gap-4" aria-busy="true">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3"><x-ui.skeleton variant="stat" :count="3" /></div>
            <x-ui.skeleton variant="chart" :label="false" />
        </div>

        {{-- Error --}}
        <template x-if="!loading && error">
            <x-ui.card>
                <x-ui.empty-state title="Laporan gagal dimuat" illustration="broken-fence" compact>
                    Periksa sinyal internet Anda, lalu coba lagi.
                    <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </x-ui.card>
        </template>

        <template x-if="!loading && report">
            <div class="flex flex-col gap-6 print:gap-4">
                {{-- Sales summary --}}
                <section aria-labelledby="judul-penjualan" class="flex flex-col gap-4">
                    <h2 id="judul-penjualan" class="text-lg font-bold text-brand-900" x-text="`Penjualan tahun ${report.year}`"></h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3" x-reveal.stagger>
                        <div class="flex flex-col gap-1 rounded-card bg-white p-5 shadow-card print:shadow-none print:ring-1 print:ring-line">
                            <span class="text-sm font-semibold text-ink-muted">Ternak terjual</span>
                            <span class="nums text-3xl font-extrabold text-brand-900" x-text="`${$fmt.number(report.totals.count)} ekor`"></span>
                        </div>
                        <div class="flex flex-col gap-1 rounded-card bg-white p-5 shadow-card print:shadow-none print:ring-1 print:ring-line">
                            <span class="text-sm font-semibold text-ink-muted">Total uang masuk</span>
                            <span class="nums text-3xl font-extrabold text-brand-900" x-text="$fmt.rupiah(report.totals.total)"></span>
                        </div>
                        <div class="flex flex-col gap-1 rounded-card bg-white p-5 shadow-card print:shadow-none print:ring-1 print:ring-line">
                            <span class="text-sm font-semibold text-ink-muted">Rata-rata per ekor</span>
                            <span class="nums text-3xl font-extrabold text-brand-900" x-text="report.totals.count ? $fmt.rupiah(report.totals.average) : '–'"></span>
                        </div>
                    </div>

                    <template x-if="report.totals.count === 0">
                        <x-ui.card tone="cream">
                            <x-ui.empty-state title="Belum ada penjualan di tahun ini" illustration="empty-box" compact>
                                Penjualan yang dicatat di menu Booking & Penjualan akan muncul di sini.
                            </x-ui.empty-state>
                        </x-ui.card>
                    </template>

                    <template x-if="report.totals.count > 0">
                        <div class="flex flex-col gap-4">
                            <x-ui.card class="print:hidden">
                                <x-slot:header>Uang masuk per bulan</x-slot:header>
                                <div class="relative h-64" x-intersect.once="drawChart($refs.chart)">
                                    <canvas x-ref="chart" role="img" :aria-label="chartSummary"></canvas>
                                </div>
                            </x-ui.card>

                            <x-ui.card padding="none">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[32rem] text-left">
                                        <caption class="sr-only">Penjualan per bulan</caption>
                                        <thead class="bg-cream-100 text-sm text-ink-muted">
                                            <tr>
                                                <th scope="col" class="px-4 py-3 font-semibold">Bulan</th>
                                                <th scope="col" class="px-4 py-3 text-right font-semibold">Terjual</th>
                                                <th scope="col" class="px-4 py-3 text-right font-semibold">Sapi</th>
                                                <th scope="col" class="px-4 py-3 text-right font-semibold">Kambing</th>
                                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="nums divide-y divide-line">
                                            <template x-for="month in report.sales_by_month" :key="month.month">
                                                <tr :class="month.count === 0 && 'text-ink-soft'">
                                                    <th scope="row" class="px-4 py-3 font-semibold" x-text="month.label"></th>
                                                    <td class="px-4 py-3 text-right" x-text="month.count ? `${month.count} ekor` : '–'"></td>
                                                    <td class="px-4 py-3 text-right" x-text="month.cow_total ? $fmt.rupiah(month.cow_total) : '–'"></td>
                                                    <td class="px-4 py-3 text-right" x-text="month.goat_total ? $fmt.rupiah(month.goat_total) : '–'"></td>
                                                    <td class="px-4 py-3 text-right font-bold text-brand-900" x-text="month.total ? $fmt.rupiah(month.total) : '–'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                        <tfoot class="nums border-t-2 border-brand-800 font-bold text-brand-900">
                                            <tr>
                                                <th scope="row" class="px-4 py-3">Jumlah</th>
                                                <td class="px-4 py-3 text-right" x-text="`${report.totals.count} ekor`"></td>
                                                <td class="px-4 py-3 text-right" x-text="$fmt.rupiah(sum('cow_total'))"></td>
                                                <td class="px-4 py-3 text-right" x-text="$fmt.rupiah(sum('goat_total'))"></td>
                                                <td class="px-4 py-3 text-right" x-text="$fmt.rupiah(report.totals.total)"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </x-ui.card>
                        </div>
                    </template>
                </section>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 print:grid-cols-2">
                    {{-- Stock --}}
                    <section aria-labelledby="judul-stok" class="flex flex-col gap-3 break-inside-avoid">
                        <h2 id="judul-stok" class="text-lg font-bold text-brand-900">Jumlah ternak sekarang</h2>
                        <x-ui.card padding="none">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left">
                                    <caption class="sr-only">Jumlah ternak per jenis</caption>
                                    <thead class="bg-cream-100 text-sm text-ink-muted">
                                        <tr>
                                            <th scope="col" class="px-3 py-3 sm:px-4 font-semibold">Jenis</th>
                                            <th scope="col" class="px-3 py-3 sm:px-4 text-right font-semibold">Tersedia</th>
                                            <th scope="col" class="px-3 py-3 sm:px-4 text-right font-semibold">Dipesan</th>
                                            <th scope="col" class="px-3 py-3 sm:px-4 text-right font-semibold">Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="nums divide-y divide-line">
                                        <template x-for="row in report.stock.by_species" :key="row.species.value">
                                            <tr>
                                                <th scope="row" class="px-3 py-3 sm:px-4 font-semibold" x-text="row.species.label"></th>
                                                <td class="px-3 py-3 sm:px-4 text-right" x-text="row.available"></td>
                                                <td class="px-3 py-3 sm:px-4 text-right" x-text="row.booked"></td>
                                                <td class="px-3 py-3 sm:px-4 text-right font-bold text-brand-900" x-text="row.total"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                            <x-slot:footer>
                                <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-muted">
                                    <template x-for="row in report.stock.by_status" :key="row.status.value">
                                        <li><span x-text="row.status.label"></span>: <strong class="nums text-brand-900" x-text="row.count"></strong></li>
                                    </template>
                                </ul>
                            </x-slot:footer>
                        </x-ui.card>
                    </section>

                    {{-- Health compliance --}}
                    <section aria-labelledby="judul-kesehatan" class="flex flex-col gap-3 break-inside-avoid">
                        <h2 id="judul-kesehatan" class="text-lg font-bold text-brand-900">Jadwal kesehatan</h2>
                        <x-ui.card>
                            <template x-if="report.health.scheduled === 0">
                                <p class="text-ink-muted">Belum ada jadwal kesehatan yang jatuh tempo di tahun ini.</p>
                            </template>
                            <template x-if="report.health.scheduled > 0">
                                <div class="flex flex-col gap-4">
                                    <div class="flex items-center gap-4">
                                        <div class="relative grid size-24 shrink-0 place-items-center rounded-full"
                                            :style="`background: conic-gradient(var(--color-brand-700) ${report.health.compliance_percent * 3.6}deg, var(--color-cream-200) 0)`">
                                            <span class="nums grid size-18 place-items-center rounded-full bg-white text-2xl font-extrabold text-brand-900"
                                                x-text="`${report.health.compliance_percent}%`"></span>
                                        </div>
                                        <p class="text-ink">
                                            <strong class="text-brand-900" x-text="`${report.health.on_time + report.health.late} dari ${report.health.scheduled}`"></strong>
                                            jadwal sudah dikerjakan.
                                            <span class="block text-sm text-ink-muted" x-text="complianceAdvice"></span>
                                        </p>
                                    </div>
                                    <dl class="nums grid grid-cols-2 gap-2 text-sm">
                                        <div class="rounded-xl bg-success-50 p-3"><dt class="text-ink-muted">Tepat waktu</dt><dd class="text-xl font-bold text-success-700" x-text="report.health.on_time"></dd></div>
                                        <div class="rounded-xl bg-warn-50 p-3"><dt class="text-ink-muted">Telat dikerjakan</dt><dd class="text-xl font-bold text-warn-700" x-text="report.health.late"></dd></div>
                                        <div class="rounded-xl bg-cream-100 p-3"><dt class="text-ink-muted">Dilewati</dt><dd class="text-xl font-bold text-ink" x-text="report.health.skipped"></dd></div>
                                        <div class="rounded-xl bg-danger-50 p-3"><dt class="text-ink-muted">Belum dikerjakan</dt><dd class="text-xl font-bold text-danger-700" x-text="report.health.overdue"></dd></div>
                                    </dl>
                                    <a x-show="report.health.overdue > 0" href="{{ url('/dashboard/kesehatan?kelompok=overdue') }}"
                                        class="focus-ring inline-flex min-h-11 w-fit items-center gap-1 rounded-xl font-semibold text-brand-700 hover:text-brand-900 print:hidden">
                                        Lihat jadwal yang terlambat <x-ui.icon name="chevron-right" class="size-4" />
                                    </a>
                                </div>
                            </template>
                        </x-ui.card>
                    </section>
                </div>
            </div>
        </template>
    </div>
@endsection
