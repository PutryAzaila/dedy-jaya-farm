{{--
    Dashboard "Ternak" list (shell). Data: GET /api/v1/animals (+ meta.status_counts),
    loaded by resources/js/pages/dashboard/animals/index.js (Alpine component "animalsIndex").
    Mobile: cards; desktop (lg): table. Filters sync to the URL (?q=&species=&status=).
    Bulk actions (only rendered for users holding the permission): show / hide on website
    (dashboard:animals:publish), move to Sampah (dashboard:animals:delete), print QR (dashboard:qr:print).
--}}
@php
    $user = auth()->user();
    $canCreate = $user->can('dashboard:animals:create');
    $canRestore = $user->can('dashboard:animals:restore');
    $canPublish = $user->can('dashboard:animals:publish');
    $canTrash = $user->can('dashboard:animals:delete');
    $canPrintQr = $user->can('dashboard:qr:print');
    $canBulk = $canPublish || $canTrash || $canPrintQr;
    $speciesOptions = ['' => 'Semua', 'cow' => ['label' => 'Sapi', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'icon' => 'goat']];
    $sortOptions = [
        'terbaru' => 'Terbaru masuk',
        'lama_belum_ditimbang' => 'Paling lama belum ditimbang',
        'nomor' => 'Nomor ternak (A–Z)',
    ];
    $statusChips = [
        'active' => 'Semua aktif',
        'available' => 'Tersedia',
        'booked' => 'Dipesan',
        'sold' => 'Terjual',
        'archived' => 'Diarsipkan',
        'all' => 'Semua',
    ];
@endphp
@extends('layouts.dashboard', [
    'title' => 'Ternak',
    'page' => 'dashboard/animals/index',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Ternak', 'url' => null]],
])

