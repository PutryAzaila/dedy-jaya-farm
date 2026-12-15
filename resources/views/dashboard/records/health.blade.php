@extends('layouts.dashboard', [
    'title' => 'Catat kesehatan',
    'page' => 'dashboard/records/health',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Kesehatan & Jadwal', 'url' => route('dashboard.health.index')], ['label' => 'Catat kesehatan']],
])

@section('content')
    <script type="application/json" id="records-health-config">{!! json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <div x-data="healthRecordPage" class="mx-auto flex max-w-2xl flex-col gap-6">
        <x-page-header title="Catat vaksin & perawatan" subtitle="Catat yang sudah dikerjakan, atau buat jadwal supaya tidak lupa." class="hidden lg:flex" />

        {{-- Saved --}}
        <template x-if="justSaved">
            <section class="flex flex-col items-center gap-4 rounded-card bg-white p-6 text-center shadow-card ring-1 ring-success-100 motion-safe:animate-pop" aria-live="polite">
                <span class="grid size-16 place-items-center rounded-full bg-success-50 text-success-700"><x-icon name="check-circle" class="size-9" /></span>
                <div class="flex flex-col gap-1">
                    <h2 class="text-2xl font-bold text-brand-900" x-text="justSaved.record.is_open ? 'Jadwal tersimpan' : 'Catatan tersimpan'"></h2>
                    <p class="text-lg text-ink-muted" x-text="justSaved.message"></p>
                </div>
                <div class="flex w-full flex-col gap-3 sm:flex-row sm:justify-center">
                    <x-button size="lg" icon="arrow-right" @click="recordAnother()">Catat untuk ternak lain</x-button>
                    <x-button size="lg" variant="secondary" @click="recordSameAnimal()">Catat lagi untuk ternak ini</x-button>
                </div>
                <a :href="selected.dashboard_url + '#kesehatan'" class="font-semibold text-brand-700 underline underline-offset-4">Lihat riwayat kesehatannya</a>
            </section>
        </template>

        <div x-show="!selected && !justSaved">
            <x-records.animal-picker title="Ternak mana yang dicatat?" hint="Cari dengan nomor, nama, atau pindai QR di kalung ternak." />
        </div>

        <template x-if="selected && !justSaved">
            <form class="flex flex-col gap-6 motion-safe:animate-fade-up" @submit.prevent="submit()" novalidate>
                <p class="text-sm font-bold text-accent-700">Langkah 2 dari 2</p>
                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-line">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
                        <template x-if="selected.thumb_url"><img :src="selected.thumb_url" alt="" class="size-full object-cover"></template>
                        <template x-if="!selected.thumb_url"><x-icon name="syringe" class="size-7" /></template>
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

                <x-records.health-fields prefix="catat-kesehatan" />

                <div class="safe-bottom sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-10 -mx-4 bg-cream-100/95 px-4 py-3 backdrop-blur lg:static lg:mx-0 lg:bg-transparent lg:p-0">
                    <x-button type="submit" size="lg" block icon="check" loading-when="hsaving" x-bind:disabled="!selected.can_record"><span x-text="hsubmitLabel">Simpan catatan</span></x-button>
                </div>
            </form>
        </template>
    </div>
@endsection
