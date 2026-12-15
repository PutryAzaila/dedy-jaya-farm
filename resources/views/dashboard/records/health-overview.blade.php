@extends('layouts.dashboard', [
    'title' => 'Kesehatan & Jadwal',
    'page' => 'dashboard/records/health-overview',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Kesehatan & Jadwal']],
])

@section('content')
    <div x-data="healthOverview" class="flex flex-col gap-6">
        <x-page-header title="Kesehatan & Jadwal" subtitle="Vaksin, obat cacing, vitamin dan perawatan semua ternak. Yang terlambat ada paling depan.">
            <x-slot:actions>
                <x-button icon="plus" href="{{ route('dashboard.records.health') }}">Catat kesehatan</x-button>
                <x-button variant="secondary" icon="calendar" href="{{ route('dashboard.records.health', ['jadwal' => 1]) }}">Buat jadwal</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Group tiles with counts --}}
        <div class="-mx-4 overflow-x-auto px-4 scrollbar-none sm:mx-0 sm:px-0">
            <div role="tablist" aria-label="Kelompok jadwal" class="grid min-w-[40rem] grid-cols-5 gap-2 sm:min-w-0">
                @php
                    $groupStyles = [
                        'overdue' => ['Terlambat', 'alert', 'text-danger-700', 'aria-selected:ring-danger-600 aria-selected:bg-danger-50'],
                        'today' => ['Hari ini', 'clock', 'text-warn-700', 'aria-selected:ring-warn-600 aria-selected:bg-warn-50'],
                        'week' => ['Minggu ini', 'calendar', 'text-info-700', 'aria-selected:ring-info-600 aria-selected:bg-info-50'],
                        'upcoming' => ['Mendatang', 'calendar', 'text-ink-muted', 'aria-selected:ring-brand-700 aria-selected:bg-brand-50'],
                        'done' => ['Selesai', 'check-circle', 'text-success-700', 'aria-selected:ring-success-600 aria-selected:bg-success-50'],
                    ];
                @endphp
                @foreach ($groupStyles as $key => [$label, $icon, $color, $selected])
                    <button type="button" role="tab" @click="setGroup('{{ $key }}')" :aria-selected="(group === '{{ $key }}').toString()" aria-selected="false"
                        class="focus-ring flex min-h-20 flex-col items-start justify-between gap-1 rounded-2xl bg-white p-3 text-left ring-1 ring-line transition aria-selected:ring-2 {{ $selected }}">
                        <span class="flex items-center gap-1.5 text-sm font-bold {{ $color }}"><x-icon :name="$icon" class="size-4" />{{ $label }}</span>
                        <span class="nums text-2xl font-bold text-brand-900">
                            <span x-show="counts !== null" x-text="countFor('{{ $key }}')" x-cloak></span>
                            <span x-show="counts === null && !countsError" class="skeleton inline-block h-7 w-8 align-middle" aria-hidden="true"></span>
                            <span x-show="countsError" x-cloak class="text-base text-ink-soft">–</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex gap-2" role="group" aria-label="Jenis ternak">
                @foreach (['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing'] as $value => $label)
                    <button type="button" @click="setSpecies(@js($value))" :aria-pressed="(species === @js($value)).toString()"
                        class="focus-ring min-h-11 rounded-full bg-white px-4 font-semibold text-brand-900 ring-1 ring-cream-300 transition aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800">{{ $label }}</button>
                @endforeach
            </div>
            <div class="relative flex-1 sm:max-w-xs sm:ml-auto">
                <label for="cari-jadwal" class="sr-only">Cari nomor atau nama ternak</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-ink-soft" />
                <input id="cari-jadwal" type="search" x-model="q" @input="onSearch()" placeholder="Cari nomor / nama ternak"
                    class="min-h-12 w-full rounded-control border-0 bg-white pr-3 pl-11 shadow-sm ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
            </div>
        </div>

        <section aria-live="polite" class="flex flex-col gap-3">
            <h2 class="sr-only" x-text="current?.label"></h2>

            {{-- Skeleton --}}
            <div x-show="loading" aria-busy="true" class="flex flex-col gap-3">
                <x-skeleton variant="list-item" :count="4" />
            </div>

            {{-- Error --}}
            <template x-if="!loading && error">
                <x-empty-state title="Jadwal belum bisa dimuat" illustration="broken-fence">
                    <span x-text="error"></span>
                    <x-slot:actions><x-button icon="refresh" @click="refresh()">Coba lagi</x-button></x-slot:actions>
                </x-empty-state>
            </template>

            {{-- Empty --}}
            <template x-if="isEmpty">
                <div class="flex flex-col items-center gap-3 rounded-card bg-white px-6 py-10 text-center ring-1 ring-line motion-safe:animate-fade-in">
                    <x-illustration name="barn" class="w-36 sm:w-44" />
                    <h3 class="text-xl font-bold text-brand-900" x-text="current.emptyTitle"></h3>
                    <p class="max-w-md text-ink-muted" x-text="q ? 'Tidak ada yang cocok dengan pencarian “' + q + '”.' : current.emptyText"></p>
                    <x-button variant="secondary" icon="calendar" href="{{ route('dashboard.records.health', ['jadwal' => 1]) }}" class="mt-2">Buat jadwal</x-button>
                </div>
            </template>

            {{-- Task cards --}}
            <ul x-show="!loading && items.length" class="flex flex-col gap-3">
                <template x-for="(task, index) in items" :key="task.id">
                    <li class="motion-safe:animate-fade-up" :style="`animation-delay:${Math.min(index, 8) * 40}ms`">
                        <article class="flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-line sm:flex-row sm:items-center">
                            <a :href="task.animal.dashboard_url + '#kesehatan'" class="focus-ring flex min-w-0 flex-1 items-center gap-3 rounded-xl">
                                <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
                                    <template x-if="task.animal.thumb_url"><img :src="task.animal.thumb_url" alt="" class="size-full object-cover" loading="lazy"></template>
                                    <template x-if="!task.animal.thumb_url"><x-icon name="syringe" class="size-7" /></template>
                                </span>
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span class="truncate text-lg font-bold text-brand-900" x-text="task.title"></span>
                                    <span class="truncate text-ink-muted"><span x-text="task.animal.display_name"></span> · No. <span class="nums" x-text="task.animal.tag_number"></span></span>
                                    <span class="flex flex-wrap items-center gap-2 pt-1">
                                        <template x-if="due(task)">
                                            <x-records.tone-badge tone="due(task).tone" text="due(task).label" />
                                        </template>
                                        <template x-if="!task.is_open">
                                            <x-records.tone-badge tone="task.status.tone" text="task.status.label" />
                                        </template>
                                        <span class="text-sm text-ink-muted" x-text="task.category.label"></span>
                                        <span class="text-sm text-ink-muted" x-show="!task.is_open" x-text="'· ' + doneText(task)"></span>
                                    </span>
                                </span>
                            </a>
                            <div class="flex gap-2 sm:shrink-0" x-show="task.is_open">
                                <x-button icon="check" class="flex-1 sm:flex-none" @click="complete(task)">Sudah dikerjakan</x-button>
                                <x-button variant="ghost" @click="skip(task)">Lewati</x-button>
                            </div>
                            <div class="flex gap-2 sm:shrink-0" x-show="!task.is_open && task.is_task">
                                <x-button variant="ghost" size="sm" icon="undo" @click="reopen(task)">Buka lagi</x-button>
                            </div>
                        </article>
                    </li>
                </template>
            </ul>

            <div x-show="!loading && next" x-cloak class="flex justify-center">
                <x-button variant="secondary" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-button>
            </div>
        </section>
    </div>

    @push('modals')
        <x-records.task-sheets />
    @endpush
@endsection
