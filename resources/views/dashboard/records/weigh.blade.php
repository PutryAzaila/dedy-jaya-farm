@extends('layouts.dashboard', [
    'title' => 'Catat timbang',
    'page' => 'dashboard/records/weigh',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Catat timbang']],
])

@section('content')
    <script type="application/json" id="records-weigh-config">{!! json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <div x-data="weighPage" class="mx-auto flex max-w-2xl flex-col gap-6">
        <x-page-header title="Catat timbang" subtitle="Pilih ternak, ketik bobotnya, simpan. Lanjut ke ternak berikutnya dengan satu ketukan." class="hidden lg:flex" />

        {{-- Saved: clear next step --}}
        <template x-if="justSaved">
            <section class="flex flex-col items-center gap-4 rounded-card bg-white p-6 text-center shadow-card ring-1 ring-success-100 motion-safe:animate-pop" aria-live="polite">
                <span class="grid size-16 place-items-center rounded-full bg-success-50 text-success-700"><x-icon name="check-circle" class="size-9" /></span>
                <div class="flex flex-col gap-1">
                    <h2 class="text-2xl font-bold text-brand-900">Bobot tersimpan</h2>
                    <p class="text-lg text-ink-muted"><strong class="text-brand-900" x-text="justSaved.animal.display_name"></strong>:
                        <strong class="nums text-brand-900" x-text="$fmt.kg(justSaved.record.weight_kg)"></strong></p>
                    <template x-if="justSaved.change">
                        <x-records.tone-badge tone="justSaved.change.tone" text="justSaved.change.text + ' dalam ' + justSaved.record.days_since_previous + ' hari'" class="mx-auto mt-1" />
                    </template>
                </div>
                <div class="flex w-full flex-col gap-3 sm:flex-row sm:justify-center">
                    <x-button size="lg" icon="arrow-right" @click="weighNext()">Timbang ternak berikutnya</x-button>
                    <x-button size="lg" variant="secondary" ::href="justSaved.animal.dashboard_url + '#timbang'" href="#">Lihat riwayatnya</x-button>
                </div>
            </section>
        </template>

        {{-- Step 1: choose animal --}}
        <div x-show="!selected && !justSaved">
            <x-records.animal-picker title="Ternak mana yang ditimbang?" hint="Yang paling lama belum ditimbang ada di atas." />
        </div>

        {{-- Step 2: weight form --}}
        <template x-if="selected && !justSaved">
            <form class="flex flex-col gap-5 motion-safe:animate-fade-up" @submit.prevent="submit()" novalidate>
                <p class="text-sm font-bold text-accent-700">Langkah 2 dari 2</p>
                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-line">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
                        <template x-if="selected.thumb_url"><img :src="selected.thumb_url" alt="" class="size-full object-cover"></template>
                        <template x-if="!selected.thumb_url"><x-icon name="scale" class="size-7" /></template>
                    </span>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-lg font-bold text-brand-900" x-text="selected.display_name"></span>
                        <span class="text-sm text-ink-muted"><span x-text="selected.species.label"></span> · No. <span class="nums" x-text="selected.tag_number"></span></span>
                    </div>
                    <x-button variant="ghost" size="sm" @click="changeAnimal()">Ganti</x-button>
                </div>

                <template x-if="!selected.can_record">
                    <x-alert tone="warn" title="Tidak bisa dicatat"><span x-text="selected.cannot_record_reason"></span></x-alert>
                </template>

                <x-records.weight-fields prefix="timbang" />

                <div class="safe-bottom sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-10 -mx-4 bg-cream-100/95 px-4 py-3 backdrop-blur lg:static lg:mx-0 lg:bg-transparent lg:p-0">
                    <x-button type="submit" size="lg" block icon="check" loading-when="wsaving" x-bind:disabled="!selected.can_record">Simpan bobot</x-button>
                </div>
            </form>
        </template>

        {{-- Weighed in this session --}}
        <section x-show="saved.length" x-cloak class="flex flex-col gap-3" aria-labelledby="sudah-ditimbang">
            <h2 id="sudah-ditimbang" class="text-lg font-bold text-brand-900">Sudah ditimbang tadi (<span x-text="saved.length"></span>)</h2>
            <ul class="flex flex-col divide-y divide-line rounded-2xl bg-white ring-1 ring-line">
                <template x-for="entry in saved" :key="entry.record.id">
                    <li class="flex min-h-14 items-center gap-3 px-4 py-2">
                        <x-icon name="check-circle" class="size-5 shrink-0 text-success-600" />
                        <span class="min-w-0 flex-1 truncate font-semibold text-brand-900" x-text="entry.animal.display_name"></span>
                        <span class="nums font-bold text-brand-900" x-text="$fmt.kg(entry.record.weight_kg)"></span>
                        <button type="button" class="tap rounded-xl px-2 text-sm font-semibold text-danger-700 hover:bg-danger-50" @click="undo(entry.record)">Batalkan</button>
                    </li>
                </template>
            </ul>
        </section>
    </div>
@endsection
