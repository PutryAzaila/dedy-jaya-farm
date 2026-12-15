{{--
    Step 1 of the quick record pages: choose an animal (records module).
    Must sit inside an Alpine component built with shared/picker.js (pickerPart).

    @props
      title  string  heading, e.g. "Ternak mana yang ditimbang?"
      hint   string|null  helper text under the heading
--}}
@props(['title', 'hint' => null])

<section aria-labelledby="pilih-ternak-judul" class="flex flex-col gap-4">
    <div class="flex flex-col gap-1">
        <p class="text-sm font-bold text-accent-800">Langkah 1 dari 2</p>
        <h2 id="pilih-ternak-judul" class="text-2xl font-bold text-brand-900">{{ $title }}</h2>
        @if ($hint)
            <p class="text-ink-muted">{{ $hint }}</p>
        @endif
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
        <x-form.search name="q" id="cari-ternak-catat" label="Cari nomor, nama, atau kode QR ternak" size="lg" class="flex-1"
            placeholder="Ketik nomor, nama, atau kode QR" x-model="picker.q" loading="picker.loading"
            @search="picker.q = $event.detail.q; pickerLoad({ autoSelect: $event.detail.submit === true })" />
        <template x-if="picker.scanSupported">
            <x-ui.button variant="accent" size="lg" icon="qr" @click="startScan()">Pindai QR</x-ui.button>
        </template>
    </div>

    <x-form.segmented name="species" label="Jenis ternak" hide-label size="sm" :options="['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing']"
        x-model="picker.species" @change="pickerLoad()" />

    {{-- Loading --}}
    <div x-show="picker.loading" aria-busy="true" class="flex flex-col gap-3">
        <x-ui.skeleton variant="list-item" :count="4" />
    </div>

    {{-- Error --}}
    <template x-if="!picker.loading && picker.error">
        <x-ui.empty-state title="Daftar ternak belum bisa dimuat" illustration="broken-fence" compact>
            <span x-text="picker.error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="pickerLoad()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </template>

    {{-- Empty --}}
    <template x-if="!picker.loading && !picker.error && picker.items.length === 0">
        <x-ui.empty-state title="Ternak tidak ditemukan" illustration="magnifier" compact>
            <span x-show="picker.q">Tidak ada ternak dengan nomor, nama, atau QR “<span x-text="picker.q"></span>”. Periksa ejaannya atau hapus pencarian.</span>
            <span x-show="!picker.q">Belum ada ternak yang bisa dicatat. Ternak yang sudah terjual atau diarsipkan tidak muncul di sini.</span>
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="x" x-show="picker.q" @click="pickerClearSearch()">Hapus pencarian</x-ui.button>
            </x-slot:actions>
        </x-ui.empty-state>
    </template>

    {{-- List --}}
    <ul x-show="!picker.loading && picker.items.length" class="flex flex-col gap-3">
        <template x-for="(animal, index) in picker.items" :key="animal.id">
            <li class="motion-safe:animate-fade-up" :style="`animation-delay:${Math.min(index, 8) * 40}ms`">
                <button type="button" @click="pickAnimal(animal)"
                    class="focus-ring flex min-h-20 w-full items-center gap-4 rounded-2xl bg-white p-3 text-left shadow-sm ring-1 ring-line transition hover:ring-brand-300 motion-safe:active:scale-[0.99]">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
                        <template x-if="animal.thumb_url"><img :src="animal.thumb_url" alt="" class="size-full object-cover" loading="lazy"></template>
                        <template x-if="!animal.thumb_url">
                            <span>
                                <x-ui.icon name="cow" class="size-7" x-show="animal.species.value === 'cow'" />
                                <x-ui.icon name="goat" class="size-7" x-show="animal.species.value !== 'cow'" />
                            </span>
                        </template>
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <span class="text-lg font-bold break-words text-brand-900" x-text="animal.display_name"></span>
                        <span class="text-sm break-words text-ink-muted">
                            <span x-text="animal.species.label"></span> · No. <span class="nums" x-text="animal.tag_number"></span>
                        </span>
                        <span class="text-sm font-semibold" :class="weighedTone(animal) === 'warn' ? 'text-warn-700' : 'text-ink-muted'" x-text="weighedLabel(animal)"></span>
                    </span>
                    <template x-if="animal.status.value === 'booked'">
                        <x-records.tone-badge tone="animal.status.tone" text="animal.status.label" class="hidden sm:inline-flex" />
                    </template>
                    <x-ui.icon name="chevron-right" class="size-6 shrink-0 text-ink-soft" />
                </button>
            </li>
        </template>
    </ul>

    <div x-show="!picker.loading && picker.next" x-cloak class="flex justify-center">
        <x-ui.button variant="secondary" icon="chevron-down" loading-when="picker.loadingMore" @click="pickerMore()">Muat lagi</x-ui.button>
    </div>

    {{-- QR scanner --}}
    <x-ui.bottom-sheet name="pindai-qr" title="Arahkan kamera ke QR ternak" description="QR yang terbaca langsung memilih ternaknya." @overlay-closed="stopScan(false)">
        <div class="flex flex-col gap-3 pb-2">
            <div class="relative aspect-square w-full overflow-hidden rounded-2xl bg-brand-950">
                <video id="pindai-qr-video" playsinline muted class="size-full object-cover"></video>
                <div class="pointer-events-none absolute inset-[18%] rounded-3xl border-4 border-accent-300/90 motion-safe:animate-pulse" aria-hidden="true"></div>
            </div>
            <p x-show="picker.scanError" x-cloak class="font-semibold text-danger-700" role="alert" x-text="picker.scanError"></p>
            <x-ui.button variant="secondary" block @click="stopScan()">Tutup kamera</x-ui.button>
        </div>
    </x-ui.bottom-sheet>
</section>
