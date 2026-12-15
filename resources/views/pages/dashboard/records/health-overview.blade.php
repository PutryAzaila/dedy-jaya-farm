{{--
    /dashboard/kesehatan: tasks grouped by Terlambat / Hari ini / Minggu ini / Mendatang / Selesai (Alpine "healthOverview").
    Users with dashboard:health:complete can select open tasks and "Tandai selesai terpilih" with one date
    (POST /api/v1/health-records/bulk-complete).
--}}
@php
    $canComplete = auth()->user()->can('dashboard:health:complete');
@endphp
@extends('layouts.dashboard', [
    'title' => 'Kesehatan & Jadwal',
    'page' => 'dashboard/records/health-overview',
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Kesehatan & Jadwal']],
])

@section('content')
    <div x-data="healthOverview" class="flex flex-col gap-6">
        <x-layout.page-header title="Kesehatan & Jadwal" subtitle="Vaksin, obat cacing, vitamin dan perawatan semua ternak. Yang terlambat ada paling depan.">
            <x-slot:actions>
                <x-ui.button icon="plus" href="{{ route('dashboard.records.health') }}">Catat</x-ui.button>
                <x-ui.button variant="secondary" icon="calendar" href="{{ route('dashboard.records.health', ['jadwal' => 1]) }}">Buat jadwal</x-ui.button>
            </x-slot:actions>
        </x-layout.page-header>

        {{-- Group tiles with counts --}}
        <div>
            <div role="tablist" aria-label="Kelompok jadwal" class="grid grid-cols-3 gap-2 sm:grid-cols-5">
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
                        class="focus-ring flex min-h-20 min-w-0 flex-col items-start justify-between gap-1 rounded-2xl bg-white p-3 text-left ring-1 ring-line transition aria-selected:ring-2 {{ $selected }}">
                        <span class="flex min-w-0 items-center gap-1.5 text-sm font-bold break-words {{ $color }}"><x-ui.icon :name="$icon" class="hidden size-4 shrink-0 sm:block" />{{ $label }}</span>
                        <span class="nums text-2xl font-bold text-brand-900">
                            <span x-show="counts !== null" x-text="countFor('{{ $key }}')" x-cloak></span>
                            <span x-show="counts === null && !countsError" class="skeleton inline-block h-7 w-8 align-middle" aria-hidden="true"></span>
                            <span x-show="countsError" x-cloak class="text-base text-ink-muted">–</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Filters --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] sm:items-start">
            <x-form.segmented name="species" label="Jenis ternak" hide-label size="sm" :options="['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing']"
                x-model="species" @change="setSpecies($event.target.value)" class="sm:max-w-sm" />
            <x-form.search name="q" id="cari-jadwal" label="Cari nomor atau nama ternak" placeholder="Cari nomor / nama ternak"
                x-model="q" loading="loading" @search="q = $event.detail.q; onSearch()" />
        </div>

        <section aria-live="polite" class="flex flex-col gap-3">
            <h2 class="sr-only" x-text="current?.label"></h2>

            {{-- Skeleton --}}
            <div x-show="loading" aria-busy="true" class="flex flex-col gap-3">
                <x-ui.skeleton variant="list-item" :count="4" />
            </div>

            {{-- Error --}}
            <template x-if="!loading && error">
                <x-ui.empty-state title="Jadwal belum bisa dimuat" illustration="broken-fence">
                    <span x-text="error"></span>
                    <x-slot:actions><x-ui.button icon="refresh" @click="refresh()">Coba lagi</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </template>

            {{-- Empty --}}
            <template x-if="isEmpty">
                <div class="flex flex-col items-center gap-3 rounded-card bg-white px-6 py-10 text-center ring-1 ring-line motion-safe:animate-fade-in">
                    <x-ui.illustration name="barn" class="w-36 sm:w-44" />
                    <h3 class="text-xl font-bold text-brand-900" x-text="current.emptyTitle"></h3>
                    <p class="max-w-md text-ink-muted" x-text="q ? 'Tidak ada yang cocok dengan pencarian “' + q + '”.' : current.emptyText"></p>
                    <x-ui.button variant="secondary" icon="calendar" href="{{ route('dashboard.records.health', ['jadwal' => 1]) }}" class="mt-2">Buat jadwal</x-ui.button>
                </div>
            </template>

            @if ($canComplete)
                <div class="-ml-3 flex min-h-12 items-center" x-show="!loading && openItems().length" x-cloak>
                    <x-form.select-box checked="allSelected(openItems())" toggle="toggleAll(openItems())" indeterminate="someSelected(openItems())" label="'Pilih semua jadwal di halaman ini'" />
                    <span class="text-sm font-semibold text-brand-900" aria-hidden="true">Pilih semua jadwal di halaman ini</span>
                </div>
            @endif

            {{-- Task cards --}}
            <ul x-show="!loading && items.length" class="grid grid-cols-1 gap-3 2xl:grid-cols-2">
                <template x-for="(task, index) in items" :key="task.id">
                    <li class="motion-safe:animate-fade-up" :style="`animation-delay:${Math.min(index, 8) * 40}ms`">
                        <article class="relative flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-line sm:flex-row sm:items-center" @if ($canComplete) :class="isSelected(task.id) && 'ring-2 !ring-brand-600'" @endif>
                            @if ($canComplete)
                                <template x-if="task.is_open">
                                    <x-form.select-box class="-my-2 -ml-2 shrink-0" checked="isSelected(task.id)" toggle="toggleSelected(task.id)" label="`Pilih ${task.title} untuk ${task.animal.display_name}`" />
                                </template>
                            @endif
                            <a :href="task.animal.dashboard_url + '#kesehatan'" class="focus-ring flex min-w-0 flex-1 items-center gap-3 rounded-xl">
                                <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
                                    <template x-if="task.animal.thumb_url"><img :src="task.animal.thumb_url" alt="" class="size-full object-cover" loading="lazy"></template>
                                    <template x-if="!task.animal.thumb_url"><x-ui.icon name="syringe" class="size-7" /></template>
                                </span>
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span class="text-lg font-bold break-words text-brand-900" x-text="task.title"></span>
                                    <span class="break-words text-ink-muted"><span x-text="task.animal.display_name"></span> · No. <span class="nums" x-text="task.animal.tag_number"></span></span>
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
                            <div class="flex flex-col gap-1 sm:shrink-0 sm:items-end" x-show="task.is_open && $store.auth.can('dashboard:health:complete')">
                                <x-ui.button icon="check" block class="sm:w-auto" @click="complete(task)">Selesai</x-ui.button>
                                <button type="button" @click="skip(task)" class="focus-ring min-h-11 self-center rounded-control px-4 text-sm font-semibold text-ink-muted underline-offset-4 hover:text-brand-900 hover:underline">Lewati jadwal ini</button>
                            </div>
                            <div class="flex gap-2 sm:shrink-0" x-show="!task.is_open && task.is_task && $store.auth.can('dashboard:health:complete')">
                                <x-ui.button variant="ghost" size="sm" icon="undo" @click="reopen(task)">Buka lagi</x-ui.button>
                            </div>
                        </article>
                    </li>
                </template>
            </ul>

            <div x-show="!loading && next" x-cloak class="flex justify-center">
                <x-ui.button variant="secondary" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
            </div>
        </section>

        @if ($canComplete)
            <x-ui.selection-bar noun="jadwal">
                <x-ui.button size="sm" variant="accent" icon="check" data-bulk-action="complete" @click="openBulkComplete()">Tandai selesai</x-ui.button>
            </x-ui.selection-bar>

            <x-ui.bottom-sheet name="selesai-terpilih" title="Tandai selesai terpilih" size="sm">
                <div class="flex flex-col gap-4">
                    <p class="text-ink-muted"><b class="nums text-brand-900" x-text="selectedIds.length"></b> jadwal akan ditandai sudah dikerjakan pada tanggal di bawah. Detail obat atau biaya bisa ditambahkan nanti per ternak.</p>
                    <x-form.date name="bulk_performed_at" label="Tanggal dikerjakan" max="today" x-model="bulkPerformedAt" />
                </div>
                <x-slot:footer>
                    <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'selesai-terpilih')">Batal</x-ui.button>
                    <x-ui.button icon="check" @click="bulkComplete()">Lanjut</x-ui.button>
                </x-slot:footer>
            </x-ui.bottom-sheet>
        @endif
    </div>

    @push('modals')
        <x-records.task-sheets />
    @endpush
@endsection
