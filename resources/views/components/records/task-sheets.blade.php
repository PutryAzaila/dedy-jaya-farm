{{--
    Shared bottom sheets "Sudah dikerjakan" + "Lewati jadwal" (records module).
    Driven by window events from shared/task-actions.js; include once per page.
--}}
<div x-data="healthTaskSheets">
    <x-bottom-sheet name="selesaikan-jadwal" title="Tandai sudah dikerjakan">
        <template x-if="task">
            <form id="form-selesaikan-jadwal" class="flex flex-col gap-5 pb-2" @submit.prevent="submitComplete()">
                <div class="rounded-2xl bg-white p-4 ring-1 ring-line">
                    <p class="text-lg font-bold text-brand-900" x-text="task.title"></p>
                    <p class="text-ink-muted"><span x-text="animalName"></span> · jadwal <span x-text="dueText"></span></p>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="selesai-tanggal" class="font-semibold text-brand-900">Kapan dikerjakan?</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input id="selesai-tanggal" type="date" x-model="done.performed_at" :max="$fmt.todayIso()"
                            class="nums min-h-12 flex-1 rounded-control border-0 bg-white px-4 shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                        <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300" :class="done.performed_at === $fmt.todayIso() && 'bg-brand-50 ring-brand-400'" @click="done.performed_at = $fmt.todayIso()">Hari ini</button>
                        <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300" :class="done.performed_at === $fmt.todayIso(-1) && 'bg-brand-50 ring-brand-400'" @click="done.performed_at = $fmt.todayIso(-1)">Kemarin</button>
                    </div>
                    <p x-show="errors.performed_at" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="errors.performed_at"></p>
                </div>

                <div class="flex flex-col gap-2 rounded-2xl bg-info-50 p-4 ring-1 ring-info-100">
                    <p class="font-semibold text-brand-900">Perlu diulang nanti?</p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="preset in presets.slice(2)" :key="preset.days">
                            <button type="button" @click="nextIn(preset.days)" :aria-pressed="isNext(preset.days).toString()"
                                class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800"
                                x-text="preset.label"></button>
                        </template>
                    </div>
                    <p class="text-sm text-ink-muted" x-show="done.next_scheduled_for">Jadwal baru: <strong x-text="$fmt.formatDateLong(done.next_scheduled_for)"></strong></p>
                    <p x-show="errors.next_scheduled_for" x-cloak class="text-sm font-semibold text-danger-700" role="alert" x-text="errors.next_scheduled_for"></p>
                </div>

                <div class="rounded-2xl bg-white ring-1 ring-line">
                    <button type="button" @click="showDetails = !showDetails" :aria-expanded="showDetails.toString()"
                        class="focus-ring flex min-h-14 w-full items-center justify-between rounded-2xl px-4 font-semibold text-brand-900">
                        <span>Obat, petugas, biaya <span class="font-normal text-ink-soft">(boleh kosong)</span></span>
                        <x-icon name="chevron-down" class="size-5 transition" ::class="showDetails && 'rotate-180'" />
                    </button>
                    <div x-show="showDetails" x-collapse x-cloak>
                        <div class="flex flex-col gap-4 border-t border-line p-4">
                            <x-form.input name="product_or_dose" id="selesai-obat" label="Obat / dosis" optional x-model="done.product_or_dose" maxlength="150" alpine-error="errors.product_or_dose" />
                            <x-form.input name="vet_name" id="selesai-petugas" label="Petugas / dokter hewan" optional x-model="done.vet_name" maxlength="100" alpine-error="errors.vet_name" />
                            <div x-data="rupiahInput({ value: done.cost })" x-effect="if (done.cost === null && raw !== null) raw = null" @rupiah-change="done.cost = $event.detail.value">
                                <x-form.field label="Biaya" for="selesai-biaya" optional hint="Hanya terlihat oleh pengelola." alpine-error="errors.cost">
                                    <div class="relative flex items-center">
                                        <span class="pointer-events-none absolute left-4 font-semibold text-ink-muted">Rp</span>
                                        <input id="selesai-biaya" x-bind="field" placeholder="0"
                                            class="nums min-h-12 w-full rounded-control border-0 bg-white py-3 pr-4 pl-11 shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                                    </div>
                                </x-form.field>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </template>
        <x-slot:footer>
            <x-button variant="secondary" @click="$dispatch('close-modal', 'selesaikan-jadwal')">Batal</x-button>
            <x-button type="submit" form="form-selesaikan-jadwal" icon="check" loading-when="busy">Ya, sudah dikerjakan</x-button>
        </x-slot:footer>
    </x-bottom-sheet>

    <x-bottom-sheet name="lewati-jadwal" title="Lewati jadwal ini?" description="Jadwal tidak dihapus, hanya ditandai dilewati beserta alasannya.">
        <template x-if="task">
            <form id="form-lewati-jadwal" class="flex flex-col gap-4 pb-2" @submit.prevent="submitSkip()">
                <div class="rounded-2xl bg-white p-4 ring-1 ring-line">
                    <p class="text-lg font-bold text-brand-900" x-text="task.title"></p>
                    <p class="text-ink-muted"><span x-text="animalName"></span> · jadwal <span x-text="dueText"></span></p>
                </div>
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 font-semibold text-brand-900">Kenapa dilewati?</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="reason in skipReasons" :key="reason">
                            <button type="button" @click="skipReason = reason; errors.skip_reason = null" :aria-pressed="(skipReason === reason).toString()"
                                class="focus-ring min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800"
                                x-text="reason"></button>
                        </template>
                    </div>
                </fieldset>
                <x-form.textarea name="skip_reason" id="lewati-alasan" label="Alasan" rows="2" maxlength="255" x-model="skipReason"
                    placeholder="Tulis alasan singkat" alpine-error="errors.skip_reason" />
            </form>
        </template>
        <x-slot:footer>
            <x-button variant="secondary" @click="$dispatch('close-modal', 'lewati-jadwal')">Batal</x-button>
            <x-button type="submit" form="form-lewati-jadwal" variant="danger" loading-when="busy">Ya, lewati jadwal</x-button>
        </x-slot:footer>
    </x-bottom-sheet>
</div>
