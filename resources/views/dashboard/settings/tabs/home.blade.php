@php
    $sections = [
        'home_show_hero' => ['Bagian pembuka', 'Judul besar dan kotak pencarian di paling atas.'],
        'home_show_featured' => ['Ternak unggulan', 'Deretan ternak pilihan Anda.'],
        'home_show_traceability' => ['Riwayat ternak jelas', 'Penjelasan timbangan, kesehatan, dan QR.'],
        'home_show_care_story' => ['Cerita perawatan', 'Cerita cara Anda merawat ternak.'],
        'home_show_contact' => ['Kontak & peta', 'Alamat, WhatsApp, dan peta lokasi.'],
    ];
@endphp
<form @submit.prevent="save('beranda')" class="flex flex-col gap-5" novalidate>
    <x-card>
        <x-slot:header>
            <span>Tulisan di bagian atas</span>
            <a href="{{ url('/') }}" target="_blank" class="focus-ring inline-flex items-center gap-1 rounded-lg text-sm font-semibold text-brand-700">Lihat website <x-icon name="external" class="size-4" /></a>
        </x-slot:header>
        <div class="flex flex-col gap-5">
            <x-form.input name="hero_eyebrow" id="set-hero-eyebrow" label="Tulisan kecil di atas judul" required maxlength="100"
                x-model="forms.beranda.hero_eyebrow" alpine-error="errors.beranda?.hero_eyebrow" />
            <x-form.input name="hero_title" id="set-hero-title" label="Judul besar" required maxlength="150"
                x-model="forms.beranda.hero_title" alpine-error="errors.beranda?.hero_title" />
            <x-form.textarea name="hero_description" id="set-hero-description" label="Kalimat penjelasan" required rows="3" maxlength="500"
                x-model="forms.beranda.hero_description" alpine-error="errors.beranda?.hero_description" />
        </div>
    </x-card>

    <x-card>
        <x-slot:header>Bagian yang tampil di halaman depan</x-slot:header>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($sections as $key => [$label, $description])
                <x-form.toggle :name="$key" :id="'set-'.$key" :label="$label" :description="$description" x-model="forms.beranda.{{ $key }}" />
            @endforeach
        </div>
    </x-card>

    <x-card>
        <x-slot:header>
            <span>Ternak unggulan</span>
            <span class="nums text-sm font-semibold text-ink-muted" x-text="`${forms.beranda.home_featured_animal_ids?.length ?? 0} dari {{ \App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest::MAX_FEATURED }}`"></span>
        </x-slot:header>
        <div class="flex flex-col gap-4">
            <p class="text-ink-muted">Pilih sampai {{ \App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest::MAX_FEATURED }} ternak yang ingin ditonjolkan. Jika kosong, website menampilkan ternak terbaru.</p>
            <p class="text-sm font-semibold text-danger-700" x-show="featuredError" x-text="featuredError" role="alert" x-cloak></p>

            <ol class="flex flex-col gap-2" x-show="featured.length" x-cloak>
                <template x-for="(animal, index) in featured" :key="animal.id">
                    <li class="flex items-center gap-3 rounded-2xl bg-cream-50 p-2 ring-1 ring-line" :class="animal.status.value !== 'available' && 'ring-warn-300 bg-warn-50'">
                        <span class="nums grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 text-sm font-bold text-white" x-text="index + 1"></span>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate font-bold text-brand-900" x-text="animal.display_name"></span>
                            <span class="text-sm text-ink-muted" x-text="`${animal.species.label} · ${animal.tag_number}`"></span>
                            <span class="text-sm font-semibold text-warn-700" x-show="animal.status.value !== 'available' || !animal.is_published"
                                x-text="animal.status.value !== 'available' ? `${animal.status.label} — lepas dulu dari daftar sebelum menyimpan` : 'Tidak tampil di website — lepas dulu dari daftar sebelum menyimpan'"></span>
                        </div>
                        <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50 disabled:opacity-30" :disabled="index === 0" @click="moveFeatured(index, -1)">
                            <x-icon name="chevron-up" class="size-5" /><span class="sr-only">Naikkan</span>
                        </button>
                        <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50 disabled:opacity-30" :disabled="index === featured.length - 1" @click="moveFeatured(index, 1)">
                            <x-icon name="chevron-down" class="size-5" /><span class="sr-only">Turunkan</span>
                        </button>
                        <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-danger-700 hover:bg-danger-50" @click="removeFeatured(animal.id)">
                            <x-icon name="x" class="size-5" /><span class="sr-only" x-text="`Lepas ${animal.display_name}`"></span>
                        </button>
                    </li>
                </template>
            </ol>

            <div class="flex flex-col gap-2" x-show="featured.length < {{ \App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest::MAX_FEATURED }}">
                <x-form.input name="featured_search" id="set-featured-search" type="search" icon="search" label="Tambah ternak unggulan"
                    placeholder="Ketik nama atau nomor ternak…" autocomplete="off"
                    x-model="candidateQuery" @input.debounce.350ms="searchCandidates()" @focus="candidates.length || searchCandidates()" />
                <div x-show="searchingCandidates" class="flex flex-col gap-2" aria-busy="true"><x-skeleton variant="list-item" :count="2" /></div>
                <ul class="flex flex-col gap-2" x-show="!searchingCandidates">
                    <template x-for="animal in availableCandidates" :key="animal.id">
                        <li>
                            <button type="button" @click="addFeatured(animal)"
                                class="focus-ring flex min-h-14 w-full items-center gap-3 rounded-2xl bg-white p-2 text-left ring-1 ring-line hover:ring-brand-300">
                                <template x-if="animal.cover_url"><img :src="animal.cover_url" alt="" class="size-11 rounded-xl object-cover" loading="lazy"></template>
                                <template x-if="!animal.cover_url"><span class="grid size-11 place-items-center rounded-xl bg-cream-200 text-brand-700"><x-icon name="image" class="size-5" /></span></template>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="truncate font-bold text-brand-900" x-text="animal.display_name"></span>
                                    <span class="text-sm text-ink-muted" x-text="`${animal.species.label} · ${animal.tag_number}`"></span>
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-xl bg-brand-50 px-3 py-2 text-sm font-bold text-brand-800"><x-icon name="plus" class="size-4" /> Pilih</span>
                            </button>
                        </li>
                    </template>
                    <li x-show="candidatesLoaded && !availableCandidates.length" class="rounded-2xl bg-cream-50 p-4 text-ink-muted">
                        Tidak ada ternak tersedia yang cocok. Hanya ternak berstatus “Tersedia” dan tampil di website yang bisa dipilih.
                    </li>
                </ul>
            </div>
        </div>
    </x-card>

    @include('dashboard.settings._save-bar', ['group' => 'beranda'])
</form>
