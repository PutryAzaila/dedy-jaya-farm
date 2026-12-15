{{--
    /dashboard/penjualan — Booking & Penjualan (shell). Data: /api/v1/sales-overview, booking-requests, bookings,
    sales, sale-corrections, loaded by resources/js/pages/dashboard/sales/index.js. Actions open the shared
    sheets in dashboard.sales.partials.action-sheets.

    @var array<string, array{label: string, icon: string, count?: int|null}> $tabs   visible tabs (filtered by permission)
    @var array<string, string>                                              $monthOptions  ['' => 'Semua bulan', '2026-12' => 'Desember 2026', …]
    @var array{requests: bool, bookings: bool, sales: bool, corrections: bool} $permissions  tab (view) permissions; actions use @can / $store.auth.can
--}}
@php
    $chip = 'tap inline-flex shrink-0 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 transition focus-ring';
    $chipOn = 'bg-brand-800 text-white ring-brand-800';
    $chipOff = 'bg-white text-brand-800 ring-cream-300 hover:bg-brand-50';
    $menuItem = 'tap flex w-full items-center gap-2 rounded-lg px-3 text-left font-semibold hover:bg-cream-100 focus-ring';
    $speciesOptions = ['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing'];
    $card = 'flex min-w-0 flex-col gap-4 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6 motion-safe:animate-fade-up';
@endphp
@extends('layouts.dashboard', [
    'title' => 'Booking & Penjualan',
    'page' => 'dashboard/sales/index',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Booking & Penjualan', 'url' => null]],
    'back' => url('/dashboard'),
])

