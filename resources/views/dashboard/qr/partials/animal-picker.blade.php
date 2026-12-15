{{--
    Animal picker used inside the QR sheets (state lives in the "qrPage" Alpine component:
    picker.q, picker.items, picker.loading, picker.error, picker.withoutTagOnly; pickAnimal(animal)).
    Lists AVAILABLE animals only (a new QR can only go on an animal that is still for sale).
--}}
<label class="relative block">
    <span class="sr-only">Cari ternak</span>
    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
    <input type="search" x-model="picker.q" @input.debounce.300ms="searchAnimals()" placeholder="Cari nama atau nomor ternak"
        class="min-h-12 w-full rounded-control border-0 bg-white pr-4 pl-12 text-base ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
</label>
<label class="flex min-h-11 cursor-pointer items-center gap-3 text-ink">
    <input type="checkbox" class="size-5 rounded accent-brand-800" x-model="picker.withoutTagOnly" @change="searchAnimals()">
    Hanya ternak yang belum punya QR
</label>

<div x-show="picker.loading" class="flex flex-col gap-2" aria-busy="true">
    <x-skeleton variant="list-item" :count="3" />
</div>

<template x-if="!picker.loading && picker.error">
    <x-alert tone="danger" title="Daftar ternak gagal dimuat">
        <x-slot:actions><x-button size="sm" variant="secondary" icon="refresh" @click="searchAnimals()">Coba lagi</x-button></x-slot:actions>
    </x-alert>
</template>

<template x-if="!picker.loading && !picker.error && picker.items.length === 0">
    <x-empty-state compact title="Tidak ada ternak yang bisa dipilih" illustration="cow">
        QR hanya bisa dipasang ke ternak yang masih tersedia (belum dipesan atau terjual).
    </x-empty-state>
</template>

<ul x-show="!picker.loading && picker.items.length > 0" class="flex max-h-[45dvh] flex-col gap-2 overflow-y-auto pr-1">
    <template x-for="animal in picker.items" :key="animal.id">
        <li>
            <button type="button" @click="pickAnimal(animal)" :disabled="busy"
                class="flex min-h-16 w-full items-center gap-3 rounded-xl bg-white px-4 py-3 text-left ring-1 ring-inset ring-cream-300 transition hover:bg-brand-50 hover:ring-brand-300 focus-ring disabled:opacity-60">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl" :class="animal.species.value === 'cow' ? 'bg-brand-100 text-brand-800' : 'bg-accent-100 text-accent-800'">
                    <x-icon name="cow" class="size-6" x-show="animal.species.value === 'cow'" />
                    <x-icon name="goat" class="size-6" x-show="animal.species.value !== 'cow'" />
                </span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <b class="truncate text-brand-900" x-text="animal.display_name"></b>
                    <span class="truncate text-sm text-ink-muted" x-text="[animal.tag_number, animal.species.label, animal.breed].filter(Boolean).join(' · ')"></span>
                </span>
                <span x-show="animal.qr_code" class="shrink-0 rounded-full bg-cream-200 px-2.5 py-0.5 font-mono text-sm font-bold text-ink-muted" x-text="`QR ${animal.qr_code}`"></span>
                <x-icon name="chevron-right" class="size-5 shrink-0 text-ink-soft" />
            </button>
        </li>
    </template>
</ul>
