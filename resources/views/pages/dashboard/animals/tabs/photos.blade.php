{{--
    "Foto" tab (ANIMALS module). Alpine "animalPhotosTab" (resources/js/pages/dashboard/animals/tabs/photos.js).
    Data: GET /api/v1/animals/{id}/photos. Variables: $animal.
--}}
@php
    $canManagePhotos = auth()->user()->can('dashboard:animal-photos:manage');
@endphp

<div x-data="animalPhotosTab" class="flex flex-col gap-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-brand-900">Foto ternak</h2>
            <p class="text-ink-muted">Foto bertanda ★ tampil pertama di website dan saat dibagikan lewat WhatsApp.</p>
        </div>
        @if ($canManagePhotos)
            <label x-show="remaining > 0 && !loading" class="focus-within:shadow-[var(--shadow-focus)] inline-flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-control bg-brand-800 px-5 font-semibold text-white transition hover:bg-brand-900"
                :class="uploading && 'pointer-events-none opacity-70'">
                <x-ui.icon name="camera" class="size-5" />
                <span x-text="uploading ? uploadLabel : 'Tambah foto'">Tambah foto</span>
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="upload($event)" :disabled="uploading">
            </label>
        @endif
    </div>

    <div x-show="loading" aria-busy="true" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        @for ($i = 0; $i < 4; $i++)
            <div class="skeleton aspect-square rounded-xl"></div>
        @endfor
        <span class="sr-only">Memuat data…</span>
    </div>

    <template x-if="error">
        <x-ui.empty-state title="Foto belum bisa dimuat" illustration="broken-fence" compact>
            <span x-text="error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </template>

    <template x-if="!loading && !error && photos.length === 0">
        <x-ui.empty-state title="Belum ada foto" illustration="{{ $animal->species->value === 'goat' ? 'goat' : 'cow' }}" compact>
            Ternak dengan foto lebih cepat dilirik pembeli. Ambil foto dari samping dengan cahaya terang.
        </x-ui.empty-state>
    </template>

    <div aria-live="polite">
        <p x-show="hasProcessing && !pollGaveUp" x-cloak class="flex items-center gap-2 rounded-control bg-info-50 px-4 py-3 font-semibold text-info-700">
            <x-ui.icon name="refresh" class="size-5 motion-safe:animate-spin" /> Foto baru sedang diproses. Halaman ini akan diperbarui sendiri.
        </p>
        <div x-show="hasProcessing && pollGaveUp" x-cloak class="flex flex-col gap-3 rounded-control bg-warn-50 px-4 py-3 text-warn-700 sm:flex-row sm:items-center sm:justify-between">
            <p class="font-semibold">Foto masih diproses lebih lama dari biasanya. Periksa lagi beberapa saat nanti.</p>
            <x-ui.button variant="secondary" size="sm" icon="refresh" @click="checkAgain()">Periksa lagi</x-ui.button>
        </div>
    </div>

    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" x-show="!loading && photos.length" x-cloak>
        <template x-for="(photo, index) in photos" :key="photo.id">
            <li class="relative flex flex-col overflow-hidden rounded-xl bg-white shadow-card ring-1 ring-cream-300 motion-safe:animate-fade-in"
                :class="photo.is_cover && 'ring-4 ring-accent-400'">
                <div class="relative aspect-square bg-cream-200">
                    <template x-if="!photo.is_processing && !photo.is_failed">
                        <img :src="photo.thumb_url" :srcset="photo.srcset" sizes="(min-width: 1024px) 25vw, 50vw" :alt="`Foto ke-${index + 1}${photo.is_cover ? ' (sampul)' : ''}`" class="size-full object-cover" loading="lazy">
                    </template>
                    <template x-if="photo.is_failed">
                        <div class="grid size-full place-items-center bg-danger-50 p-2 text-center text-sm font-semibold text-danger-700" role="alert" x-text="photo.failed_message">Gagal diproses, coba unggah ulang</div>
                    </template>
                    <template x-if="photo.is_processing">
                        <div class="skeleton grid size-full place-items-center text-sm font-semibold text-ink-muted">Diproses…</div>
                    </template>
                    <span x-show="photo.is_cover" class="absolute top-2 left-2 rounded-full bg-accent-400 px-2 py-0.5 text-xs font-bold text-brand-950">★ Sampul</span>
                </div>
                @if ($canManagePhotos)
                    <div class="flex items-center justify-between gap-1 p-1" :class="busyId === photo.id && 'opacity-60'">
                        <button type="button" class="tap grid place-items-center rounded-lg text-ink-muted hover:bg-cream-200 disabled:opacity-30" @click="move(photo, -1)" :disabled="index === 0 || busyId">
                            <x-ui.icon name="chevron-left" class="size-5" /><span class="sr-only">Geser ke kiri</span>
                        </button>
                        <button type="button" class="tap grid place-items-center rounded-lg hover:bg-accent-50" :class="photo.is_cover ? 'text-accent-600' : 'text-ink-muted'" @click="makeCover(photo)" :disabled="busyId">
                            <x-ui.icon name="star" class="size-5" /><span class="sr-only">Jadikan foto sampul</span>
                        </button>
                        <button type="button" class="tap grid place-items-center rounded-lg text-ink-muted hover:bg-cream-200 disabled:opacity-30" @click="move(photo, 1)" :disabled="index === photos.length - 1 || busyId">
                            <x-ui.icon name="chevron-right" class="size-5" /><span class="sr-only">Geser ke kanan</span>
                        </button>
                        <button type="button" class="tap grid place-items-center rounded-lg text-danger-700 hover:bg-danger-50" @click="remove(photo)" :disabled="busyId">
                            <x-ui.icon name="trash" class="size-5" /><span class="sr-only">Hapus foto</span>
                        </button>
                    </div>
                @endif
            </li>
        </template>
    </ul>

    <p x-show="!loading && photos.length" x-cloak class="text-sm text-ink-muted">
        <span class="nums" x-text="photos.length"></span> dari {{ \App\Services\Animals\AnimalPhotoService::MAX_PHOTOS_PER_ANIMAL }} foto.
    </p>
</div>