@section('content')
    <div x-data="salesPage({ permissions: @js($permissions) })" class="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-5">
        <x-layout.page-header title="Booking & Penjualan" subtitle="Pesanan masuk, booking yang menunggu pelunasan, dan ternak yang sudah laku.">
            @can('dashboard:sales:create')
                <x-slot:actions>
                    <x-ui.button size="lg" icon="plus" class="w-full sm:w-auto" @click="$dispatch('sales-action', { action: 'new-sale' })">Jual ternak</x-ui.button>
                </x-slot:actions>
            @endcan
        </x-layout.page-header>

        {{-- Summary strip: compact, the work list stays within the first screen --}}
        <section aria-label="Ringkasan" class="grid grid-cols-2 gap-2 lg:grid-cols-4 lg:gap-3" aria-live="polite">
            <template x-if="loadingOverview">
                <div class="contents"><x-ui.skeleton variant="stat" :count="4" /></div>
            </template>
            <template x-if="!loadingOverview && overview">
                <div class="contents" x-reveal.stagger>
                    @if ($permissions['requests'])
                        <a href="#permintaan" class="hover-lift focus-ring flex min-w-0 items-center gap-3 rounded-card bg-white p-3 shadow-card ring-1 ring-brand-900/6">
                            <span class="nums text-3xl font-extrabold text-brand-900" x-text="overview.pending_requests"></span>
                            <span class="flex min-w-0 flex-col leading-tight">
                                <span class="text-sm font-semibold text-brand-900">Permintaan baru</span>
                                <span class="text-sm text-ink-muted" x-text="overview.pending_requests ? 'Perlu dibalas' : 'Tidak ada'"></span>
                            </span>
                        </a>
                    @endif
                    @if ($permissions['bookings'])
                        <a href="#booking" class="hover-lift focus-ring flex min-w-0 items-center gap-3 rounded-card bg-white p-3 shadow-card ring-1 ring-brand-900/6">
                            <span class="nums text-3xl font-extrabold text-accent-800" x-text="overview.active_bookings"></span>
                            <span class="flex min-w-0 flex-col leading-tight">
                                <span class="text-sm font-semibold text-brand-900">Booking aktif</span>
                                <span class="text-sm" :class="overview.expiring_bookings ? 'font-bold text-danger-700' : 'text-ink-muted'"
                                    x-text="overview.expiring_bookings ? `${overview.expiring_bookings} hampir lewat batas` : 'Semua aman'"></span>
                            </span>
                        </a>
                    @endif
                    @if ($permissions['sales'])
                        <a href="#terjual" class="hover-lift focus-ring flex min-w-0 items-center gap-3 rounded-card bg-white p-3 shadow-card ring-1 ring-brand-900/6">
                            <span class="nums text-3xl font-extrabold text-brand-800" x-text="overview.sales_this_month"></span>
                            <span class="flex min-w-0 flex-col leading-tight">
                                <span class="text-sm font-semibold text-brand-900">Terjual bulan ini</span>
                                <span class="truncate text-sm text-ink-muted" x-text="overview.revenue_this_month !== null ? $fmt.rupiahShort(overview.revenue_this_month) : `${overview.sales_total} ekor total`"></span>
                            </span>
                        </a>
                    @endif
                    <template x-if="overview.active_down_payment !== null">
                        <div class="flex min-w-0 flex-col justify-center gap-0.5 rounded-card bg-brand-800 p-3 text-white shadow-card">
                            <span class="text-sm font-semibold leading-tight">DP dipegang</span>
                            <span class="nums whitespace-nowrap text-2xl font-extrabold leading-tight"
                                x-text="$fmt.rupiahShort(overview.active_down_payment)"
                                :title="$fmt.rupiah(overview.active_down_payment)"></span>
                            <span class="truncate text-sm leading-tight text-brand-100">Dari booking aktif</span>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="!loadingOverview && overviewError">
                <div class="col-span-full flex flex-col items-start gap-3 rounded-card bg-white p-4 shadow-card ring-1 ring-danger-100 sm:flex-row sm:items-center" role="alert">
                    <p class="flex-1 font-semibold text-danger-700">Ringkasan gagal dimuat. Periksa sinyal internet Anda.</p>
                    <x-ui.button variant="secondary" icon="refresh" @click="loadingOverview = true; loadOverview()">Coba lagi</x-ui.button>
                </div>
            </template>
        </section>

        <template x-if="overview && !overview.booking_requests_enabled && permissions.requests">
            <x-ui.alert tone="info" title="Booking lewat website sedang mati">
                Pembeli hanya bisa memesan lewat WhatsApp. Jika ingin pembeli bisa mengisi formulir booking di website, nyalakan di Pengaturan.
                @can('dashboard:settings:update')
                    <x-slot:actions><x-ui.button variant="secondary" size="sm" icon="settings" :href="url('/dashboard/pengaturan#booking')">Buka Pengaturan</x-ui.button></x-slot:actions>
                @endcan
            </x-ui.alert>
        </template>

        <x-ui.tabs :tabs="$tabs" id="penjualan" sticky>
            {{-- ================= Permintaan ================= --}}
            @if ($permissions['requests'])
                <x-ui.tab-panel name="permintaan" lazy>
                    <section x-data="infiniteList({ url: 'booking-requests', params: { status: 'pending' } })" @sales-changed.window="reload()"
                        class="flex flex-col gap-4" aria-label="Permintaan booking">
                        <p class="max-w-2xl text-ink-muted">Dari pembeli yang mengisi formulir “Ajukan booking” di website. Hubungi lewat WhatsApp, lalu terima booking setelah DP masuk.</p>
                        <x-form.segmented name="status_permintaan" label="Status permintaan" hide-label value="pending" :columns="3"
                            :options="['pending' => 'Menunggu', 'confirmed' => 'Diterima', 'rejected' => 'Ditolak']"
                            @change="setParams({ status: $event.target.value })" />

                        @include('pages.dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum ada permintaan',
                            'emptyText' => 'Permintaan booking dari website akan muncul di sini. Pembeli juga bisa langsung chat WhatsApp.',
                            'illustration' => 'empty-box',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="request in items" :key="request.id">
                                <article class="{{ $card }}">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return request.animal } }">
                                        @include('pages.dashboard.sales.partials.card-animal')
                                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="$sales.toneClass(request.status.tone)" x-text="request.status.label"></span>
                                    </div>
                                    <div class="flex min-w-0 flex-col gap-1" x-data="{ showAddress: false }">
                                        <p class="font-bold break-words text-brand-900" x-text="request.buyer.name"></p>
                                        <p class="nums text-ink-muted" x-text="request.buyer.whatsapp_display"></p>
                                        <template x-if="request.buyer.address">
                                            <div class="text-sm text-ink-muted">
                                                <p :class="showAddress ? '' : 'line-clamp-1'" x-text="request.buyer.address"></p>
                                                <button type="button" class="focus-ring inline-flex min-h-11 items-center rounded font-semibold text-brand-700 underline-offset-2 hover:underline"
                                                    @click="showAddress = !showAddress" x-text="showAddress ? 'Ringkas alamat' : 'Lihat alamat lengkap'"></button>
                                            </div>
                                        </template>
                                        <template x-if="request.message"><p class="mt-1 rounded-xl bg-cream-100 p-3 break-words italic" x-text="`“${request.message}”`"></p></template>
                                        <p class="text-sm text-ink-soft" x-text="`Masuk ${$fmt.timeAgo(request.created_at)}`"></p>
                                        <template x-if="request.rejection_reason"><p class="text-sm text-danger-700" x-text="`Alasan ditolak: ${request.rejection_reason}`"></p></template>
                                    </div>
                                    <template x-if="request.status.value === 'pending' && !request.can_confirm">
                                        <p class="rounded-xl bg-warn-50 p-3 text-sm font-semibold text-warn-700">Ternak ini sudah tidak tersedia. Kabari pembeli, lalu tolak permintaannya.</p>
                                    </template>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.button variant="whatsapp" icon="whatsapp" ::href="request.buyer.whatsapp_url" href="#" target="_blank" rel="noopener">Chat pembeli</x-ui.button>
                                        <template x-if="request.status.value === 'pending'">
                                            <div class="ml-auto flex items-center gap-2">
                                                @can('dashboard:booking-requests:confirm')
                                                    <x-ui.button variant="accent" icon="check" ::disabled="!request.can_confirm"
                                                        @click="$dispatch('sales-action', { action: 'confirm-request', request })">Terima booking</x-ui.button>
                                                @endcan
                                                @can('dashboard:booking-requests:reject')
                                                    <x-sales.card-menu>
                                                        <button type="button" role="menuitem" class="{{ $menuItem }} text-danger-700 hover:bg-danger-50"
                                                            @click="open = false; $dispatch('sales-action', { action: 'reject-request', request })"><x-ui.icon name="x" class="size-5" /> Tolak permintaan</button>
                                                    </x-sales.card-menu>
                                                @endcan
                                            </div>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('pages.dashboard.sales.partials.load-more')
                    </section>
                </x-ui.tab-panel>
            @endif

            {{-- ================= Booking aktif ================= --}}
            @if ($permissions['bookings'])
                <x-ui.tab-panel name="booking" lazy>
                    <section x-data="infiniteList({ url: 'bookings', params: {} })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Booking aktif">
                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                            <x-form.search name="q_booking" label="Cari booking" placeholder="Nama pembeli atau nomor ternak" loading="busy"
                                @search="setParams({ q: $event.detail.q || null })" />
                            <x-form.segmented name="species_booking" label="Jenis ternak" hide-label value="" :options="$speciesOptions" :columns="3"
                                @change="setParams({ species: $event.target.value || null })" class="lg:w-80" />
                        </div>
                        <x-ui.scroll-row label="Saring booking">
                            <button type="button" class="{{ $chip }}" :class="params.filter === 'expiring' ? @js('bg-danger-600 text-white ring-danger-600') : @js($chipOff)"
                                :aria-pressed="params.filter === 'expiring'" @click="setParams({ filter: params.filter === 'expiring' ? null : 'expiring' })">
                                <x-ui.icon name="clock" class="size-4" /> Hampir / lewat batas waktu
                            </button>
                        </x-ui.scroll-row>

                        @include('pages.dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Tidak ada booking aktif',
                            'emptyText' => 'Booking dibuat dari halaman ternak (tab Booking & Jual) atau dari permintaan pembeli.',
                            'illustration' => 'barn',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="booking in items" :key="booking.id">
                                <article class="{{ $card }} border-l-4"
                                    :class="{ 'border-danger-600': booking.urgency === 'expired', 'border-warn-600': booking.urgency === 'soon', 'border-accent-400': booking.urgency === 'normal' }">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return booking.animal } }">
                                        @include('pages.dashboard.sales.partials.card-animal')
                                    </div>
                                    <p class="inline-flex w-fit max-w-full items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset"
                                        :class="$sales.toneClass($sales.deadline(booking).tone)">
                                        <x-ui.icon name="clock" class="size-4 shrink-0" /><span x-text="$sales.deadline(booking).label"></span>
                                    </p>
                                    <dl class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                                        <div class="min-w-0"><dt class="text-sm text-ink-muted">Pembeli</dt><dd class="font-bold break-words text-brand-900" x-text="booking.buyer.name"></dd>
                                            <dd class="nums text-sm text-ink-muted" x-text="booking.buyer.whatsapp_display"></dd></div>
                                        <div class="min-w-0"><dt class="text-sm text-ink-muted">DP diterima</dt><dd class="nums text-lg font-extrabold text-accent-800" x-text="$fmt.rupiah(booking.down_payment)"></dd>
                                            <dd class="text-sm text-ink-muted" x-text="`Sejak ${$fmt.formatDate(booking.booked_at)}`"></dd></div>
                                    </dl>
                                    <template x-if="booking.note"><p class="rounded-xl bg-cream-100 p-3 text-sm break-words" x-text="booking.note"></p></template>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.button variant="whatsapp" icon="whatsapp" ::href="booking.buyer.whatsapp_url" href="#" target="_blank" rel="noopener">Chat</x-ui.button>
                                        @can('dashboard:sales:create')
                                            <x-ui.button icon="cash" class="ml-auto" @click="$dispatch('sales-action', { action: 'sell', animal: booking.animal, booking })">Tandai terjual</x-ui.button>
                                        @endcan
                                        @canany(['dashboard:bookings:extend', 'dashboard:bookings:cancel'])
                                            <x-sales.card-menu>
                                                @can('dashboard:bookings:extend')
                                                    <button type="button" role="menuitem" class="{{ $menuItem }}"
                                                        @click="open = false; $dispatch('sales-action', { action: 'edit-booking', booking })"><x-ui.icon name="edit" class="size-5" /> Ubah / perpanjang</button>
                                                @endcan
                                                @can('dashboard:bookings:cancel')
                                                    <button type="button" role="menuitem" class="{{ $menuItem }} text-danger-700 hover:bg-danger-50"
                                                        @click="open = false; $dispatch('sales-action', { action: 'cancel-booking', booking })"><x-ui.icon name="x" class="size-5" /> Batalkan booking</button>
                                                @endcan
                                            </x-sales.card-menu>
                                        @endcanany
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('pages.dashboard.sales.partials.load-more')
                    </section>
                </x-ui.tab-panel>
            @endif

            {{-- ================= Terjual ================= --}}
            @if ($permissions['sales'])
                <x-ui.tab-panel name="terjual" lazy>
                    <section x-data="infiniteList({ url: 'sales', params: {} })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Ternak terjual">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_14rem_20rem] lg:items-end">
                            <x-form.search name="q_terjual" label="Cari penjualan" placeholder="Nama pembeli atau nomor ternak" loading="busy" class="md:col-span-2 lg:col-span-1"
                                @search="setParams({ q: $event.detail.q || null })" />
                            <x-form.select name="month_terjual" label="Bulan" value="" :options="$monthOptions" @change="setParams({ month: $event.detail.value || null })" />
                            <x-form.segmented name="species_terjual" label="Jenis ternak" hide-label value="" :options="$speciesOptions" :columns="3"
                                @change="setParams({ species: $event.target.value || null })" />
                        </div>

                        @include('pages.dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum ada penjualan',
                            'emptyText' => 'Ternak yang ditandai terjual akan tercatat di sini lengkap dengan pembelinya.',
                            'illustration' => 'cow',
                        ])

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" x-show="!initialLoading">
                            <template x-for="sale in items" :key="sale.id">
                                <article class="{{ $card }} border-l-4 border-brand-600">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return sale.animal } }">
                                        @include('pages.dashboard.sales.partials.card-animal')
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-800 ring-1 ring-inset ring-brand-200">
                                            <x-ui.icon name="check" class="size-3.5" /> Terjual
                                        </span>
                                    </div>
                                    <dl class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                                        <div class="min-w-0"><dt class="text-sm text-ink-muted">Pembeli</dt><dd class="font-bold break-words text-brand-900" x-text="sale.buyer.name"></dd>
                                            <dd class="text-sm text-ink-muted" x-text="$fmt.formatDate(sale.sold_at)"></dd></div>
                                        <div class="min-w-0"><dt class="text-sm text-ink-muted">Harga jual</dt><dd class="nums text-lg font-extrabold text-brand-800" x-text="$fmt.rupiah(sale.sale_amount)"></dd>
                                            <template x-if="sale.down_payment"><dd class="nums text-sm text-ink-muted" x-text="`DP ${$fmt.rupiah(sale.down_payment)} · sisa ${$fmt.rupiah(sale.remaining_amount)}`"></dd></template></div>
                                    </dl>
                                    <template x-if="sale.note"><p class="rounded-xl bg-cream-100 p-3 text-sm break-words" x-text="sale.note"></p></template>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.button variant="whatsapp" icon="whatsapp" @click="$dispatch('sales-action', { action: 'receipt', receipt: sale.receipt, title: 'Kirim bukti penjualan' })">Kirim bukti</x-ui.button>
                                        <template x-if="sale.can_correct">
                                            <div class="ml-auto">
                                                <x-sales.card-menu>
                                                    <button type="button" role="menuitem" class="{{ $menuItem }} text-danger-700 hover:bg-danger-50"
                                                        @click="open = false; $dispatch('sales-action', { action: 'correct-sale', sale })"><x-ui.icon name="undo" class="size-5" /> Batalkan penjualan (salah catat)</button>
                                                </x-sales.card-menu>
                                            </div>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>
                        @include('pages.dashboard.sales.partials.load-more')
                    </section>
                </x-ui.tab-panel>
            @endif

            {{-- ================= Koreksi ================= --}}
            @if ($permissions['corrections'])
                <x-ui.tab-panel name="koreksi" lazy>
                    <section x-data="infiniteList({ url: 'sale-corrections' })" @sales-changed.window="reload()" class="flex flex-col gap-4" aria-label="Koreksi penjualan">
                        <p class="text-ink-muted">Penjualan yang pernah dibatalkan karena salah catat. Disimpan supaya tetap bisa ditelusuri.</p>

                        @include('pages.dashboard.sales.partials.list-states', [
                            'emptyTitle' => 'Belum pernah ada penjualan yang dibatalkan',
                            'emptyText' => 'Bagus! Semua penjualan tercatat dengan benar.',
                            'illustration' => 'barn',
                        ])

                        <ol class="flex flex-col gap-3" x-show="!initialLoading">
                            <template x-for="correction in items" :key="correction.id">
                                <li class="flex min-w-0 flex-col gap-3 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                                    <div class="flex items-start gap-3" x-data="{ get animal() { return correction.animal } }">
                                        @include('pages.dashboard.sales.partials.card-animal')
                                    </div>
                                    <p class="text-ink">
                                        Penjualan ke <strong x-text="correction.buyer.name"></strong> senilai
                                        <strong class="nums" x-text="$fmt.rupiah(correction.sale_amount)"></strong>
                                        (<span x-text="$fmt.formatDate(correction.sold_at)"></span>) dibatalkan.
                                    </p>
                                    <p class="rounded-xl bg-danger-50 p-3 break-words text-danger-700" x-text="`Alasan: ${correction.reason}`"></p>
                                    <p class="text-sm text-ink-muted">
                                        <span x-text="$fmt.formatDateTime(correction.corrected_at)"></span>
                                        <template x-if="correction.corrected_by"><span x-text="` · oleh ${correction.corrected_by}`"></span></template>
                                        · ternak kembali <strong x-text="correction.restored_status.label"></strong>
                                    </p>
                                </li>
                            </template>
                        </ol>
                        @include('pages.dashboard.sales.partials.load-more')
                    </section>
                </x-ui.tab-panel>
            @endif
        </x-ui.tabs>

        @include('pages.dashboard.sales.partials.action-sheets')
    </div>
@endsection