@section('content')
    <div x-data="animalsIndex" class="flex flex-col gap-5">
        <x-layout.page-header title="Ternak" subtitle="Semua sapi dan kambing di peternakan Anda.">
            <x-slot:actions>
                @if ($canCreate)
                    <x-ui.button icon="plus" :href="route('dashboard.animals.create')" class="hidden sm:inline-flex"><span>Tambah ternak</span></x-ui.button>
                @endif
            </x-slot:actions>
        </x-layout.page-header>

        {{-- Search --}}
        <x-form.search name="q" id="cari-ternak" label="Cari ternak" size="lg" class="max-w-2xl" placeholder="Cari nomor / nama / ras"
            x-model="q" loading="initialLoading" @search="q = $event.detail.q; load()" />

        {{-- Filters --}}
        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,16rem)] sm:items-end">
                <x-form.segmented name="species" label="Jenis ternak" hide-label :options="$speciesOptions" x-model="species" @change="load()" />
                <x-form.select name="sort" id="urutkan-ternak" label="Urutkan" :options="$sortOptions" value="terbaru" x-model="sort" @change="sort = $event.detail.value; sortColumn = null; load()" />
            </div>
            <x-ui.scroll-row label="Status ternak" class="gap-2">
                @foreach ($statusChips as $value => $label)
                    <button type="button" @click="setStatus(@js($value))" :aria-pressed="status === @js($value)"
                        class="focus-ring flex min-h-11 shrink-0 items-center gap-2 rounded-full bg-cream-200/70 px-4 text-sm font-semibold text-ink-muted transition hover:bg-cream-200 aria-pressed:bg-accent-100 aria-pressed:text-accent-900 aria-pressed:ring-1 aria-pressed:ring-accent-300">
                        {{ $label }}
                        <span class="nums min-w-6 rounded-full bg-white/80 px-1.5 text-xs" x-show="count(@js($value)) !== null" x-text="count(@js($value))" x-cloak></span>
                    </button>
                @endforeach
            </x-ui.scroll-row>
        </div>

        <div class="flex min-h-12 flex-wrap items-center gap-x-4 gap-y-1" x-show="!initialLoading && !error && items.length" x-cloak>
            @if ($canBulk)
                <div class="-ml-3 flex items-center">
                    <x-form.select-box checked="allSelected(items)" toggle="toggleAll(items)" indeterminate="someSelected(items)" label="'Pilih semua di halaman ini'" />
                    <span class="text-sm font-semibold text-brand-900" aria-hidden="true">Pilih semua di halaman ini</span>
                </div>
            @endif
            <p class="text-sm font-semibold text-ink-muted" aria-live="polite" x-text="resultLabel"></p>
        </div>

        {{-- Loading skeleton (server-rendered at real size) --}}
        <div x-show="initialLoading" aria-busy="true">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:hidden">
                <x-ui.skeleton variant="list-item" :count="5" />
            </div>
            <div class="hidden overflow-hidden rounded-card bg-white shadow-card lg:block">
                <x-ui.skeleton variant="table-row" :count="6" :cols="6" :label="false" />
            </div>
        </div>

        {{-- Error --}}
        <template x-if="error && !items.length">
            <x-ui.empty-state title="Daftar ternak belum bisa dimuat" illustration="broken-fence">
                <span x-text="error"></span>
                <x-slot:actions>
                    <x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        </template>

        {{-- First-run empty state --}}
        <template x-if="farmIsEmpty">
            <x-ui.empty-state title="Belum ada ternak" illustration="barn">
                Daftarkan sapi atau kambing pertama Anda. Setelah itu Anda bisa mencatat timbang, kesehatan, dan memasang QR.
                @if ($canCreate)
                    <x-slot:actions>
                        <x-ui.button icon="plus" size="lg" :href="route('dashboard.animals.create')">Tambah ternak pertama</x-ui.button>
                    </x-slot:actions>
                @endif
            </x-ui.empty-state>
        </template>

        {{-- No matches --}}
        <template x-if="noMatches">
            <x-ui.empty-state title="Tidak ada ternak yang cocok" illustration="magnifier">
                <span x-text="q.trim() ? `Tidak ada ternak dengan kata “${q.trim()}” pada pilihan ini.` : 'Belum ada ternak dengan pilihan ini.'"></span>
                <x-slot:actions>
                    <x-ui.button variant="secondary" icon="refresh" @click="resetFilters()">Tampilkan semua ternak aktif</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        </template>

        {{-- Mobile / tablet cards --}}
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:hidden" x-show="!initialLoading && items.length" x-cloak>
            <template x-for="animal in items" :key="animal.id">
                <li class="relative">
                    @if ($canBulk)
                        <x-form.select-box class="absolute top-1 left-1 z-10" checked="isSelected(animal.id)" toggle="toggleSelected(animal.id)" label="`Pilih ${animal.tag_number}`" />
                    @endif
                    <a :href="animal.admin_url" @if ($canBulk) :class="isSelected(animal.id) ? 'ring-2 ring-brand-600 border-brand-600' : ''" @endif
                        class="hover-lift focus-ring flex items-center gap-4 rounded-card border border-brand-900/6 bg-white p-3 shadow-card motion-safe:animate-fade-in {{ $canBulk ? 'pl-12' : '' }}">
                        <span class="relative size-20 shrink-0 overflow-hidden rounded-xl bg-cream-200">
                            <template x-if="animal.cover_photo?.thumb_url">
                                <img :src="animal.cover_photo.thumb_url" :alt="`Foto ${animal.display_name}`" class="size-full object-cover" loading="lazy" width="80" height="80">
                            </template>
                            <template x-if="!animal.cover_photo?.thumb_url">
                                <span class="grid size-full place-items-center text-brand-700/60">
                                    <x-ui.icon name="cow" class="size-9" x-show="animal.species.value === 'cow'" />
                                    <x-ui.icon name="goat" class="size-9" x-show="animal.species.value === 'goat'" />
                                </span>
                            </template>
                        </span>
                        <span class="flex min-w-0 flex-1 flex-col gap-1">
                            <span class="nums truncate text-xl font-bold text-brand-900" x-text="animal.tag_number"></span>
                            <span class="truncate text-sm font-semibold text-ink-muted" x-text="subtitle(animal)"></span>
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                                <span class="nums text-sm text-ink-muted" x-text="weightLabel(animal)"></span>
                                <span x-show="!animal.is_published" class="inline-flex items-center gap-1 text-xs font-semibold text-ink-muted"><x-ui.icon name="eye-off" class="size-4" />Disembunyikan</span>
                            </span>
                            <span x-show="attention(animal)" class="inline-flex items-center gap-1.5 text-sm font-semibold text-warn-700">
                                <span class="size-2 shrink-0 rounded-full bg-warn-600" aria-hidden="true"></span><span x-text="attention(animal)"></span>
                            </span>
                        </span>
                        <x-ui.icon name="chevron-right" class="size-6 shrink-0 text-ink-soft" />
                    </a>
                </li>
            </template>
        </ul>

        {{-- Desktop table --}}
        <div class="hidden overflow-x-auto rounded-card border border-brand-900/6 bg-white shadow-card lg:block" x-show="!initialLoading && items.length" x-cloak>
            <table class="w-full text-left">
                <thead class="bg-cream-50 text-sm font-bold text-ink-muted">
                    <tr>
                        @if ($canBulk)
                            <th scope="col" class="w-14 py-1 pl-2">
                                <x-form.select-box checked="allSelected(items)" toggle="toggleAll(items)" indeterminate="someSelected(items)" label="'Pilih semua di halaman ini'" />
                            </th>
                        @endif
                        <th scope="col" class="px-4 py-3" :aria-sort="ariaSort('tag_number') !== 'none' ? ariaSort('tag_number') : ariaSort('name')">
                            <span class="flex items-center gap-1">
                                <button type="button" class="focus-ring inline-flex min-h-10 items-center gap-1 rounded-lg px-2 -mx-2 hover:text-brand-900" @click="sortBy('tag_number')">Nomor tag <span class="text-xs" aria-hidden="true" x-text="sortIcon('tag_number')"></span></button>
                                <span aria-hidden="true">/</span>
                                <button type="button" class="focus-ring inline-flex min-h-10 items-center gap-1 rounded-lg px-2 hover:text-brand-900" @click="sortBy('name')">Nama <span class="text-xs" aria-hidden="true" x-text="sortIcon('name')"></span></button>
                            </span>
                        </th>
                        @foreach ([['breed', 'Ras', ''], ['age', 'Umur', ''], ['weight', 'Berat terakhir', 'justify-end text-right'], ['price', 'Harga', ''], ['arrived_at', 'Tanggal masuk', ''], ['status', 'Status', '']] as [$column, $label, $align])
                            <th scope="col" class="px-4 py-3 {{ $align !== '' ? 'text-right' : '' }}" :aria-sort="ariaSort('{{ $column }}')">
                                <button type="button" class="focus-ring inline-flex min-h-10 items-center gap-1 rounded-lg px-2 -mx-2 hover:text-brand-900" @click="sortBy('{{ $column }}')">{{ $label }} <span class="text-xs" aria-hidden="true" x-text="sortIcon('{{ $column }}')"></span></button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="animal in items" :key="animal.id">
                        <tr class="cursor-pointer transition hover:bg-brand-50/60" @if ($canBulk) :class="isSelected(animal.id) && 'bg-brand-50'" @endif @click="window.location = animal.admin_url">
                            @if ($canBulk)
                                <td class="py-1 pl-2">
                                    <x-form.select-box checked="isSelected(animal.id)" toggle="toggleSelected(animal.id)" label="`Pilih ${animal.tag_number}`" />
                                </td>
                            @endif
                            <td class="px-4 py-3">
                                <a :href="animal.admin_url" class="focus-ring flex items-center gap-3 rounded-lg" @click.stop>
                                    <span class="size-12 shrink-0 overflow-hidden rounded-lg bg-cream-200">
                                        <template x-if="animal.cover_photo?.thumb_url">
                                            <img :src="animal.cover_photo.thumb_url" alt="" class="size-full object-cover" loading="lazy" width="48" height="48">
                                        </template>
                                    </span>
                                    <span class="flex flex-col">
                                        <span class="nums font-bold text-brand-900" x-text="animal.tag_number"></span>
                                        <span class="text-sm text-ink-muted" x-text="`${animal.species.label}${animal.name && animal.name !== animal.tag_number ? ' · ' + animal.name : ''}`"></span>
                                        <span x-show="attention(animal)" class="inline-flex items-center gap-1.5 text-xs font-semibold text-warn-700"><span class="size-2 rounded-full bg-warn-600" aria-hidden="true"></span><span x-text="attention(animal)"></span></span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3 text-ink" x-text="animal.breed?.name ?? '–'"></td>
                            <td class="px-4 py-3 text-ink" x-text="animal.age_label ?? '–'"></td>
                            <td class="nums px-4 py-3 text-right text-ink" x-text="weightLabel(animal)"></td>
                            <td class="nums px-4 py-3 text-ink" x-text="animal.price_range_label"></td>
                            <td class="nums px-4 py-3 text-ink" x-text="animal.arrived_at ? $fmt.formatDate(animal.arrived_at) : '–'"></td>
                            <td class="px-4 py-3">
                                <span class="flex flex-col items-start gap-1">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                                    <span x-show="!animal.is_published" class="inline-flex items-center gap-1 text-xs font-semibold text-ink-muted"><x-ui.icon name="eye-off" class="size-4" />Disembunyikan</span>
                                </span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Load more --}}
        <div class="flex flex-col items-center gap-2" x-show="!initialLoading && items.length" x-cloak>
            <p x-show="error && items.length" class="text-danger-700" x-text="error"></p>
            <x-ui.button variant="secondary" size="lg" icon="chevron-down" x-show="hasMore" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
            <p x-show="!hasMore && items.length > 5" class="text-sm text-ink-muted">Semua ternak sudah ditampilkan.</p>
        </div>

        @if ($canRestore)
            <p class="text-center"><a href="{{ route('dashboard.animals.trash') }}" class="focus-ring inline-flex min-h-12 items-center gap-2 rounded-control px-4 text-sm font-semibold text-ink-muted hover:bg-cream-200"><x-ui.icon name="trash" class="size-5" />Lihat sampah (ternak yang dihapus)</a></p>
        @endif

        @if ($canCreate)
            {{-- Sticky primary action on mobile --}}
            <div class="pointer-events-none fixed right-4 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-20 sm:hidden" x-show="!selectedIds.length">
                <x-ui.button icon="plus" size="lg" :href="route('dashboard.animals.create')" class="pointer-events-auto shadow-lift">Tambah ternak</x-ui.button>
            </div>
        @endif

        @if ($canBulk)
            <x-ui.selection-bar noun="ternak">
                @if ($canPublish)
                    <x-ui.button size="sm" variant="accent" icon="eye" data-bulk-action="publish" @click="bulkPublish(true)">Tampilkan di website</x-ui.button>
                    <x-ui.button size="sm" variant="secondary" icon="eye-off" data-bulk-action="hide" @click="bulkPublish(false)">Sembunyikan</x-ui.button>
                @endif
                @if ($canPrintQr)
                    <x-ui.button size="sm" variant="secondary" icon="printer" data-bulk-action="print-qr" data-print-url="{{ route('dashboard.qr.print') }}" @click="bulkPrintQr($el.dataset.printUrl)">Cetak QR</x-ui.button>
                @endif
                @if ($canTrash)
                    <x-ui.button size="sm" variant="danger" icon="trash" data-bulk-action="trash" @click="bulkTrash()">Pindahkan ke Sampah</x-ui.button>
                @endif
            </x-ui.selection-bar>
        @endif
    </div>
@endsection
