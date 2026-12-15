@php
    $sections = [
        'home_show_hero' => ['Bagian pembuka', 'Judul besar dan kotak pencarian di paling atas.'],
        'home_show_featured' => ['Ternak unggulan', 'Deretan ternak pilihan Anda.'],
        'home_show_traceability' => ['Riwayat ternak jelas', 'Penjelasan timbangan, kesehatan, dan QR.'],
        'home_show_care_story' => ['Cerita perawatan', 'Cerita cara Anda merawat ternak.'],
        'home_show_contact' => ['Kontak & peta', 'Alamat, WhatsApp, dan peta lokasi.'],
    ];
@endphp
<form @submit.prevent="save('beranda')" class="flex flex-col" novalidate>
    <x-settings.section title="Tulisan di bagian atas" description="Judul dan penjelasan yang pertama dilihat pembeli di halaman depan.">
        <x-slot:aside>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="focus-ring inline-flex min-h-11 items-center gap-1 rounded-lg font-semibold text-brand-700 hover:text-brand-900">Lihat website <x-ui.icon name="external" class="size-4" /></a>
        </x-slot:aside>
        <div class="flex flex-col gap-5">
            <x-form.input name="hero_eyebrow" id="set-hero-eyebrow" label="Tulisan kecil di atas judul" required maxlength="100"
                x-model="forms.beranda.hero_eyebrow" alpine-error="errors.beranda?.hero_eyebrow" />
            <x-form.input name="hero_title" id="set-hero-title" label="Judul besar" required maxlength="150"
                x-model="forms.beranda.hero_title" alpine-error="errors.beranda?.hero_title" />
            <x-form.textarea name="hero_description" id="set-hero-description" label="Kalimat penjelasan" required rows="3" maxlength="500"
                x-model="forms.beranda.hero_description" alpine-error="errors.beranda?.hero_description" />
        </div>
    </x-settings.section>

    <x-settings.section title="Bagian halaman depan" description="Nyalakan atau matikan bagian yang tampil di halaman depan website.">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($sections as $key => [$label, $description])
                <x-form.toggle :name="$key" :id="'set-'.$key" :label="$label" :description="$description" x-model="forms.beranda.{{ $key }}" />
            @endforeach
        </div>
    </x-settings.section>

    <x-settings.section title="Ternak unggulan" description="Ternak pilihan yang ditonjolkan di halaman depan.">
        <x-slot:aside>
            <span class="nums text-sm font-semibold text-ink-muted" x-text="`${forms.beranda.home_featured_animal_ids?.length ?? 0} dari {{ \App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest::MAX_FEATURED }} dipilih`"></span>
        </x-slot:aside>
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
                            <x-ui.icon name="chevron-up" class="size-5" /><span class="sr-only">Naikkan</span>
                        </button>
                        <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-brand-800 hover:bg-brand-50 disabled:opacity-30" :disabled="index === featured.length - 1" @click="moveFeatured(index, 1)">
                            <x-ui.icon name="chevron-down" class="size-5" /><span class="sr-only">Turunkan</span>
                        </button>
                        <button type="button" class="focus-ring tap grid place-items-center rounded-xl text-danger-700 hover:bg-danger-50" @click="removeFeatured(animal.id)">
                            <x-ui.icon name="x" class="size-5" /><span class="sr-only" x-text="`Lepas ${animal.display_name}`"></span>
                        </button>
                    </li>
                </template>
            </ol>

            <div x-show="featured.length < {{ \App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest::MAX_FEATURED }}">
                <x-form.combobox name="" id="set-featured-search" label="Tambah ternak unggulan" url="settings/featured-animals" label-key="display_name"
                    description-key="tag_number" :min-length="0" placeholder="Ketik nama atau nomor ternak"
                    hint="Hanya ternak berstatus “Tersedia” dan tampil di website yang bisa dipilih."
                    x-model="featuredPick" @change="addFeaturedFromPick($event.detail.option)" />
            </div>
        </div>
    </x-settings.section>

    @include('pages.dashboard.settings.partials.save-bar', ['group' => 'beranda'])
</form>
