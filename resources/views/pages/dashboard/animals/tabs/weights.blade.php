{{--
    Animal detail → "Timbang" tab (records module). Data: GET /api/v1/animals/{id}/weights.
    JS: resources/js/pages/dashboard/animals/tabs/weights.js (Alpine.data 'animalWeightsTab').
    Receives $animal (App\Models\Animal).
--}}
@php
    $weightsConfig = [
        'animalId' => $animal->id,
        'displayName' => $animal->display_name,
        'maxWeightKg' => $animal->species->maxWeightKg(),
        'canRecord' => \App\Services\Records\RecordingGuard::reasonNotRecordable($animal) === null,
        'cannotRecordReason' => \App\Services\Records\RecordingGuard::reasonNotRecordable($animal),
    ];
@endphp
<div x-data="animalWeightsTab" class="flex flex-col gap-5">
    <script type="application/json" id="records-weights-config">{!! json_encode($weightsConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-brand-900">Riwayat timbang</h2>
            <p class="text-ink-muted">Bobot dan pertambahannya dari waktu ke waktu.</p>
        </div>
        <template x-if="can.create && canRecord">
            <x-ui.button icon="scale" @click="openCreate()">Catat timbang</x-ui.button>
        </template>
    </div>

    <template x-if="!canRecord && cannotRecordReason">
        <x-ui.alert tone="info"><span x-text="cannotRecordReason"></span> Catatan lama masih bisa diubah.</x-ui.alert>
    </template>

    {{-- Loading --}}
    <div x-show="loading" aria-busy="true" class="flex flex-col gap-4">
        <div class="grid grid-cols-3 gap-2"><x-ui.skeleton variant="stat" :count="3" :label="false" /></div>
        <x-ui.skeleton variant="chart" :label="false" />
        <x-ui.skeleton variant="list-item" :count="3" />
    </div>

    {{-- Error --}}
    <template x-if="!loading && error">
        <x-ui.empty-state title="Riwayat timbang belum bisa dimuat" illustration="broken-fence" compact>
            <span x-text="error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="loading = true; load()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </template>

    {{-- Empty --}}
    <template x-if="isEmpty">
        <x-ui.empty-state title="Belum pernah ditimbang" illustration="cow" compact>
            Timbang rutin tiap bulan supaya pertambahan bobot terlihat jelas di grafik.
            <x-slot:actions>
                <template x-if="can.create && canRecord"><x-ui.button icon="scale" @click="openCreate()">Catat timbang pertama</x-ui.button></template>
            </x-slot:actions>
        </x-ui.empty-state>
    </template>

    <template x-if="!loading && !error && records.length">
        <div class="flex flex-col gap-5">
            <template x-if="isStale">
                <x-ui.alert tone="warn" title="Sudah lama tidak ditimbang">
                    Terakhir ditimbang <strong x-text="summary.days_since_last_weighing"></strong> hari lalu. Sebaiknya timbang lagi.
                </x-ui.alert>
            </template>

            {{-- Progress summary --}}
            <p class="rounded-2xl bg-brand-50 px-4 py-3 text-lg font-semibold text-brand-900" x-show="summary.total_gain_kg !== null && summary.total_days">
                <span x-text="(summary.total_gain_kg >= 0 ? 'Naik ' : 'Turun ') + $fmt.number(Math.abs(summary.total_gain_kg)) + ' kg dalam ' + summary.total_days + ' hari'"></span><span x-show="summary.adg_kg !== null" x-text="', sekitar ' + $fmt.number(Math.abs(summary.adg_kg)) + ' kg per hari.'"></span>
            </p>
            <dl class="grid grid-cols-3 gap-2 sm:gap-3" x-reveal.stagger>
                <div class="min-w-0 rounded-2xl bg-white p-3 ring-1 ring-line sm:p-4">
                    <dt class="text-sm font-semibold text-ink-muted">Sekarang</dt>
                    <dd class="nums text-xl font-bold break-words text-brand-900 sm:text-2xl" x-text="kg(summary.latest.weight_kg)"></dd>
                    <dd class="text-sm text-ink-muted" x-text="$fmt.timeAgo(summary.latest.weighed_at)"></dd>
                </div>
                <div class="min-w-0 rounded-2xl bg-white p-3 ring-1 ring-line sm:p-4">
                    <dt class="text-sm font-semibold text-ink-muted">Timbang lalu</dt>
                    <dd class="nums text-xl font-bold break-words sm:text-2xl" :class="summary.last_change_kg === null ? 'text-ink-muted' : (summary.last_change_kg < 0 ? 'text-danger-700' : 'text-success-700')"
                        x-text="summary.last_change_kg === null ? '–' : changeLabel(summary.last_change_kg).short"></dd>
                    <dd class="text-sm text-ink-muted" x-text="summary.last_change_days ? summary.last_change_days + ' hari' : 'belum ada'"></dd>
                </div>
                <div class="min-w-0 rounded-2xl bg-white p-3 ring-1 ring-line sm:p-4">
                    <dt class="text-sm font-semibold text-ink-muted">Per hari</dt>
                    <dd class="nums text-xl font-bold break-words text-brand-900 sm:text-2xl" x-text="summary.adg_kg === null ? '–' : (summary.adg_kg > 0 ? '+' : '') + $fmt.number(summary.adg_kg) + ' kg'"></dd>
                    <dd class="text-sm text-ink-muted">rata-rata</dd>
                </div>
            </dl>

            {{-- Chart --}}
            <template x-if="records.length > 1">
                <figure class="rounded-card bg-white p-4 shadow-card ring-1 ring-line sm:p-5" x-intersect="chartPending && renderChart()">
                    <figcaption class="mb-3 font-bold text-brand-900">Grafik bobot</figcaption>
                    <div class="relative h-56 sm:h-64"><canvas x-ref="weightChart" role="img" aria-label="Grafik perkembangan bobot"></canvas></div>
                </figure>
            </template>

            {{-- History --}}
            <ul class="flex max-w-3xl flex-col gap-3">
                <template x-for="record in records" :key="record.id">
                    <li class="flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-line sm:flex-row sm:items-center">
                        <div class="flex flex-1 items-center gap-4">
                            <template x-if="record.photo">
                                <a :href="record.photo.url" target="_blank" rel="noopener" class="shrink-0">
                                    <img :src="record.photo.url" alt="Foto timbangan" class="size-16 rounded-xl object-cover ring-1 ring-line" loading="lazy">
                                </a>
                            </template>
                            <div class="flex min-w-0 flex-col gap-1">
                                <p class="flex flex-wrap items-center gap-2">
                                    <span class="nums text-xl font-bold text-brand-900" x-text="kg(record.weight_kg)"></span>
                                    <template x-if="record.change_kg !== null">
                                        <x-records.tone-badge tone="changeLabel(record.change_kg).tone" text="changeLabel(record.change_kg).short" />
                                    </template>
                                </p>
                                <p class="text-ink-muted"><span x-text="date(record.weighed_at)"></span><span x-show="record.created_by" x-text="' · dicatat ' + record.created_by?.name"></span></p>
                                <p class="text-ink" x-show="record.note" x-text="record.note"></p>
                                <a x-show="record.youtube_url" :href="record.youtube_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 underline underline-offset-4">
                                    <x-ui.icon name="external" class="size-4" /> Tonton video
                                </a>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2" x-show="can.update || can.delete">
                            <x-ui.button variant="ghost" size="sm" icon="edit" x-show="can.update" @click="openEdit(record)">Ubah</x-ui.button>
                            <x-ui.button variant="ghost" size="sm" icon="trash" class="text-danger-700" x-show="can.delete" @click="remove(record)">Hapus</x-ui.button>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </template>

    <x-ui.bottom-sheet name="form-timbang" title="Catat timbang">
        <form id="form-timbang-tab" class="pb-2" @submit.prevent="submit()" novalidate>
            <p class="mb-4 text-ink-muted" x-text="wediting ? 'Ubah catatan ' + date(wediting.weighed_at) : animal.display_name"></p>
            <x-records.weight-fields prefix="tab-timbang" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'form-timbang')">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-timbang-tab" icon="check" loading-when="wsaving"><span x-text="wediting ? 'Simpan perubahan' : 'Simpan bobot'">Simpan bobot</span></x-ui.button>
        </x-slot:footer>
    </x-ui.bottom-sheet>
</div>
