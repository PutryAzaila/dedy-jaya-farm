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
        <p class="text-sm font-bold text-accent-700">Langkah 1 dari 2</p>
        <h2 id="pilih-ternak-judul" class="text-2xl font-bold text-brand-900">{{ $title }}</h2>
        @if ($hint)
            <p class="text-ink-muted">{{ $hint }}</p>
        @endif
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <div class="relative flex-1">
            <label for="cari-ternak-catat" class="sr-only">Cari nomor, nama, atau kode QR ternak</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
            <input id="cari-ternak-catat" type="search" x-model="picker.q" @input="pickerInput()" @keydown.enter.prevent="pickerLoad({ autoSelect: true })"
                placeholder="Ketik nomor, nama, atau kode QR" autocomplete="off" enterkeyhint="search"
                class="min-h-14 w-full rounded-control border-0 bg-white pr-12 pl-12 text-lg shadow-sm ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
            <button type="button" x-show="picker.q" x-cloak @click="pickerClearSearch()"
                class="tap absolute top-1/2 right-1 grid -translate-y-1/2 place-items-center rounded-full text-ink-muted hover:bg-cream-200">
                <x-icon name="x" class="size-5" /><span class="sr-only">Hapus pencarian</span>
            </button>
        </div>
        <template x-if="picker.scanSupported">
            <x-button variant="accent" size="lg" icon="qr" @click="startScan()">Pindai QR</x-button>
        </template>
    </div>

    <div class="flex gap-2" role="group" aria-label="Jenis ternak">
        @foreach (['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing'] as $value => $label)
            <button type="button" @click="pickerSetSpecies(@js($value))" :aria-pressed="(picker.species === @js($value)).toString()"
                class="focus-ring min-h-11 rounded-full px-4 font-semibold ring-1 ring-cream-300 transition aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800 bg-white text-brand-900">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Loading --}}
    <div x-show="picker.loading" aria-busy="true" class="flex flex-col gap-3">
        <x-skeleton variant="list-item" :count="4" />
    </div>

    {{-- Error --}}
    <template x-if="!picker.loading && picker.error">
        <x-empty-state title="Daftar ternak belum bisa dimuat" illustration="broken-fence" compact>
            <span x-text="picker.error"></span>
            <x-slot:actions><x-button icon="refresh" @click="pickerLoad()">Coba lagi</x-button></x-slot:actions>
        </x-empty-state>
    </template>

    {{-- Empty --}}
    <template x-if="!picker.loading && !picker.error && picker.items.length === 0">
        <x-empty-state title="Ternak tidak ditemukan" illustration="magnifier" compact>
            <span x-show="picker.q">Tidak ada ternak dengan nomor, nama, atau QR “<span x-text="picker.q"></span>”. Periksa ejaannya atau hapus pencarian.</span>
            <span x-show="!picker.q">Belum ada ternak yang bisa dicatat. Ternak yang sudah terjual atau diarsipkan tidak muncul di sini.</span>
            <x-slot:actions>
                <x-button variant="secondary" icon="x" x-show="picker.q" @click="pickerClearSearch()">Hapus pencarian</x-button>
            </x-slot:actions>
        </x-empty-state>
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
                                <x-icon name="cow" class="size-7" x-show="animal.species.value === 'cow'" />
                                <x-icon name="goat" class="size-7" x-show="animal.species.value !== 'cow'" />
                            </span>
                        </template>
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <span class="truncate text-lg font-bold text-brand-900" x-text="animal.display_name"></span>
                        <span class="truncate text-sm text-ink-muted">
                            <span x-text="animal.species.label"></span> · No. <span class="nums" x-text="animal.tag_number"></span><template x-if="animal.qr_code"><span> · QR <span class="nums" x-text="animal.qr_code"></span></span></template>
                        </span>
                        <span class="text-sm font-semibold" :class="weighedTone(animal) === 'warn' ? 'text-warn-700' : 'text-ink-muted'" x-text="weighedLabel(animal)"></span>
                    </span>
                    <template x-if="animal.status.value === 'booked'">
                        <x-records.tone-badge tone="animal.status.tone" text="animal.status.label" class="hidden sm:inline-flex" />
                    </template>
                    <x-icon name="chevron-right" class="size-6 shrink-0 text-ink-soft" />
                </button>
            </li>
        </template>
    </ul>

    <div x-show="!picker.loading && picker.next" x-cloak class="flex justify-center">
        <x-button variant="secondary" icon="chevron-down" loading-when="picker.loadingMore" @click="pickerMore()">Muat lagi</x-button>
    </div>

    {{-- QR scanner --}}
    <x-bottom-sheet name="pindai-qr" title="Arahkan kamera ke QR ternak" description="QR yang terbaca langsung memilih ternaknya." @overlay-closed="stopScan(false)">
        <div class="flex flex-col gap-3 pb-2">
            <div class="relative aspect-square w-full overflow-hidden rounded-2xl bg-brand-950">
                <video id="pindai-qr-video" playsinline muted class="size-full object-cover"></video>
                <div class="pointer-events-none absolute inset-[18%] rounded-3xl border-4 border-accent-300/90 motion-safe:animate-pulse" aria-hidden="true"></div>
            </div>
            <p x-show="picker.scanError" x-cloak class="font-semibold text-danger-700" role="alert" x-text="picker.scanError"></p>
            <x-button variant="secondary" block @click="stopScan()">Tutup kamera</x-button>
        </div>
    </x-bottom-sheet>
</section>
