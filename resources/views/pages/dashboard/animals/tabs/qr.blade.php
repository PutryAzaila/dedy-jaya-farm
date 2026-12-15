{{--
    Animal detail → "QR" tab (QR module). Included by the ANIMALS detail shell via
    @includeIf('pages.dashboard.animals.tabs.qr', ['animal' => $animal]). Accepts $animal (model) or $animalId.
    Data: GET /api/v1/animals/{id}/qr-tag; JS: resources/js/pages/dashboard/animals/tabs/qr.js ("animalQrTab").
--}}
@php
    $qrAnimalId = isset($animal) ? $animal->getKey() : ($animalId ?? null);
@endphp
<div x-data="animalQrTab({ animalId: @js($qrAnimalId), printUrl: @js(route('dashboard.qr.print')), qrPageUrl: @js(route('dashboard.qr.index')) })"
    data-animal-id="{{ $qrAnimalId }}" class="flex flex-col gap-5">

    {{-- Loading --}}
    <div x-show="loading" class="grid grid-cols-1 gap-5 md:grid-cols-[auto_1fr]" aria-busy="true">
        <div class="skeleton size-56 rounded-card" aria-hidden="true"></div>
        <div class="flex flex-col gap-3"><x-ui.skeleton variant="lines" :lines="4" /></div>
    </div>

    {{-- Error --}}
    <template x-if="!loading && error">
        <x-ui.empty-state compact title="Data QR gagal dimuat" illustration="broken-fence">
            <span x-text="error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </template>

    {{-- Has a tag --}}
    <template x-if="!loading && data && data.tag">
        <div class="flex flex-col gap-5 motion-safe:animate-fade-up">
            <x-ui.card padding="lg">
                <div class="flex flex-col items-center gap-6 md:flex-row md:items-start">
                    <div class="w-56 shrink-0 rounded-card bg-white p-2 ring-1 ring-cream-300 [&_svg]:h-auto [&_svg]:w-full" role="img" :aria-label="`Gambar QR ${data.tag.code}`" x-html="data.tag.svg"></div>
                    <div class="flex w-full min-w-0 flex-col gap-3 text-center md:text-left">
                        <span class="inline-flex w-fit items-center gap-1.5 self-center rounded-full bg-success-100 px-3 py-1 text-sm font-bold text-success-700 md:self-start"><x-ui.icon name="check" class="size-4" /> QR terpasang</span>
                        <p class="font-mono text-4xl font-extrabold tracking-widest text-brand-900" x-text="data.tag.code"></p>
                        <p class="text-ink-muted">
                            Dipasang <span x-text="$fmt.formatDate(data.tag.assigned_at)"></span>.
                            Saat dipindai, pembeli langsung membuka halaman ternak ini.
                        </p>
                        <p class="break-all rounded-xl bg-cream-100 px-3 py-2 font-mono text-sm text-ink" x-text="data.tag.display_url"></p>
                        <p class="flex items-center justify-center gap-2 text-ink md:justify-start">
                            <x-ui.icon name="eye" class="size-5 text-info-700" />
                            <span x-text="scanSummary()"></span>
                        </p>
                    </div>
                </div>
                <x-slot:footer>
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        <template x-if="$store.auth.can('dashboard:qr:print')">
                            <x-ui.button size="lg" icon="printer" ::href="printLink([data.tag.id])" href="#">Cetak label</x-ui.button>
                        </template>
                        <template x-if="$store.auth.can('dashboard:qr:print')">
                            <x-ui.button variant="secondary" icon="download" ::href="data.tag.download_png_url" href="#" download>Simpan gambar</x-ui.button>
                        </template>
                        <x-ui.button variant="secondary" icon="external" ::href="data.tag.url" href="#" target="_blank" rel="noopener">Tes pindai</x-ui.button>
                        <template x-if="$store.auth.can('dashboard:qr:release')">
                            <x-ui.button variant="ghost" class="text-danger-700 hover:bg-danger-50 sm:ml-auto" icon="x" loading-when="busy" @click="release()">Lepas QR</x-ui.button>
                        </template>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </template>

    {{-- No tag yet --}}
    <template x-if="!loading && data && !data.tag">
        <div class="flex flex-col gap-4 motion-safe:animate-fade-up">
            <x-ui.card padding="lg">
                <div class="flex flex-col items-center gap-3 text-center">
                    <x-ui.illustration name="barn" class="w-32" />
                    <h3 class="text-xl font-bold text-brand-900">Ternak ini belum punya QR</h3>
                    <p class="max-w-md text-ink-muted">Dengan QR di kandang, pembeli cukup memindai pakai kamera HP untuk melihat berat, umur, dan riwayat kesehatan ternak ini.</p>

                    <template x-if="!data.can_manage">
                        <p class="rounded-xl bg-cream-100 px-4 py-3 text-ink">Minta pemilik peternakan untuk membuat QR ternak ini.</p>
                    </template>
                    <template x-if="data.can_manage && !data.can_attach">
                        <x-ui.alert tone="warn" icon="alert"><span x-text="data.attach_blocked_reason"></span></x-ui.alert>
                    </template>
                    <template x-if="data.can_manage && data.can_attach">
                        <div class="flex w-full max-w-md flex-col gap-2">
                            <template x-if="$store.auth.can('dashboard:qr:create')">
                                <div class="flex flex-col gap-2">
                                    <x-ui.button size="lg" block icon="qr" loading-when="busy" @click="createAndAttach()">Buat &amp; pasang QR</x-ui.button>
                                    <p class="text-sm text-ink-muted">Kode baru: <b class="font-mono text-brand-900" x-text="data.next_code"></b></p>
                                </div>
                            </template>
                            <x-ui.button variant="secondary" block icon="tag" @click="toggleFreeTags()">
                                <span x-text="freeTags.open ? 'Tutup daftar label kosong' : 'Pakai label QR kosong yang sudah dicetak'">Pakai label QR kosong yang sudah dicetak</span>
                            </x-ui.button>
                        </div>
                    </template>
                </div>
            </x-ui.card>

            <div x-show="freeTags.open" x-collapse>
                <x-ui.card>
                    <x-slot:header><h3 class="font-bold text-brand-900">Pilih label QR kosong</h3></x-slot:header>
                    <div x-show="freeTags.loading" class="flex flex-col gap-2" aria-busy="true"><x-ui.skeleton variant="list-item" :count="3" /></div>
                    <template x-if="!freeTags.loading && freeTags.error">
                        <x-ui.alert tone="danger" title="Label kosong gagal dimuat">
                            <x-slot:actions><x-ui.button size="sm" variant="secondary" icon="refresh" @click="loadFreeTags()">Coba lagi</x-ui.button></x-slot:actions>
                        </x-ui.alert>
                    </template>
                    <template x-if="!freeTags.loading && !freeTags.error && freeTags.items.length === 0">
                        <x-ui.empty-state compact title="Tidak ada label kosong" illustration="empty-box">
                            Semua label sudah terpasang. Pakai tombol "Buat &amp; pasang QR" di atas.
                        </x-ui.empty-state>
                    </template>
                    <ul x-show="!freeTags.loading && freeTags.items.length > 0" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <template x-for="tag in freeTags.items" :key="tag.id">
                            <li>
                                <button type="button" @click="attachExisting(tag)" :disabled="busy"
                                    class="flex min-h-16 w-full items-center gap-3 rounded-xl bg-white px-3 py-2 text-left ring-1 ring-inset ring-cream-300 transition hover:bg-brand-50 hover:ring-brand-300 focus-ring disabled:opacity-60">
                                    <img :src="tag.svg_url" alt="" width="48" height="48" loading="lazy" class="size-12 rounded-lg ring-1 ring-cream-300">
                                    <span class="flex-1">
                                        <b class="block font-mono text-lg text-brand-900" x-text="tag.code"></b>
                                        <span class="text-sm text-ink-muted" x-text="tag.label_note || 'Label kosong'"></span>
                                    </span>
                                    <x-ui.icon name="chevron-right" class="size-5 text-ink-soft" />
                                </button>
                            </li>
                        </template>
                    </ul>
                </x-ui.card>
            </div>
        </div>
    </template>

    {{-- History --}}
    <template x-if="!loading && data && data.history.length > 0">
        <details class="group rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-lg font-bold text-brand-900 focus-ring">
                <span class="flex items-center gap-2"><x-ui.icon name="clock" class="size-5" /> Riwayat QR ternak ini</span>
                <x-ui.icon name="chevron-down" class="size-5 transition group-open:rotate-180" />
            </summary>
            <ol class="mt-3 flex flex-col divide-y divide-cream-200">
                <template x-for="row in data.history" :key="row.id">
                    <li class="flex items-center justify-between gap-3 py-3">
                        <b class="font-mono text-brand-900" x-text="row.code"></b>
                        <span class="text-right text-sm text-ink-muted"
                            x-text="row.released_at ? `${$fmt.formatDate(row.assigned_at)} – ${$fmt.formatDate(row.released_at)}` : `Sejak ${$fmt.formatDate(row.assigned_at)} (sekarang)`"></span>
                    </li>
                </template>
            </ol>
        </details>
    </template>
</div>
