{{--
    Animal picker used inside the QR sheets (state lives in the "qrPage" Alpine component:
    picker.q, picker.items, picker.loading, picker.error, picker.withoutTagOnly; pickAnimal(animal)).
    Lists AVAILABLE animals only (a new QR can only go on an animal that is still for sale).
    Animals without a QR come first by default.

    @var string $pickerId  unique id prefix (the partial is included in more than one sheet)
--}}
<x-form.search :name="$pickerId.'_q'" label="Cari ternak" placeholder="Nama atau nomor ternak" x-model="picker.q" loading="picker.loading"
    @search="picker.q = $event.detail.q; searchAnimals()" />
<x-form.checkbox :name="null" :id="$pickerId.'-tanpa-qr'" label="Hanya ternak yang belum punya QR" x-model="picker.withoutTagOnly" @change="searchAnimals()" />

<div x-show="picker.loading" class="flex flex-col gap-2" aria-busy="true">
    <x-ui.skeleton variant="list-item" :count="3" />
</div>

<template x-if="!picker.loading && picker.error">
    <x-ui.alert tone="danger" title="Daftar ternak gagal dimuat">
        <x-slot:actions><x-ui.button size="sm" variant="secondary" icon="refresh" @click="searchAnimals()">Coba lagi</x-ui.button></x-slot:actions>
    </x-ui.alert>
</template>

<template x-if="!picker.loading && !picker.error && picker.items.length === 0">
    <x-ui.empty-state compact title="Tidak ada ternak yang bisa dipilih" illustration="cow">
        <span x-show="picker.withoutTagOnly">Semua ternak yang tersedia sudah punya QR. Matikan pilihan di atas untuk melihat semuanya.</span>
        <span x-show="!picker.withoutTagOnly">QR hanya bisa dipasang ke ternak yang masih tersedia (belum dipesan atau terjual).</span>
    </x-ui.empty-state>
</template>

<ul x-show="!picker.loading && picker.items.length > 0" class="scroll-area flex max-h-[45dvh] flex-col gap-2 pr-1">
    <template x-for="animal in picker.items" :key="animal.id">
        <li>
            <button type="button" @click="pickAnimal(animal)" :disabled="busy"
                class="flex min-h-16 w-full min-w-0 items-center gap-3 rounded-xl bg-white px-3 py-3 text-left ring-1 ring-inset ring-cream-300 transition hover:bg-brand-50 hover:ring-brand-300 focus-ring disabled:opacity-60 sm:px-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl" :class="animal.species.value === 'cow' ? 'bg-brand-100 text-brand-800' : 'bg-accent-100 text-accent-800'">
                    <x-ui.icon name="cow" class="size-6" x-show="animal.species.value === 'cow'" />
                    <x-ui.icon name="goat" class="size-6" x-show="animal.species.value !== 'cow'" />
                </span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <b class="truncate text-brand-900" x-text="animal.display_name"></b>
                    <span class="truncate text-sm text-ink-muted" x-text="[animal.tag_number, animal.species.label, animal.breed].filter(Boolean).join(' · ')"></span>
                </span>
                <span x-show="animal.qr_code" class="max-w-[7rem] shrink-0 truncate rounded-full bg-cream-200 px-2.5 py-0.5 font-mono text-sm font-bold text-ink-muted" x-text="`QR ${animal.qr_code}`"></span>
                <x-ui.icon name="chevron-right" class="size-5 shrink-0 text-ink-soft" />
            </button>
        </li>
    </template>
</ul>
