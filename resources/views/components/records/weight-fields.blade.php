{{--
    Weighing form fields (records module). Must sit inside a component built with
    shared/weight-form.js (weightFormPart) that provides weighTarget().

    @props
      prefix  string  id prefix (unique per page)
--}}
@props(['prefix' => 'timbang'])

<div class="flex flex-col gap-5">
    {{-- Weight: the one thing that matters, big and first --}}
    <div class="flex flex-col gap-2">
        <label for="{{ $prefix }}-bobot" class="text-lg font-bold text-brand-900">Bobot di timbangan</label>
        <div class="relative">
            <input id="{{ $prefix }}-bobot" type="text" inputmode="decimal" autocomplete="off" enterkeyhint="done"
                x-model="wform.weight_kg" @input="werrors.weight_kg = null" placeholder="0"
                :aria-invalid="werrors.weight_kg ? 'true' : 'false'" aria-describedby="{{ $prefix }}-bobot-info"
                class="nums min-h-20 w-full rounded-2xl border-0 bg-white py-3 pr-20 pl-5 text-5xl font-bold text-brand-900 shadow-sm ring-2 ring-inset ring-cream-300 placeholder:text-cream-400 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-danger-600">
            <span class="pointer-events-none absolute top-1/2 right-5 -translate-y-1/2 text-2xl font-bold text-ink-muted">kg</span>
        </div>
        <div id="{{ $prefix }}-bobot-info" class="flex min-h-7 flex-wrap items-center gap-2 text-ink-muted" aria-live="polite">
            <template x-if="werrors.weight_kg">
                <p class="flex items-center gap-1.5 font-semibold text-danger-700" role="alert"><x-icon name="alert" class="size-4" /><span x-text="werrors.weight_kg"></span></p>
            </template>
            <template x-if="!werrors.weight_kg && wdiff">
                <x-records.tone-badge tone="wdiff.tone" text="wdiff.text + ' dari timbang terakhir'" class="motion-safe:animate-pop" />
            </template>
            <template x-if="!werrors.weight_kg && !wdiff && weighTarget()?.current_weight_kg && !wediting">
                <span>Timbang terakhir: <strong class="nums" x-text="$fmt.kg(weighTarget().current_weight_kg)"></strong> (<span x-text="$fmt.formatDate(weighTarget().last_weighed_at)"></span>)</span>
            </template>
            <template x-if="!werrors.weight_kg && !weighTarget()?.current_weight_kg && !wediting">
                <span>Ini timbangan pertama ternak ini. Boleh pakai koma, contoh 32,5.</span>
            </template>
        </div>
    </div>

    {{-- Date --}}
    <div class="flex flex-col gap-2">
        <label for="{{ $prefix }}-tanggal" class="font-semibold text-brand-900">Tanggal timbang</label>
        <div class="flex flex-wrap items-center gap-2">
            <input id="{{ $prefix }}-tanggal" type="date" x-model="wform.weighed_at" :max="$fmt.todayIso()" @change="werrors.weighed_at = null"
                :aria-invalid="werrors.weighed_at ? 'true' : 'false'"
                class="nums min-h-12 flex-1 rounded-control border-0 bg-white px-4 text-base shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600">
            <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50"
                :class="wform.weighed_at === $fmt.todayIso() && 'bg-brand-50 ring-brand-400'" @click="wform.weighed_at = $fmt.todayIso(); werrors.weighed_at = null">Hari ini</button>
            <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50"
                :class="wform.weighed_at === $fmt.todayIso(-1) && 'bg-brand-50 ring-brand-400'" @click="wform.weighed_at = $fmt.todayIso(-1); werrors.weighed_at = null">Kemarin</button>
        </div>
        <p class="text-sm text-ink-muted" x-text="$fmt.formatDateLong(wform.weighed_at, { withDay: true })"></p>
        <p x-show="werrors.weighed_at" x-cloak class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert"><x-icon name="alert" class="mt-0.5 size-4" /><span x-text="werrors.weighed_at"></span></p>
    </div>

    {{-- Optional extras --}}
    <div class="rounded-2xl bg-white ring-1 ring-line">
        <button type="button" @click="wmore = !wmore" :aria-expanded="wmore.toString()" aria-controls="{{ $prefix }}-tambahan"
            class="focus-ring flex min-h-14 w-full items-center justify-between gap-3 rounded-2xl px-4 text-left font-semibold text-brand-900">
            <span class="flex items-center gap-2"><x-icon name="camera" class="size-5 text-brand-700" /> Foto, catatan, video <span class="font-normal text-ink-soft">(boleh kosong)</span></span>
            <x-icon name="chevron-down" class="size-5 transition" ::class="wmore && 'rotate-180'" />
        </button>
        <div id="{{ $prefix }}-tambahan" x-show="wmore" x-collapse x-cloak>
            <div class="flex flex-col gap-4 border-t border-line p-4">
                <div class="flex flex-col gap-2">
                    <span class="font-semibold text-brand-900">Foto timbangan</span>
                    <template x-if="wphoto.url || wphoto.existingUrl">
                        <div class="relative w-fit">
                            <img :src="wphoto.url || wphoto.existingUrl" alt="Foto timbangan" class="h-40 w-auto rounded-xl object-cover ring-1 ring-line">
                            <button type="button" @click="wphoto.url ? clearWeightPhoto() : removeExistingWeightPhoto()"
                                class="tap absolute -top-3 -right-3 grid place-items-center rounded-full bg-white text-danger-700 shadow ring-1 ring-line">
                                <x-icon name="trash" class="size-5" /><span class="sr-only">Hapus foto</span>
                            </button>
                        </div>
                    </template>
                    <label class="focus-ring inline-flex min-h-12 w-fit cursor-pointer items-center gap-2 rounded-control bg-cream-100 px-4 font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
                        <x-icon name="camera" class="size-5" />
                        <span x-text="wphoto.processing ? 'Menyiapkan foto…' : ((wphoto.url || wphoto.existingUrl) ? 'Ganti foto' : 'Ambil / pilih foto')"></span>
                        <input type="file" accept="image/*" capture="environment" class="sr-only" @change="pickWeightPhoto($event)">
                    </label>
                    <p x-show="werrors.photo" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="werrors.photo"></p>
                </div>
                <x-form.textarea name="note" id="{{ $prefix }}-catatan" label="Catatan" optional rows="3" x-model="wform.note"
                    placeholder="Contoh: nafsu makan bagus, pakan ditambah" alpine-error="werrors.note" />
                <x-form.input name="youtube_url" id="{{ $prefix }}-video" type="url" inputmode="url" label="Tautan video YouTube" optional
                    x-model="wform.youtube_url" placeholder="https://youtu.be/…" alpine-error="werrors.youtube_url" />
            </div>
        </div>
    </div>
</div>
