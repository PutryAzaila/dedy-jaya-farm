{{--
    Health record form fields (records module): done vs scheduled, category cards,
    title suggestions, date presets, optional details (dose, officer, private cost, notes).
    Must sit inside a component built with shared/health-form.js (healthFormPart).

    @props
      prefix  string  id prefix (unique per page)
--}}
@props(['prefix' => 'kesehatan'])

<div class="flex flex-col gap-6">
    {{-- Done or scheduled (only when creating) --}}
    <fieldset x-show="!hediting" class="flex flex-col gap-2">
        <legend class="mb-1 text-lg font-bold text-brand-900">Sudah dilakukan atau nanti?</legend>
        <div class="grid grid-cols-2 gap-3">
            <button type="button" @click="setHealthType('done')" :aria-pressed="(hform.type === 'done').toString()"
                class="focus-ring flex min-h-20 flex-col items-start justify-center gap-1 rounded-2xl bg-white p-4 text-left ring-1 ring-cream-300 transition aria-pressed:bg-brand-50 aria-pressed:ring-2 aria-pressed:ring-brand-700">
                <span class="flex items-center gap-2 font-bold text-brand-900"><x-icon name="check-circle" class="size-6 text-success-600" /> Sudah dilakukan</span>
                <span class="text-sm text-ink-muted">Catat yang sudah dikerjakan</span>
            </button>
            <button type="button" @click="setHealthType('scheduled')" :aria-pressed="(hform.type === 'scheduled').toString()"
                class="focus-ring flex min-h-20 flex-col items-start justify-center gap-1 rounded-2xl bg-white p-4 text-left ring-1 ring-cream-300 transition aria-pressed:bg-brand-50 aria-pressed:ring-2 aria-pressed:ring-brand-700">
                <span class="flex items-center gap-2 font-bold text-brand-900"><x-icon name="calendar" class="size-6 text-info-600" /> Jadwalkan</span>
                <span class="text-sm text-ink-muted">Ingatkan untuk nanti</span>
            </button>
        </div>
    </fieldset>

    {{-- Category --}}
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-1 text-lg font-bold text-brand-900">Jenis kegiatan</legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <template x-for="category in categories" :key="category.value">
                <button type="button" @click="setCategory(category.value)" :aria-pressed="(hform.category === category.value).toString()"
                    class="focus-ring flex min-h-16 items-center gap-3 rounded-2xl bg-white px-3 py-2 text-left ring-1 ring-cream-300 transition aria-pressed:bg-brand-50 aria-pressed:ring-2 aria-pressed:ring-brand-700">
                    <span class="flex min-w-0 flex-col">
                        <span class="font-semibold text-brand-900" x-text="category.label"></span>
                        <span class="truncate text-xs text-ink-muted" x-text="category.hint"></span>
                    </span>
                </button>
            </template>
        </div>
        <p x-show="herrors.category" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="herrors.category"></p>
    </fieldset>

    {{-- Title + suggestions --}}
    <div class="flex flex-col gap-2">
        <x-form.input name="title" id="{{ $prefix }}-judul" label="Nama kegiatan" required x-model="hform.title" maxlength="150"
            placeholder="Contoh: Vaksin PMK" alpine-error="herrors.title" @input="herrors.title = null" />
        <div class="flex flex-wrap gap-2" x-show="titleSuggestions.length" aria-label="Pilihan cepat">
            <template x-for="suggestion in titleSuggestions" :key="suggestion">
                <button type="button" @click="hform.title = suggestion; herrors.title = null" :aria-pressed="(hform.title === suggestion).toString()"
                    class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800"
                    x-text="suggestion"></button>
            </template>
        </div>
    </div>

    {{-- Performed date (done records) --}}
    <div class="flex flex-col gap-2" x-show="hediting ? hediting.status.value === 'done' : !isScheduling">
        <label for="{{ $prefix }}-tanggal-dilakukan" class="font-semibold text-brand-900">Tanggal dilakukan</label>
        <div class="flex flex-wrap items-center gap-2">
            <input id="{{ $prefix }}-tanggal-dilakukan" type="date" x-model="hform.performed_at" :max="$fmt.todayIso()" @change="herrors.performed_at = null"
                :aria-invalid="herrors.performed_at ? 'true' : 'false'"
                class="nums min-h-12 flex-1 rounded-control border-0 bg-white px-4 shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600">
            <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300" :class="hform.performed_at === $fmt.todayIso() && 'bg-brand-50 ring-brand-400'" @click="hform.performed_at = $fmt.todayIso()">Hari ini</button>
            <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300" :class="hform.performed_at === $fmt.todayIso(-1) && 'bg-brand-50 ring-brand-400'" @click="hform.performed_at = $fmt.todayIso(-1)">Kemarin</button>
        </div>
        <p class="text-sm text-ink-muted" x-text="$fmt.formatDateLong(hform.performed_at, { withDay: true })"></p>
        <p x-show="herrors.performed_at" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="herrors.performed_at"></p>
    </div>

    {{-- Scheduled date (new schedule or open task) --}}
    <div class="flex flex-col gap-2" x-show="hediting ? hediting.is_open : isScheduling" x-cloak>
        <label for="{{ $prefix }}-tanggal-jadwal" class="font-semibold text-brand-900">Tanggal jadwal</label>
        <div class="flex flex-wrap gap-2">
            <template x-for="preset in schedulePresets" :key="preset.days">
                <button type="button" @click="scheduleIn(preset.days)" :aria-pressed="isPresetActive(preset.days).toString()"
                    class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800"
                    x-text="preset.label"></button>
            </template>
        </div>
        <input id="{{ $prefix }}-tanggal-jadwal" type="date" x-model="hform.scheduled_for" :min="$fmt.todayIso()" @change="herrors.scheduled_for = null"
            :aria-invalid="herrors.scheduled_for ? 'true' : 'false'"
            class="nums min-h-12 rounded-control border-0 bg-white px-4 shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600">
        <p class="text-sm text-ink-muted" x-show="hform.scheduled_for"><span x-text="$fmt.formatDateLong(hform.scheduled_for, { withDay: true })"></span> · <span x-text="$fmt.relativeDays(hform.scheduled_for)"></span></p>
        <p x-show="herrors.scheduled_for" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="herrors.scheduled_for"></p>
    </div>

    {{-- Next schedule after a done record --}}
    <div class="flex flex-col gap-2 rounded-2xl bg-info-50 p-4 ring-1 ring-info-100" x-show="!hediting && !isScheduling" x-cloak>
        <p class="font-semibold text-brand-900">Perlu diulang nanti? <span class="font-normal text-ink-soft">(boleh kosong)</span></p>
        <p class="text-sm text-ink-muted">Kami buatkan jadwal berikutnya supaya tidak lupa.</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="hform.next_scheduled_for = ''" :aria-pressed="(!hform.next_scheduled_for).toString()"
                class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800">Tidak perlu</button>
            <template x-for="preset in schedulePresets.slice(2)" :key="preset.days">
                <button type="button" @click="scheduleIn(preset.days, 'next_scheduled_for')" :aria-pressed="isPresetActive(preset.days, 'next_scheduled_for').toString()"
                    class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800"
                    x-text="preset.label"></button>
            </template>
        </div>
        <label for="{{ $prefix }}-jadwal-berikutnya" class="sr-only">Tanggal jadwal berikutnya</label>
        <input id="{{ $prefix }}-jadwal-berikutnya" type="date" x-model="hform.next_scheduled_for" :min="$fmt.todayIso(1)"
            class="nums min-h-12 rounded-control border-0 bg-white px-4 shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
        <p x-show="herrors.next_scheduled_for" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="herrors.next_scheduled_for"></p>
    </div>

    {{-- Skip reason (editing a skipped task) --}}
    <template x-if="hediting && hediting.status.value === 'skipped'">
        <x-form.input name="skip_reason" id="{{ $prefix }}-alasan" label="Alasan dilewati" x-model="hform.skip_reason" alpine-error="herrors.skip_reason" />
    </template>

    {{-- Optional details --}}
    <div class="rounded-2xl bg-white ring-1 ring-line">
        <button type="button" @click="hmore = !hmore" :aria-expanded="hmore.toString()" aria-controls="{{ $prefix }}-rincian"
            class="focus-ring flex min-h-14 w-full items-center justify-between gap-3 rounded-2xl px-4 text-left font-semibold text-brand-900">
            <span>Obat, petugas, biaya, keterangan <span class="font-normal text-ink-soft">(boleh kosong)</span></span>
            <x-icon name="chevron-down" class="size-5 transition" ::class="hmore && 'rotate-180'" />
        </button>
        <div id="{{ $prefix }}-rincian" x-show="hmore" x-collapse x-cloak>
            <div class="flex flex-col gap-4 border-t border-line p-4">
                <x-form.input name="product_or_dose" id="{{ $prefix }}-obat" label="Obat / dosis" optional x-model="hform.product_or_dose"
                    placeholder="Contoh: 2 ml, suntik di leher" maxlength="150" alpine-error="herrors.product_or_dose" />
                <x-form.input name="vet_name" id="{{ $prefix }}-petugas" label="Petugas / dokter hewan" optional x-model="hform.vet_name"
                    placeholder="Contoh: drh. Sari" maxlength="100" alpine-error="herrors.vet_name" />
                <div x-show="hediting ? !hediting.is_open : !isScheduling" x-data="rupiahInput({ value: hform.cost })"
                    x-effect="if (hform.cost === null && raw !== null) raw = null" @rupiah-change="hform.cost = $event.detail.value">
                    <x-form.field label="Biaya" for="{{ $prefix }}-biaya" optional hint="Hanya terlihat oleh pengelola, tidak tampil di website." alpine-error="herrors.cost">
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-4 font-semibold text-ink-muted">Rp</span>
                            <input id="{{ $prefix }}-biaya" x-bind="field" placeholder="0"
                                class="nums min-h-12 w-full rounded-control border-0 bg-white py-3 pr-4 pl-11 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                        </div>
                        <p class="text-sm text-ink-muted" x-show="words" x-text="words"></p>
                    </x-form.field>
                </div>
                <x-form.textarea name="description" id="{{ $prefix }}-keterangan" label="Keterangan" optional rows="3" x-model="hform.description"
                    placeholder="Contoh: gejala, saran dokter" alpine-error="herrors.description" />
                <x-form.input name="youtube_url" id="{{ $prefix }}-video" type="url" inputmode="url" label="Tautan video YouTube" optional
                    x-model="hform.youtube_url" placeholder="https://youtu.be/…" alpine-error="herrors.youtube_url" />
            </div>
        </div>
    </div>

    {{-- Public toggle --}}
    <label for="{{ $prefix }}-publik" class="flex min-h-14 cursor-pointer items-center justify-between gap-4 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
        <span class="flex flex-col">
            <span class="font-semibold text-brand-900">Tampilkan di website</span>
            <span class="text-sm text-ink-muted">Pembeli bisa melihat riwayat ini. Biaya tidak pernah ditampilkan.</span>
        </span>
        <input type="checkbox" role="switch" id="{{ $prefix }}-publik" x-model="hform.is_public" class="peer sr-only">
        <span class="relative h-8 w-14 shrink-0 rounded-full bg-cream-300 transition peer-checked:bg-brand-700 after:absolute after:top-1 after:left-1 after:size-6 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-6" aria-hidden="true"></span>
    </label>
</div>
