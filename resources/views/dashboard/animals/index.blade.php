{{--
    Dashboard "Ternak" list (shell). Data: GET /api/v1/animals (+ meta.status_counts),
    loaded by resources/js/pages/dashboard/animals/index.js (Alpine component "animalsIndex").
    Mobile: cards; desktop (lg): table. Filters sync to the URL (?q=&species=&status=).
--}}
@php
    $user = auth()->user();
    $canCreate = $user->can('animals.create');
    $canDelete = $user->can('animals.delete');
    $speciesChips = ['' => ['label' => 'Semua', 'icon' => 'grid'], 'cow' => ['label' => 'Sapi', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'icon' => 'goat']];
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
        <x-page-header title="Ternak" subtitle="Semua sapi dan kambing di peternakan Anda.">
            <x-slot:actions>
                @if ($canDelete)
                    <x-button variant="ghost" icon="trash" :href="route('dashboard.animals.trash')">Sampah</x-button>
                @endif
                @if ($canCreate)
                    <x-button icon="plus" :href="route('dashboard.animals.create')" class="hidden sm:inline-flex"><span>Tambah ternak</span></x-button>
                @endif
            </x-slot:actions>
        </x-page-header>

        {{-- Search --}}
        <div class="relative" role="search">
            <label for="cari-ternak" class="sr-only">Cari ternak</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-6 -translate-y-1/2 text-ink-soft" />
            <input id="cari-ternak" x-ref="search" type="search" inputmode="search" autocomplete="off" maxlength="100"
                x-model="q" @input="onSearchInput()" @keydown.enter.prevent="load()"
                placeholder="Cari nomor, nama, atau ras…"
                class="min-h-14 w-full rounded-card border-0 bg-white py-3 pr-14 pl-13 text-lg text-ink shadow-card ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
            <button type="button" x-show="q" x-cloak @click="clearSearch()"
                class="tap absolute top-1/2 right-2 grid -translate-y-1/2 place-items-center rounded-full text-ink-muted hover:bg-cream-200">
                <x-icon name="x" class="size-5" /><span class="sr-only">Hapus pencarian</span>
            </button>
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3">
            <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 scrollbar-none sm:mx-0 sm:px-0" role="group" aria-label="Jenis ternak">
                @foreach ($speciesChips as $value => $chip)
                    <button type="button" @click="setSpecies(@js($value))" :aria-pressed="species === @js($value)"
                        class="focus-ring flex min-h-12 shrink-0 items-center gap-2 rounded-full bg-white px-5 font-semibold text-ink-muted ring-1 ring-cream-300 transition hover:ring-brand-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800">
                        <x-icon :name="$chip['icon']" class="size-5" />{{ $chip['label'] }}
                    </button>
                @endforeach
            </div>
            <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 scrollbar-none sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="Status ternak">
                @foreach ($statusChips as $value => $label)
                    <button type="button" @click="setStatus(@js($value))" :aria-pressed="status === @js($value)"
                        class="focus-ring flex min-h-11 shrink-0 items-center gap-2 rounded-full bg-cream-200/70 px-4 text-sm font-semibold text-ink-muted transition hover:bg-cream-200 aria-pressed:bg-accent-100 aria-pressed:text-accent-900 aria-pressed:ring-1 aria-pressed:ring-accent-300">
                        {{ $label }}
                        <span class="nums min-w-6 rounded-full bg-white/80 px-1.5 text-xs" x-show="count(@js($value)) !== null" x-text="count(@js($value))" x-cloak></span>
                    </button>
                @endforeach
            </div>
        </div>

        <p class="text-sm font-semibold text-ink-muted" aria-live="polite" x-show="!initialLoading && !error && items.length" x-text="resultLabel" x-cloak></p>

        {{-- Loading skeleton (server-rendered at real size) --}}
        <div x-show="initialLoading" aria-busy="true">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:hidden">
                <x-skeleton variant="list-item" :count="5" />
            </div>
            <div class="hidden overflow-hidden rounded-card bg-white shadow-card lg:block">
                <x-skeleton variant="table-row" :count="6" :cols="6" :label="false" />
            </div>
        </div>

        {{-- Error --}}
        <template x-if="error && !items.length">
            <x-empty-state title="Daftar ternak belum bisa dimuat" illustration="broken-fence">
                <span x-text="error"></span>
                <x-slot:actions>
                    <x-button icon="refresh" @click="retry()">Coba lagi</x-button>
                </x-slot:actions>
            </x-empty-state>
        </template>

        {{-- First-run empty state --}}
        <template x-if="farmIsEmpty">
            <x-empty-state title="Belum ada ternak" illustration="barn">
                Daftarkan sapi atau kambing pertama Anda. Setelah itu Anda bisa mencatat timbang, kesehatan, dan memasang QR.
                @if ($canCreate)
                    <x-slot:actions>
                        <x-button icon="plus" size="lg" :href="route('dashboard.animals.create')">Tambah ternak pertama</x-button>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        </template>

        {{-- No matches --}}
        <template x-if="noMatches">
            <x-empty-state title="Tidak ada ternak yang cocok" illustration="magnifier">
                <span x-text="q.trim() ? `Tidak ada ternak dengan kata “${q.trim()}” pada pilihan ini.` : 'Belum ada ternak dengan pilihan ini.'"></span>
                <x-slot:actions>
                    <x-button variant="secondary" icon="refresh" @click="resetFilters()">Tampilkan semua ternak aktif</x-button>
                </x-slot:actions>
            </x-empty-state>
        </template>

        {{-- Mobile / tablet cards --}}
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:hidden" x-show="!initialLoading && items.length" x-cloak>
            <template x-for="animal in items" :key="animal.id">
                <li>
                    <a :href="animal.admin_url"
                        class="hover-lift focus-ring flex items-center gap-4 rounded-card border border-brand-900/6 bg-white p-3 shadow-card motion-safe:animate-fade-in">
                        <span class="relative size-20 shrink-0 overflow-hidden rounded-xl bg-cream-200">
                            <template x-if="animal.cover_photo?.thumb_url">
                                <img :src="animal.cover_photo.thumb_url" :alt="`Foto ${animal.display_name}`" class="size-full object-cover" loading="lazy" width="80" height="80">
                            </template>
                            <template x-if="!animal.cover_photo?.thumb_url">
                                <span class="grid size-full place-items-center text-brand-700/60">
                                    <x-icon name="cow" class="size-9" x-show="animal.species.value === 'cow'" />
                                    <x-icon name="goat" class="size-9" x-show="animal.species.value === 'goat'" />
                                </span>
                            </template>
                        </span>
                        <span class="flex min-w-0 flex-1 flex-col gap-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-lg font-bold text-brand-900" x-text="animal.display_name"></span>
                            </span>
                            <span class="nums text-sm font-semibold text-ink-muted" x-text="[animal.tag_number, animal.breed?.name].filter(Boolean).join(' · ')"></span>
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                                <span class="nums text-sm text-ink-muted" x-text="weightLabel(animal)"></span>
                                <span x-show="!animal.is_published" class="inline-flex items-center gap-1 text-xs font-semibold text-ink-soft"><x-icon name="eye-off" class="size-4" />Disembunyikan</span>
                            </span>
                        </span>
                        <x-icon name="chevron-right" class="size-6 shrink-0 text-ink-soft" />
                    </a>
                </li>
            </template>
        </ul>

        {{-- Desktop table --}}
        <div class="hidden overflow-hidden rounded-card border border-brand-900/6 bg-white shadow-card lg:block" x-show="!initialLoading && items.length" x-cloak>
            <table class="w-full text-left">
                <thead class="bg-cream-50 text-sm font-bold text-ink-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Ternak</th>
                        <th scope="col" class="px-4 py-3">Ras</th>
                        <th scope="col" class="px-4 py-3">Umur</th>
                        <th scope="col" class="px-4 py-3 text-right">Berat terakhir</th>
                        <th scope="col" class="px-4 py-3">Harga</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="animal in items" :key="animal.id">
                        <tr class="cursor-pointer transition hover:bg-brand-50/60" @click="window.location = animal.admin_url">
                            <td class="px-4 py-3">
                                <a :href="animal.admin_url" class="focus-ring flex items-center gap-3 rounded-lg" @click.stop>
                                    <span class="size-12 shrink-0 overflow-hidden rounded-lg bg-cream-200">
                                        <template x-if="animal.cover_photo?.thumb_url">
                                            <img :src="animal.cover_photo.thumb_url" alt="" class="size-full object-cover" loading="lazy" width="48" height="48">
                                        </template>
                                    </span>
                                    <span class="flex flex-col">
                                        <span class="font-bold text-brand-900" x-text="animal.display_name"></span>
                                        <span class="nums text-sm text-ink-muted" x-text="`${animal.species.label} · ${animal.tag_number}`"></span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3 text-ink" x-text="animal.breed?.name ?? '–'"></td>
                            <td class="px-4 py-3 text-ink" x-text="animal.age_label ?? '–'"></td>
                            <td class="nums px-4 py-3 text-right text-ink" x-text="weightLabel(animal)"></td>
                            <td class="nums px-4 py-3 text-ink" x-text="animal.price_range_label"></td>
                            <td class="px-4 py-3">
                                <span class="flex flex-col items-start gap-1">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-semibold ring-1 ring-inset" :class="toneClass(animal.status.tone)" x-text="animal.status.label"></span>
                                    <span x-show="!animal.is_published" class="inline-flex items-center gap-1 text-xs font-semibold text-ink-soft"><x-icon name="eye-off" class="size-4" />Disembunyikan</span>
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
            <x-button variant="secondary" size="lg" icon="chevron-down" x-show="hasMore" loading-when="loadingMore" @click="more()">Muat lagi</x-button>
            <p x-show="!hasMore && items.length > 5" class="text-sm text-ink-soft">Semua ternak sudah ditampilkan.</p>
        </div>

        @if ($canCreate)
            {{-- Sticky primary action on mobile --}}
            <div class="pointer-events-none fixed right-4 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-20 sm:hidden">
                <x-button icon="plus" size="lg" :href="route('dashboard.animals.create')" class="pointer-events-auto shadow-lift">Tambah ternak</x-button>
            </div>
        @endif
    </div>
@endsection
