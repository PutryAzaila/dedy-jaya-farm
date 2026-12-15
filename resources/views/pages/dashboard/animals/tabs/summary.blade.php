{{--
    "Ringkasan" tab (ANIMALS module). Alpine "animalSummaryTab" (resources/js/pages/dashboard/animals/tabs/summary.js).
    Variables: $animal (shell model).
--}}
@php
    $canUpdate = auth()->user()->can('update', $animal);
    $canDelete = auth()->user()->can('delete', $animal);
    $canArchive = auth()->user()->can('archive', $animal);
    $canPublish = auth()->user()->can('publish', $animal);
    $archiveOptions = [
        'mati' => ['label' => 'Mati', 'description' => 'Ternak mati karena sakit atau kecelakaan'],
        'dipotong' => ['label' => 'Dipotong', 'description' => 'Disembelih untuk keperluan sendiri'],
        'lainnya' => ['label' => 'Lainnya', 'description' => 'Hilang, dihibahkan, dan lain-lain'],
    ];
@endphp

<div x-data="animalSummaryTab" class="flex flex-col gap-6">
    {{-- Skeleton --}}
    <div x-show="!animal && !$store.animal.error" aria-busy="true" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2"><x-ui.skeleton variant="text-block" :lines="8" /></div>
        <x-ui.skeleton variant="card" :label="false" />
    </div>

    <template x-if="animal">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Needs attention --}}
            <section x-show="attention.length" x-cloak class="flex flex-col gap-3 rounded-card bg-warn-50 p-5 ring-1 ring-warn-100 lg:col-span-3" aria-labelledby="judul-perhatian">
                <h2 id="judul-perhatian" class="flex items-center gap-2 text-lg font-bold text-warn-700"><x-ui.icon name="alert" class="size-5" /> Perlu perhatian</h2>
                <ul class="flex max-w-3xl flex-col gap-2">
                    <template x-for="item in attention" :key="item.text">
                        <li class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <span class="font-semibold text-ink" x-text="item.text"></span>
                            <x-ui.button size="sm" variant="secondary" ::href="item.href" href="#" x-text="item.action"></x-ui.button>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Facts (only what the header above does not already show) --}}
            <section class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card lg:col-span-2" aria-labelledby="judul-data-ternak" x-reveal>
                <h2 id="judul-data-ternak" class="text-lg font-bold text-brand-900">Data ternak</h2>
                <dl class="grid grid-cols-2 gap-x-6">
                    <template x-for="fact in facts" :key="fact.label">
                        <div class="flex min-w-0 flex-col gap-0.5 border-b border-line py-3">
                            <dt class="text-sm font-semibold text-ink-muted" x-text="fact.label"></dt>
                            <dd class="nums font-semibold break-words text-ink" x-text="fact.value"></dd>
                        </div>
                    </template>
                </dl>
                <div x-show="animal.description" class="flex flex-col gap-1">
                    <h3 class="text-sm font-semibold text-ink-muted">Keterangan untuk pembeli</h3>
                    <p class="whitespace-pre-line text-ink" x-text="animal.description"></p>
                </div>
                <template x-if="animal.archive">
                    <x-ui.alert tone="warning" title="Ternak ini diarsipkan">
                        <span x-text="`Alasan: ${animal.archive.reason.label}${animal.archive.note ? ' – ' + animal.archive.note : ''}. Diarsipkan ${$fmt.formatDateLong(animal.archive.archived_at)}.`"></span>
                    </x-ui.alert>
                </template>
            </section>

            {{-- Settings --}}
            <section class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card" aria-labelledby="judul-pengaturan-ternak" x-reveal="100">
                <h2 id="judul-pengaturan-ternak" class="text-lg font-bold text-brand-900">Tampilan di website</h2>

                @if ($canPublish)
                    <x-form.toggle name="" id="toggle-publish" label="Tampilkan di website" compact
                        description="Jika dimatikan, pembeli tidak bisa melihat ternak ini."
                        x-bind:checked="animal.is_published" x-bind:disabled="busy === 'publish'" @click.prevent="togglePublish()" />
                @else
                    <p class="font-semibold text-brand-900" x-text="animal.is_published ? 'Tampil di website' : 'Disembunyikan dari website'"></p>
                @endif

                <div class="flex flex-col gap-2 border-t border-line pt-4">
                    <span class="font-semibold text-brand-900">Untuk qurban</span>
                    <span class="text-sm text-ink-muted" x-text="animal.is_qurban_eligible ? 'Saat ini: layak qurban.' : 'Saat ini: belum layak qurban.'"></span>
                    @if ($canUpdate)
                        <x-form.segmented name="" label="Pilihan qurban" hide-label size="md" :options="['auto' => 'Otomatis', 'yes' => 'Ya', 'no' => 'Tidak']"
                            x-bind:checked="$el.value === qurbanMode" x-bind:disabled="busy === 'qurban'" @change="setQurban($event.target.value)" />
                        <p class="text-xs text-ink-muted">Otomatis: sapi umur 2 tahun ke atas, kambing umur 1 tahun ke atas.</p>
                    @endif
                </div>
            </section>

            {{-- Archive / delete --}}
            @if ($canArchive || $canDelete)
                <section class="flex flex-col gap-4 rounded-card border-2 border-danger-100 bg-danger-50/40 p-5 lg:col-span-3" aria-labelledby="judul-zona-bahaya">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="warning" class="size-6 text-danger-700" />
                        <h2 id="judul-zona-bahaya" class="text-lg font-bold text-danger-700">Hapus atau arsipkan</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @if ($canArchive)
                            <div class="flex flex-col gap-3 rounded-control bg-white p-4 ring-1 ring-danger-100">
                                <template x-if="animal.status.value !== 'archived'">
                                    <div class="flex flex-col gap-3">
                                        <div>
                                            <p class="font-bold text-ink">Arsipkan ternak</p>
                                            <p class="text-sm text-ink-muted">Untuk ternak yang mati, dipotong, atau tidak ada lagi di kandang. Riwayat tetap tersimpan.</p>
                                        </div>
                                        <x-ui.button variant="outline" icon="archive" @click="openArchive()" x-bind:disabled="animal.status.value === 'sold'">Arsipkan</x-ui.button>
                                        <p x-show="animal.status.value === 'sold'" class="text-sm text-ink-muted">Ternak yang sudah terjual tidak perlu diarsipkan.</p>
                                    </div>
                                </template>
                                <template x-if="animal.status.value === 'archived'">
                                    <div class="flex flex-col gap-3">
                                        <div>
                                            <p class="font-bold text-ink">Kembalikan dari arsip</p>
                                            <p class="text-sm text-ink-muted">Ternak kembali ke daftar aktif dengan status Tersedia.</p>
                                        </div>
                                        <x-ui.button variant="secondary" icon="undo" @click="unarchive()" loading-when="busy === 'unarchive'">Kembalikan</x-ui.button>
                                    </div>
                                </template>
                            </div>
                        @endif
                        @if ($canDelete)
                            <div class="flex flex-col gap-3 rounded-control bg-white p-4 ring-1 ring-danger-100">
                                <div>
                                    <p class="font-bold text-ink">Hapus ternak</p>
                                    <p class="text-sm text-ink-muted">Hanya jika ternak ini salah dimasukkan. Masih bisa dipulihkan dari Sampah.</p>
                                </div>
                                <x-ui.button variant="danger" icon="trash" @click="moveToTrash()" loading-when="busy === 'delete'"
                                    x-bind:disabled="['booked', 'sold'].includes(animal.status.value)">Hapus (bisa dipulihkan)</x-ui.button>
                                <p x-show="animal.status.value === 'booked'" class="text-sm text-ink-muted">Batalkan booking-nya dulu sebelum menghapus.</p>
                                <p x-show="animal.status.value === 'sold'" class="text-sm text-ink-muted">Ternak yang sudah terjual tidak bisa dihapus.</p>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </template>

    @if ($canArchive)
        <x-ui.bottom-sheet name="arsipkan-ternak" title="Arsipkan ternak" description="Pilih alasan ternak ini tidak ada lagi di kandang.">
            <form id="form-arsip" class="flex flex-col gap-5" @submit.prevent="submitArchive()">
                <x-form.radio-cards name="archive_reason" label="Alasan" required :options="$archiveOptions" :columns="1"
                    alpine-error="archiveErrors.reason" x-model="archive.reason" />
                <x-form.textarea name="archive_note" id="archive-note" label="Keterangan" optional rows="3" maxlength="1000" x-model="archive.note"
                    alpine-error="archiveErrors.note" hint="Contoh: sakit kembung, dipotong untuk acara keluarga." />
            </form>
            <x-slot:footer>
                <x-ui.button variant="ghost" @click="$dispatch('close-modal', 'arsipkan-ternak')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="archive" type="submit" form="form-arsip" loading-when="busy === 'archive'">Lanjut arsipkan</x-ui.button>
            </x-slot:footer>
        </x-ui.bottom-sheet>
    @endif
</div>
