{{--
    Animal detail → "Kesehatan & Jadwal" tab (records module). Data: GET /api/v1/animals/{id}/health-records.
    JS: resources/js/pages/dashboard/animals/tabs/health.js (Alpine.data 'animalHealthTab').
    Receives $animal (App\Models\Animal).
--}}
@php
    $healthConfig = [
        'animalId' => $animal->id,
        'displayName' => $animal->display_name,
        'canRecord' => \App\Services\Records\RecordingGuard::reasonNotRecordable($animal) === null,
        'cannotRecordReason' => \App\Services\Records\RecordingGuard::reasonNotRecordable($animal),
    ];
@endphp
<div x-data="animalHealthTab" class="flex flex-col gap-5">
    <script type="application/json" id="records-health-tab-config">{!! json_encode($healthConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-brand-900">Kesehatan & jadwal</h2>
            <p class="text-ink-muted">Vaksin, obat cacing, vitamin, perawatan dan pengobatan.</p>
        </div>
        <template x-if="can.create && canRecord">
            <div class="flex flex-wrap gap-2 [&>*]:flex-1 sm:[&>*]:flex-none">
                <x-ui.button icon="plus" @click="openCreate('done')">Catat</x-ui.button>
                <x-ui.button variant="secondary" icon="calendar" @click="openCreate('scheduled')">Buat jadwal</x-ui.button>
            </div>
        </template>
    </div>

    <template x-if="!canRecord && cannotRecordReason">
        <x-ui.alert tone="info"><span x-text="cannotRecordReason"></span> Catatan lama masih bisa diubah.</x-ui.alert>
    </template>

    <div x-show="loading" aria-busy="true" class="flex flex-col gap-3">
        <x-ui.skeleton variant="list-item" :count="4" />
    </div>

    <template x-if="!loading && error">
        <x-ui.empty-state title="Catatan kesehatan belum bisa dimuat" illustration="broken-fence" compact>
            <span x-text="error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="loading = true; load()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </template>

    <template x-if="isEmpty">
        <x-ui.empty-state title="Belum ada catatan kesehatan" illustration="barn" compact>
            Catat vaksin atau obat cacing yang sudah diberikan, atau buat jadwal berikutnya supaya tidak lupa.
            <x-slot:actions>
                <template x-if="can.create && canRecord"><x-ui.button icon="calendar" @click="openCreate('scheduled')">Buat jadwal pertama</x-ui.button></template>
            </x-slot:actions>
        </x-ui.empty-state>
    </template>

    {{-- Upcoming / open tasks --}}
    <section x-show="!loading && openTasks.length" x-cloak class="flex flex-col gap-3" aria-labelledby="jadwal-ternak">
        <h3 id="jadwal-ternak" class="flex items-center gap-2 text-lg font-bold text-brand-900">
            <x-ui.icon name="calendar" class="size-5 text-info-600" /> Jadwal berikutnya
            <span class="nums rounded-full bg-cream-200 px-2 text-sm text-ink-muted" x-text="openTasks.length"></span>
        </h3>
        <ul class="flex max-w-3xl flex-col gap-3">
            <template x-for="task in openTasks" :key="task.id">
                <li class="flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 sm:flex-row sm:items-center"
                    :class="task.status.value === 'overdue' ? 'ring-danger-100 bg-danger-50' : 'ring-line'">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <p class="text-lg font-bold break-words text-brand-900" x-text="task.title"></p>
                        <p class="flex flex-wrap items-center gap-2">
                            <x-records.tone-badge tone="due(task).tone" text="due(task).label" />
                            <span class="text-ink-muted" x-text="$fmt.formatDateLong(task.scheduled_for, { withDay: true })"></span>
                            <span class="text-sm text-ink-muted" x-text="'· ' + task.category.label"></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2" x-show="can.complete || can.update">
                        <x-ui.button icon="check" class="flex-1 sm:flex-none" x-show="can.complete" @click="complete(task)">Selesai</x-ui.button>
                        <x-ui.button variant="ghost" size="sm" icon="edit" x-show="can.update" @click="openEdit(task)">Ubah</x-ui.button>
                        <x-ui.button variant="ghost" size="sm" x-show="can.complete" @click="skip(task)">Lewati</x-ui.button>
                    </div>
                </li>
            </template>
        </ul>
    </section>

    {{-- History --}}
    <section x-show="!loading && history.length" x-cloak class="flex flex-col gap-3" aria-labelledby="riwayat-kesehatan">
        <h3 id="riwayat-kesehatan" class="flex items-center gap-2 text-lg font-bold text-brand-900"><x-ui.icon name="heart-pulse" class="size-5 text-brand-700" /> Riwayat</h3>
        <ol class="relative flex max-w-3xl flex-col gap-3 border-l-2 border-cream-300 pl-5">
            <template x-for="record in history" :key="record.id">
                <li class="relative">
                    <span class="absolute top-5 -left-[1.72rem] size-3.5 rounded-full ring-4 ring-cream-100" :class="record.status.value === 'skipped' ? 'bg-cream-400' : 'bg-success-600'" aria-hidden="true"></span>
                    <article class="flex flex-col gap-2 rounded-2xl bg-white p-4 ring-1 ring-line sm:flex-row sm:items-start">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="text-lg font-bold text-brand-900" x-text="record.title"></span>
                                <x-records.tone-badge tone="record.category.tone" text="record.category.label" />
                                <template x-if="record.status.value === 'skipped'"><x-records.tone-badge tone="record.status.tone" text="record.status.label" /></template>
                                <span x-show="!record.is_public" class="inline-flex items-center gap-1 text-sm text-ink-muted"><x-ui.icon name="eye-off" class="size-4" /> Tidak tampil di website</span>
                            </p>
                            <p class="text-ink-muted" x-text="historyText(record)"></p>
                            <p class="text-ink" x-show="record.skip_reason" x-text="'Alasan: ' + record.skip_reason"></p>
                            <p class="text-sm text-ink-muted" x-show="record.product_or_dose || record.vet_name"
                                x-text="[record.product_or_dose, record.vet_name].filter(Boolean).join(' · ')"></p>
                            <p class="text-sm font-semibold text-ink-muted" x-show="record.cost" x-text="'Biaya ' + $fmt.rupiah(record.cost) + ' (pribadi)'"></p>
                            <p class="text-ink" x-show="record.description" x-text="record.description"></p>
                        </div>
                        <div class="flex flex-wrap gap-1" x-show="can.complete || can.update || can.delete">
                            <template x-if="record.is_task && can.complete"><x-ui.button variant="ghost" size="sm" icon="undo" @click="reopen(record)">Buka lagi</x-ui.button></template>
                            <x-ui.button variant="ghost" size="sm" icon="edit" x-show="can.update" @click="openEdit(record)">Ubah</x-ui.button>
                            <x-ui.button variant="ghost" size="sm" icon="trash" class="text-danger-700" x-show="can.delete" @click="remove(record)">Hapus</x-ui.button>
                        </div>
                    </article>
                </li>
            </template>
        </ol>
    </section>

    <x-ui.bottom-sheet name="form-kesehatan" title="Catatan kesehatan" size="lg">
        <form id="form-kesehatan-tab" class="pb-2" @submit.prevent="submit()" novalidate>
            <p class="mb-4 text-ink-muted" x-text="animal.display_name"></p>
            <x-records.health-fields prefix="tab-kesehatan" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'form-kesehatan')">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-kesehatan-tab" icon="check" loading-when="hsaving"><span x-text="hsubmitLabel">Simpan</span></x-ui.button>
        </x-slot:footer>
    </x-ui.bottom-sheet>

    <x-records.task-sheets />
</div>
