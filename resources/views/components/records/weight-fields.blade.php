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
        <x-form.number-stepper name="weight_kg" id="{{ $prefix }}-bobot" label="Bobot di timbangan" unit="kg" step="0.5" :min="1" :decimals="1" size="lg"
            placeholder="contoh 350" hint="Boleh pakai koma, contoh 32,5." alpine-error="werrors.weight_kg"
            x-model="wform.weight_kg" @change="werrors.weight_kg = null" />
        <div id="{{ $prefix }}-bobot-info" class="flex min-h-7 flex-wrap items-center gap-2 text-ink-muted" aria-live="polite">
            <template x-if="!werrors.weight_kg && wdiff">
                <x-records.tone-badge tone="wdiff.tone" text="wdiff.text + ' dari timbang terakhir'" class="motion-safe:animate-pop" />
            </template>
            <template x-if="!werrors.weight_kg && !wdiff && weighTarget()?.current_weight_kg && !wediting">
                <span>Timbang terakhir: <strong class="nums" x-text="$fmt.kg(weighTarget().current_weight_kg)"></strong> (<span x-text="$fmt.formatDate(weighTarget().last_weighed_at)"></span>)</span>
            </template>
            <template x-if="!werrors.weight_kg && !weighTarget()?.current_weight_kg && !wediting">
                <span>Ini timbangan pertama ternak ini.</span>
            </template>
        </div>
        <template x-if="!wediting && weighTarget()?.current_weight_kg">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="wform.weight_kg = Number(weighTarget().current_weight_kg); werrors.weight_kg = null"
                    class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:ring-brand-300">Sama seperti terakhir</button>
                <button type="button" @click="wform.weight_kg = Math.round(((wparsed ?? Number(weighTarget().current_weight_kg)) + 1) * 10) / 10; werrors.weight_kg = null"
                    class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:ring-brand-300">+1 kg</button>
            </div>
        </template>
    </div>

    {{-- Date --}}
    <x-form.date name="" id="{{ $prefix }}-tanggal" label="Tanggal timbang" max="today" x-model="wform.weighed_at"
        @change="werrors.weighed_at = null" alpine-error="werrors.weighed_at" />

    {{-- Optional extras --}}
    <div class="rounded-2xl bg-white ring-1 ring-line">
        <button type="button" @click="wmore = !wmore" :aria-expanded="wmore.toString()" aria-controls="{{ $prefix }}-tambahan"
            class="focus-ring flex min-h-14 w-full items-center justify-between gap-3 rounded-2xl px-4 text-left font-semibold text-brand-900">
            <span class="flex items-center gap-2"><x-ui.icon name="camera" class="size-5 text-brand-700" /> Foto, catatan, video <span class="font-normal text-ink-muted">(boleh kosong)</span></span>
            <x-ui.icon name="chevron-down" class="size-5 transition" ::class="wmore && 'rotate-180'" />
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
                                <x-ui.icon name="trash" class="size-5" /><span class="sr-only">Hapus foto</span>
                            </button>
                        </div>
                    </template>
                    <label class="focus-ring inline-flex min-h-12 w-fit cursor-pointer items-center gap-2 rounded-control bg-cream-100 px-4 font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
                        <x-ui.icon name="camera" class="size-5" />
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
