{{--
    /dashboard/penjualan — Booking & Penjualan (shell). Data: /api/v1/sales-overview, booking-requests, bookings,
    sales, sale-corrections, loaded by resources/js/pages/dashboard/sales-index.js. Actions open the shared
    sheets in dashboard.sales.partials.action-sheets.

    @var array<string, array{label: string, icon: string}> $tabs        visible tabs (filtered by permission)
    @var array{bookings: bool, sales: bool, correct: bool}  $permissions
--}}
@php
    $chip = 'tap inline-flex items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 transition';
    $chipOn = 'bg-brand-800 text-white ring-brand-800';
    $chipOff = 'bg-white text-brand-800 ring-cream-300 hover:bg-brand-50';
    $speciesChips = ['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing'];
@endphp
@extends('layouts.dashboard', [
    'title' => 'Booking & Penjualan',
    'page' => 'dashboard/sales-index',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Booking & Penjualan', 'url' => null]],
    'back' => url('/dashboard'),
])

@section('content')
    <div x-data="salesPage({ permissions: @js($permissions) })" class="flex flex-col gap-6">
        <x-page-header title="Booking & Penjualan" subtitle="Pesanan masuk, booking yang menunggu pelunasan, dan ternak yang sudah laku." />

        {{-- Summary strip --}}
        <section aria-label="Ringkasan" class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-live="polite">
            <template x-if="loadingOverview">
                <div class="contents"><x-skeleton variant="stat" :count="4" /></div>
            </template>
            <template x-if="!loadingOverview && overview">
                <div class="contents" x-reveal.stagger>
                    @if ($permissions['bookings'])
                        <a href="#permintaan" class="hover-lift focus-ring flex flex-col gap-1 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                            <span class="text-sm font-semibold text-ink-muted">Permintaan baru</span>
                            <span class="nums text-3xl font-extrabold text-brand-900" x-text="overview.pending_requests"></span>
                            <span class="text-sm text-ink-muted" x-text="overview.pending_requests ? 'Perlu dibalas' : 'Tidak ada yang menunggu'"></span>
                        </a>
                        <a href="#booking" class="hover-lift focus-ring flex flex-col gap-1 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                            <span class="text-sm font-semibold text-ink-muted">Booking aktif</span>
                            <span class="nums text-3xl font-extrabold text-accent-800" x-text="overview.active_bookings"></span>
                            <span class="text-sm" :class="overview.expiring_bookings ? 'font-bold text-danger-700' : 'text-ink-muted'"
                                x-text="overview.expiring_bookings ? `${overview.expiring_bookings} hampir/lewat batas` : 'Semua masih aman'"></span>
                        </a>
                    @endif
                    @if ($permissions['sales'])
                        <a href="#terjual" class="hover-lift focus-ring flex flex-col gap-1 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                            <span class="text-sm font-semibold text-ink-muted">Terjual bulan ini</span>
                            <span class="nums text-3xl font-extrabold text-brand-800" x-text="overview.sales_this_month"></span>
                            <span class="text-sm text-ink-muted" x-text="overview.revenue_this_month !== null ? $fmt.rupiah(overview.revenue_this_month) : `${overview.sales_total} ekor sejak awal`"></span>
                        </a>
                    @endif
                    <template x-if="overview.active_down_payment !== null">
                        <div class="flex flex-col gap-1 rounded-card bg-brand-800 p-4 text-white shadow-card">
                            <span class="text-sm font-semibold text-brand-100">DP yang dipegang</span>
                            <span class="nums text-2xl font-extrabold" x-text="$fmt.rupiahShort(overview.active_down_payment)"></span>
                            <span class="text-sm text-brand-100">Dari booking yang masih aktif</span>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="!loadingOverview && overviewError">
                <div class="col-span-full flex flex-col items-start gap-3 rounded-card bg-white p-4 shadow-card ring-1 ring-danger-100 sm:flex-row sm:items-center" role="alert">
                    <p class="flex-1 font-semibold text-danger-700">Ringkasan gagal dimuat. Periksa sinyal internet Anda.</p>
                    <x-button variant="secondary" icon="refresh" @click="loadingOverview = true; loadOverview()">Coba lagi</x-button>
                </div>
            </template>
        </section>

        <template x-if="overview && !overview.booking_requests_enabled && permissions.bookings">
            <x-alert tone="info" title="Booking lewat website sedang mati">
                Pembeli hanya bisa memesan lewat WhatsApp. Jika ingin pembeli bisa mengisi formulir booking di website, nyalakan di Pengaturan.
                @can('settings.manage')
                    <x-slot:actions><x-button variant="secondary" size="sm" icon="settings" :href="url('/dashboard/pengaturan#booking')">Buka Pengaturan</x-button></x-slot:actions>
                @endcan
            </x-alert>
        </template>

        <x-tabs :tabs="$tabs" id="penjualan" sticky>
            {{-- ================= Permintaan ================= --}}
            @if ($permissions['bookings'])
                <x-tab-panel name="permintaan" lazy>
                    <section x-data="infiniteList({ url: 'booking-requests', params: { status: 'pending' } })" @sales-changed.window="reload()"
                        class="flex flex-col gap-4" aria-label="Permintaan booking">
                        <p class="text-ink-muted">Permintaan dari pembeli yang mengisi formulir “Ajukan booking” di website. Hubungi lewat WhatsApp, lalu konfirmasi setelah DP diterima.</p>
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Status permintaan">
                            @foreach (['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak'] as $value => $label)
                                <button type="button" class="{{ $chip }}" :class="params.status === @js($value) ? @js($chipOn) : @js($chipOff)"
                                    :aria-pressed="params.status === @js($value)" @click="setParams({ status: @js($value) })">{{ $label }}</button>
                            @endforeach
                        </div>

                        @include('dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum ada permintaan',
                            'emptyText' => 'Permintaan booking dari website akan muncul di sini.',
                            'illustration' => 'empty-box',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="request in items" :key="request.id">
                                <article class="flex flex-col gap-4 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6 motion-safe:animate-fade-up">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return request.animal } }">
                                        @include('dashboard.sales.partials.card-animal')
                                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="$sales.toneClass(request.status.tone)" x-text="request.status.label"></span>
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <p class="font-bold text-brand-900" x-text="request.buyer.name"></p>
                                        <p class="nums text-ink-muted" x-text="request.buyer.whatsapp_display"></p>
                                        <p class="text-sm text-ink-muted" x-show="request.buyer.address" x-text="request.buyer.address"></p>
                                        <template x-if="request.message"><p class="mt-1 rounded-xl bg-cream-100 p-3 italic" x-text="`“${request.message}”`"></p></template>
                                        <p class="text-sm text-ink-soft" x-text="`Masuk ${$fmt.timeAgo(request.created_at)}`"></p>
                                        <template x-if="request.rejection_reason"><p class="text-sm text-danger-700" x-text="`Alasan ditolak: ${request.rejection_reason}`"></p></template>
                                    </div>
                                    <template x-if="request.status.value === 'pending' && !request.can_confirm">
                                        <p class="rounded-xl bg-warn-50 p-3 text-sm font-semibold text-warn-700">Ternak ini sudah tidak tersedia. Kabari pembeli, lalu tolak permintaannya.</p>
                                    </template>
                                    <div class="flex flex-wrap gap-2">
                                        <x-button variant="whatsapp" size="sm" icon="whatsapp" ::href="request.buyer.whatsapp_url" href="#" target="_blank" rel="noopener">Chat</x-button>
                                        <template x-if="request.status.value === 'pending'">
                                            <div class="flex flex-1 flex-wrap justify-end gap-2">
                                                <x-button variant="ghost" size="sm" @click="$dispatch('sales-action', { action: 'reject-request', request })">Tolak</x-button>
                                                <x-button variant="accent" size="sm" icon="check" ::disabled="!request.can_confirm"
                                                    @click="$dispatch('sales-action', { action: 'confirm-request', request })">Konfirmasi</x-button>
                                            </div>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('dashboard.sales.partials.load-more')
                    </section>
                </x-tab-panel>

                {{-- ================= Booking aktif ================= --}}
                <x-tab-panel name="booking" lazy>
                    <section x-data="infiniteList({ url: 'bookings', params: {} })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Booking aktif">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                            <label class="relative flex-1">
                                <span class="sr-only">Cari booking</span>
                                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
                                <input type="search" placeholder="Cari nama pembeli atau nomor ternak" @input.debounce.400ms="setParams({ q: $event.target.value || null })"
                                    class="min-h-12 w-full rounded-control border-0 bg-white py-3 pr-4 pl-12 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="{{ $chip }}" :class="params.filter === 'expiring' ? @js('bg-danger-600 text-white ring-danger-600') : @js($chipOff)"
                                    :aria-pressed="params.filter === 'expiring'" @click="setParams({ filter: params.filter === 'expiring' ? null : 'expiring' })">
                                    <x-icon name="clock" class="size-4" /> Hampir / lewat batas
                                </button>
                                @foreach ($speciesChips as $value => $label)
                                    <button type="button" class="{{ $chip }}" :class="(params.species ?? '') === @js($value) ? @js($chipOn) : @js($chipOff)"
                                        @click="setParams({ species: @js($value) || null })">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>

                        @include('dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Tidak ada booking aktif',
                            'emptyText' => 'Booking dibuat dari halaman ternak (tab Booking & Jual) atau dari permintaan pembeli.',
                            'illustration' => 'barn',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="booking in items" :key="booking.id">
                                <article class="flex flex-col gap-4 rounded-card border-l-4 bg-white p-4 shadow-card ring-1 ring-brand-900/6 motion-safe:animate-fade-up"
                                    :class="{ 'border-danger-600': booking.urgency === 'expired', 'border-warn-600': booking.urgency === 'soon', 'border-accent-400': booking.urgency === 'normal' }">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return booking.animal } }">
                                        @include('dashboard.sales.partials.card-animal')
                                    </div>
                                    <p class="inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset"
                                        :class="$sales.toneClass($sales.deadline(booking).tone)">
                                        <x-icon name="clock" class="size-4" /><span x-text="$sales.deadline(booking).label"></span>
                                    </p>
                                    <dl class="grid grid-cols-2 gap-3">
                                        <div><dt class="text-sm text-ink-muted">Pembeli</dt><dd class="font-bold text-brand-900" x-text="booking.buyer.name"></dd>
                                            <dd class="nums text-sm text-ink-muted" x-text="booking.buyer.whatsapp_display"></dd></div>
                                        <div><dt class="text-sm text-ink-muted">DP diterima</dt><dd class="nums text-lg font-extrabold text-accent-800" x-text="$fmt.rupiah(booking.down_payment)"></dd>
                                            <dd class="text-sm text-ink-muted" x-text="`Sejak ${$fmt.formatDate(booking.booked_at)}`"></dd></div>
                                    </dl>
                                    <template x-if="booking.note"><p class="rounded-xl bg-cream-100 p-3 text-sm" x-text="booking.note"></p></template>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-button variant="whatsapp" size="sm" icon="whatsapp" ::href="booking.buyer.whatsapp_url" href="#" target="_blank" rel="noopener">Chat</x-button>
                                        <x-button variant="ghost" size="sm" icon="edit" @click="$dispatch('sales-action', { action: 'edit-booking', booking })">Ubah / perpanjang</x-button>
                                        <x-button variant="ghost" size="sm" icon="x" class="text-danger-700" @click="$dispatch('sales-action', { action: 'cancel-booking', booking })">Batalkan</x-button>
                                        @if ($permissions['sales'])
                                            <x-button size="sm" icon="cash" class="ml-auto" @click="$dispatch('sales-action', { action: 'sell', animal: booking.animal, booking })">Tandai terjual</x-button>
                                        @endif
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('dashboard.sales.partials.load-more')
                    </section>
                </x-tab-panel>
            @endif

            {{-- ================= Terjual ================= --}}
            @if ($permissions['sales'])
                <x-tab-panel name="terjual" lazy>
                    <section x-data="infiniteList({ url: 'sales', params: {} })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Ternak terjual">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                            <label class="relative flex-1">
                                <span class="sr-only">Cari penjualan</span>
                                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
                                <input type="search" placeholder="Cari nama pembeli atau nomor ternak" @input.debounce.400ms="setParams({ q: $event.target.value || null })"
                                    class="min-h-12 w-full rounded-control border-0 bg-white py-3 pr-4 pl-12 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                            </label>
                            <label class="flex items-center gap-2">
                                <span class="font-semibold text-brand-900">Bulan</span>
                                <input type="month" @change="setParams({ month: $event.target.value || null })"
                                    class="nums min-h-12 rounded-control border-0 bg-white px-4 py-3 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                            </label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($speciesChips as $value => $label)
                                    <button type="button" class="{{ $chip }}" :class="(params.species ?? '') === @js($value) ? @js($chipOn) : @js($chipOff)"
                                        @click="setParams({ species: @js($value) || null })">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>

                        @include('dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum ada penjualan',
                            'emptyText' => 'Ternak yang ditandai terjual akan tercatat di sini lengkap dengan pembelinya.',
                            'illustration' => 'cow',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="sale in items" :key="sale.id">
                                <article class="flex flex-col gap-4 rounded-card border-l-4 border-brand-600 bg-white p-4 shadow-card ring-1 ring-brand-900/6 motion-safe:animate-fade-up">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return sale.animal } }">
                                        @include('dashboard.sales.partials.card-animal')
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-800 ring-1 ring-inset ring-brand-200">
                                            <x-icon name="check" class="size-3.5" /> Terjual
                                        </span>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-3">
                                        <div><dt class="text-sm text-ink-muted">Pembeli</dt><dd class="font-bold text-brand-900" x-text="sale.buyer.name"></dd>
                                            <dd class="text-sm text-ink-muted" x-text="$fmt.formatDate(sale.sold_at)"></dd></div>
                                        <div><dt class="text-sm text-ink-muted">Harga jual</dt><dd class="nums text-lg font-extrabold text-brand-800" x-text="$fmt.rupiah(sale.sale_amount)"></dd>
                                            <template x-if="sale.down_payment"><dd class="nums text-sm text-ink-muted" x-text="`DP ${$fmt.rupiah(sale.down_payment)} · sisa ${$fmt.rupiah(sale.remaining_amount)}`"></dd></template></div>
                                    </dl>
                                    <template x-if="sale.note"><p class="rounded-xl bg-cream-100 p-3 text-sm" x-text="sale.note"></p></template>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-button variant="whatsapp" size="sm" icon="whatsapp" @click="$dispatch('sales-action', { action: 'receipt', receipt: sale.receipt, title: 'Kirim bukti penjualan' })">Kirim bukti</x-button>
                                        <template x-if="sale.can_correct">
                                            <x-button variant="ghost" size="sm" icon="undo" class="ml-auto text-danger-700"
                                                @click="$dispatch('sales-action', { action: 'correct-sale', sale })">Koreksi</x-button>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('dashboard.sales.partials.load-more')
                    </section>
                </x-tab-panel>
            @endif

            {{-- ================= Koreksi ================= --}}
            @if ($permissions['correct'])
                <x-tab-panel name="koreksi" lazy>
                    <section x-data="infiniteList({ url: 'sale-corrections' })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Koreksi penjualan">
                        <p class="text-ink-muted">Catatan penjualan yang pernah dibatalkan. Disimpan supaya tetap bisa ditelusuri.</p>

                        @include('dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum pernah ada koreksi penjualan',
                            'emptyText' => 'Bagus! Semua penjualan tercatat dengan benar.',
                            'illustration' => 'barn',
                        ])

                        <ol class="flex flex-col gap-3" x-show="!initialLoading">
                            <template x-for="correction in items" :key="correction.id">
                                <li class="flex flex-col gap-3 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return correction.animal } }">
                                        @include('dashboard.sales.partials.card-animal')
                                    </div>
                                    <p class="text-ink">
                                        Penjualan ke <strong x-text="correction.buyer.name"></strong> senilai
                                        <strong class="nums" x-text="$fmt.rupiah(correction.sale_amount)"></strong>
                                        (<span x-text="$fmt.formatDate(correction.sold_at)"></span>) dibatalkan.
                                    </p>
                                    <p class="rounded-xl bg-danger-50 p-3 text-danger-700" x-text="`Alasan: ${correction.reason}`"></p>
                                    <p class="text-sm text-ink-muted">
                                        <span x-text="$fmt.formatDateTime(correction.corrected_at)"></span>
                                        <template x-if="correction.corrected_by"><span x-text="` · oleh ${correction.corrected_by}`"></span></template>
                                        · ternak kembali <strong x-text="correction.restored_status.label"></strong>
                                    </p>
                                </li>
                            </template>
                        </ol>
                        @include('dashboard.sales.partials.load-more')
                    </section>
                </x-tab-panel>
            @endif
        </x-tabs>

        @include('dashboard.sales.partials.action-sheets')
    </div>
@endsection
