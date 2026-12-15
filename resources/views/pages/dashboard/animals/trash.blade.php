{{--
    "Sampah" (trash) shell. Data: GET /api/v1/animals/trash via the shared infiniteList component;
    restore via resources/js/pages/dashboard/animals/trash.js (Alpine "animalsTrash"), one by one or
    "Pulihkan terpilih" (POST /api/v1/animals/trash/bulk-restore). The page needs dashboard:animals:restore.
--}}
@extends('layouts.dashboard', [
    'title' => 'Sampah ternak',
    'page' => 'dashboard/animals/trash',
    'back' => route('dashboard.animals.index'),
    'breadcrumbs' => [
        ['label' => 'Ternak', 'url' => route('dashboard.animals.index')],
        ['label' => 'Sampah', 'url' => null],
    ],
])

@section('content')
    <div x-data="animalsTrash" class="mx-auto flex w-full max-w-3xl flex-col gap-5">
        <x-layout.page-header title="Sampah" subtitle="Ternak yang dihapus karena salah input. Pulihkan jika ternyata masih diperlukan."
            :back="route('dashboard.animals.index')" back-label="Kembali ke daftar ternak" />

        <div x-data="infiniteList({ url: 'animals/trash' })" x-init="$watch('items', (items) => keepSelectionWithin(items))" class="flex flex-col gap-3">
            <div x-show="initialLoading" aria-busy="true" class="flex flex-col gap-3">
                <x-ui.skeleton variant="list-item" :count="4" />
            </div>

            <template x-if="error && !items.length">
                <x-ui.empty-state title="Sampah belum bisa dibuka" illustration="broken-fence">
                    <span x-text="error"></span>
                    <x-slot:actions><x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </template>

            <template x-if="isEmpty">
                <x-ui.empty-state title="Sampah kosong" illustration="empty-box">
                    Tidak ada ternak yang dihapus. Bagus!
                    <x-slot:actions><x-ui.button variant="secondary" icon="arrow-left" :href="route('dashboard.animals.index')">Kembali ke daftar ternak</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </template>

            <div class="-ml-3 flex min-h-12 items-center" x-show="!initialLoading && items.length" x-cloak>
                <x-form.select-box checked="allSelected(items)" toggle="toggleAll(items)" indeterminate="someSelected(items)" label="'Pilih semua di halaman ini'" />
                <span class="text-sm font-semibold text-brand-900" aria-hidden="true">Pilih semua di halaman ini</span>
            </div>

            <ul class="flex flex-col gap-3" x-show="!initialLoading && items.length" x-cloak>
                <template x-for="animal in items" :key="animal.id">
                    <li class="flex flex-col gap-3 rounded-card bg-white p-4 shadow-card ring-brand-600 sm:flex-row sm:items-center motion-safe:animate-fade-in" :class="isSelected(animal.id) && 'ring-2'">
                        <x-form.select-box class="-my-2 -ml-2 hidden sm:grid" checked="isSelected(animal.id)" toggle="toggleSelected(animal.id)" label="`Pilih ${animal.display_name}`" />
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <div class="flex items-center gap-1 sm:block">
                                <x-form.select-box class="-my-2 -ml-3 sm:hidden" checked="isSelected(animal.id)" toggle="toggleSelected(animal.id)" label="`Pilih ${animal.display_name}`" />
                                <p class="truncate text-lg font-bold text-brand-900" x-text="animal.display_name"></p>
                            </div>
                            <p class="nums text-ink-muted" x-text="[animal.tag_number, animal.species.label, animal.breed?.name].filter(Boolean).join(' · ')"></p>
                            <p class="text-sm text-ink-soft" x-text="`Dihapus ${$fmt.timeAgo(animal.deleted_at)}`"></p>
                        </div>
                        <x-ui.button variant="secondary" icon="undo" @click="restore(animal, $data)" loading-when="busyId === animal.id">Pulihkan</x-ui.button>
                    </li>
                </template>
            </ul>

            <div class="flex justify-center" x-show="hasMore" x-cloak>
                <x-ui.button variant="secondary" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
            </div>

            <x-ui.selection-bar noun="ternak">
                <x-ui.button size="sm" variant="accent" icon="undo" data-bulk-action="restore" @click="bulkRestore($data)">Pulihkan terpilih</x-ui.button>
            </x-ui.selection-bar>
        </div>
    </div>
@endsection
