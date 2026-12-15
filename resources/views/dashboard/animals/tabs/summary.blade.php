{{--
    "Ringkasan" tab (ANIMALS module). Alpine "animalSummaryTab" (resources/js/pages/dashboard/animals/tabs/summary.js).
    Variables: $animal (shell model).
--}}
@php
    $canUpdate = auth()->user()->can('update', $animal);
    $canDelete = auth()->user()->can('delete', $animal);
    $archiveOptions = [
        'mati' => ['label' => 'Mati', 'description' => 'Ternak mati karena sakit atau kecelakaan'],
        'dipotong' => ['label' => 'Dipotong', 'description' => 'Disembelih untuk keperluan sendiri'],
        'lainnya' => ['label' => 'Lainnya', 'description' => 'Hilang, dihibahkan, dan lain-lain'],
    ];
@endphp

<div x-data="animalSummaryTab" class="flex flex-col gap-6">
    {{-- Skeleton --}}
    <div x-show="!animal && !$store.animal.error" aria-busy="true" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2"><x-skeleton variant="text-block" :lines="8" /></div>
        <x-skeleton variant="card" :label="false" />
    </div>

    <template x-if="animal">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Facts --}}
            <section class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card lg:col-span-2" aria-labelledby="judul-data-ternak" x-reveal>
                <h2 id="judul-data-ternak" class="text-lg font-bold text-brand-900">Data ternak</h2>
                <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                    <template x-for="fact in facts" :key="fact.label">
                        <div class="flex flex-col gap-0.5 border-b border-line py-3">
                            <dt class="text-sm font-semibold text-ink-muted" x-text="fact.label"></dt>
                            <dd class="nums font-semibold text-ink" x-text="fact.value"></dd>
                        </div>
                    </template>
                </dl>
                <div x-show="animal.description" class="flex flex-col gap-1">
                    <h3 class="text-sm font-semibold text-ink-muted">Keterangan untuk pembeli</h3>
                    <p class="whitespace-pre-line text-ink" x-text="animal.description"></p>
                </div>
                <template x-if="animal.archive">
                    <x-alert tone="warning" title="Ternak ini diarsipkan">
                        <span x-text="`Alasan: ${animal.archive.reason.label}${animal.archive.note ? ' – ' + animal.archive.note : ''}. Diarsipkan ${$fmt.formatDateLong(animal.archive.archived_at)}.`"></span>
                    </x-alert>
                </template>
            </section>

            {{-- Settings --}}
            <section class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card" aria-labelledby="judul-pengaturan-ternak" x-reveal="100">
                <h2 id="judul-pengaturan-ternak" class="text-lg font-bold text-brand-900">Tampilan di website</h2>

                <div class="flex items-center justify-between gap-4">
                    <div class="flex flex-col">
                        <span class="font-semibold text-brand-900" x-text="animal.is_published ? 'Tampil di website' : 'Disembunyikan'"></span>
                        <span class="text-sm text-ink-muted" x-text="animal.is_published ? 'Pembeli bisa melihat ternak ini.' : 'Pembeli tidak bisa melihat ternak ini.'"></span>
                    </div>
                    @if ($canUpdate)
                        <button type="button" role="switch" :aria-checked="animal.is_published" @click="togglePublish()" :disabled="busy === 'publish'"
                            class="focus-ring relative h-8 w-14 shrink-0 rounded-full transition disabled:opacity-60"
                            :class="animal.is_published ? 'bg-brand-700' : 'bg-cream-300'">
                            <span class="absolute top-1 left-1 size-6 rounded-full bg-white shadow transition motion-reduce:transition-none" :class="animal.is_published && 'translate-x-6'"></span>
                            <span class="sr-only">Tampilkan di website</span>
                        </button>
                    @endif
                </div>

                <div class="flex flex-col gap-2 border-t border-line pt-4">
                    <span class="font-semibold text-brand-900">Untuk qurban</span>
                    <span class="text-sm text-ink-muted" x-text="animal.is_qurban_eligible ? 'Saat ini: layak qurban.' : 'Saat ini: belum layak qurban.'"></span>
                    @if ($canUpdate)
                        <div class="grid grid-cols-3 gap-1 rounded-control bg-cream-200/80 p-1" role="radiogroup" aria-label="Pilihan qurban">
                            @foreach (['auto' => 'Otomatis', 'yes' => 'Ya', 'no' => 'Tidak'] as $mode => $label)
                                <button type="button" role="radio" :aria-checked="qurbanMode === @js($mode)" @click="setQurban(@js($mode))" :disabled="busy === 'qurban'"
                                    class="min-h-11 rounded-lg px-2 text-sm font-semibold text-ink-muted transition aria-checked:bg-white aria-checked:text-brand-900 aria-checked:shadow-sm">{{ $label }}</button>
                            @endforeach
                        </div>
                        <p class="text-xs text-ink-soft">Otomatis: sapi ≥ 2 tahun, kambing ≥ 1 tahun.</p>
                    @endif
                </div>
            </section>

            {{-- Danger zone --}}
            @if ($canUpdate || $canDelete)
                <section class="flex flex-col gap-4 rounded-card border-2 border-danger-100 bg-danger-50/40 p-5 lg:col-span-3" aria-labelledby="judul-zona-bahaya">
                    <div class="flex items-center gap-2">
                        <x-icon name="warning" class="size-6 text-danger-700" />
                        <h2 id="judul-zona-bahaya" class="text-lg font-bold text-danger-700">Zona bahaya</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @if ($canUpdate)
                            <div class="flex flex-col gap-3 rounded-control bg-white p-4 ring-1 ring-danger-100">
                                <template x-if="animal.status.value !== 'archived'">
                                    <div class="flex flex-col gap-3">
                                        <div>
                                            <p class="font-bold text-ink">Arsipkan ternak</p>
                                            <p class="text-sm text-ink-muted">Untuk ternak yang mati, dipotong, atau tidak ada lagi di kandang. Riwayat tetap tersimpan.</p>
                                        </div>
                                        <x-button variant="outline" icon="archive" @click="openArchive()" x-bind:disabled="animal.status.value === 'sold'">Arsipkan</x-button>
                                        <p x-show="animal.status.value === 'sold'" class="text-sm text-ink-soft">Ternak yang sudah terjual tidak perlu diarsipkan.</p>
                                    </div>
                                </template>
                                <template x-if="animal.status.value === 'archived'">
                                    <div class="flex flex-col gap-3">
                                        <div>
                                            <p class="font-bold text-ink">Kembalikan dari arsip</p>
                                            <p class="text-sm text-ink-muted">Ternak kembali ke daftar aktif dengan status Tersedia.</p>
                                        </div>
                                        <x-button variant="secondary" icon="undo" @click="unarchive()" loading-when="busy === 'unarchive'">Kembalikan</x-button>
                                    </div>
                                </template>
                            </div>
                        @endif
                        @if ($canDelete)
                            <div class="flex flex-col gap-3 rounded-control bg-white p-4 ring-1 ring-danger-100">
                                <div>
                                    <p class="font-bold text-ink">Pindahkan ke Sampah</p>
                                    <p class="text-sm text-ink-muted">Hanya jika ternak ini salah dimasukkan. Masih bisa dipulihkan dari Sampah.</p>
                                </div>
                                <x-button variant="danger" icon="trash" @click="moveToTrash()" loading-when="busy === 'delete'"
                                    x-bind:disabled="['booked', 'sold'].includes(animal.status.value)">Pindahkan ke Sampah</x-button>
                                <p x-show="animal.status.value === 'booked'" class="text-sm text-ink-soft">Batalkan booking-nya dulu sebelum menghapus.</p>
                                <p x-show="animal.status.value === 'sold'" class="text-sm text-ink-soft">Ternak yang sudah terjual tidak bisa dihapus.</p>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </template>

    @if ($canUpdate)
        <x-bottom-sheet name="arsipkan-ternak" title="Arsipkan ternak" description="Pilih alasan ternak ini tidak ada lagi di kandang.">
            <form id="form-arsip" class="flex flex-col gap-5" @submit.prevent="submitArchive()">
                <x-form.radio-cards name="archive_reason" label="Alasan" required :options="$archiveOptions" :columns="1"
                    alpine-error="archiveErrors.reason" x-model="archive.reason" />
                <x-form.field label="Keterangan" for="archive-note" alpine-error="archiveErrors.note"
                    hint="Contoh: sakit kembung, dipotong untuk acara keluarga.">
                    <textarea id="archive-note" rows="3" maxlength="1000" x-model="archive.note"
                        class="w-full rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none"></textarea>
                </x-form.field>
            </form>
            <x-slot:footer>
                <x-button variant="ghost" @click="$dispatch('close-modal', 'arsipkan-ternak')">Batal</x-button>
                <x-button variant="danger" icon="archive" type="submit" form="form-arsip" loading-when="busy === 'archive'">Lanjut arsipkan</x-button>
            </x-slot:footer>
        </x-bottom-sheet>
    @endif
</div>
