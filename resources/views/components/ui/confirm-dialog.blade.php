{{--
    Global confirmation dialog bound to Alpine.store('confirm'). Rendered once by the layouts.

    JS usage:
      if (await Alpine.store('confirm').ask({
          title: 'Jual Sapi Bima?', message: 'Status berubah menjadi Terjual.', confirmText: 'Ya, catat penjualan',
          tone: 'danger', details: [{ label: 'Pembeli', value: 'Pak Budi' }, { label: 'Harga', value: 'Rp 25.000.000' }],
      })) { … }
    Template usage: @click="if (await $store.confirm.ask({...})) remove()"
--}}
<div x-data x-cloak>
    <template x-teleport="body">
        <div x-show="$store.confirm.open" class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6"
            role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
            <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-brand-950/55" @click="$store.confirm.answer(false)" aria-hidden="true"></div>
            <div x-show="$store.confirm.open" x-trap.noscroll.inert="$store.confirm.open"
                @keydown.escape.prevent.stop="$store.confirm.answer(false)"
                x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
                x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
                x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0"
                class="safe-bottom relative w-full rounded-t-sheet bg-cream-50 p-6 shadow-sheet sm:max-w-md sm:rounded-sheet">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl"
                        :class="$store.confirm.tone === 'danger' ? 'bg-danger-100 text-danger-700' : 'bg-brand-100 text-brand-800'">
                        <x-ui.icon name="alert" class="size-6" x-show="$store.confirm.tone === 'danger'" />
                        <x-ui.icon name="info" class="size-6" x-show="$store.confirm.tone !== 'danger'" />
                    </span>
                    <div class="flex flex-col gap-1.5">
                        <h2 id="confirm-title" class="text-xl font-bold text-brand-900" x-text="$store.confirm.title"></h2>
                        <p id="confirm-message" class="text-ink-muted" x-show="$store.confirm.message" x-text="$store.confirm.message"></p>
                    </div>
                </div>
                <template x-if="$store.confirm.details.length">
                    <dl class="mt-4 divide-y divide-line rounded-2xl bg-white px-4 ring-1 ring-line">
                        <template x-for="detail in $store.confirm.details" :key="detail.label">
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-ink-muted" x-text="detail.label"></dt>
                                <dd class="nums text-right font-semibold text-brand-900" x-text="detail.value"></dd>
                            </div>
                        </template>
                    </dl>
                </template>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button variant="secondary" @click="$store.confirm.answer(false)"><span x-text="$store.confirm.cancelText">Batal</span></x-ui.button>
                    <button type="button" @click="$store.confirm.answer(true)"
                        class="inline-flex min-h-12 items-center justify-center rounded-control px-5 font-semibold text-white shadow-sm transition motion-safe:active:scale-[0.98]"
                        :class="$store.confirm.tone === 'danger' ? 'bg-danger-600 hover:bg-danger-700' : 'bg-brand-800 hover:bg-brand-700'"
                        x-text="$store.confirm.confirmText"></button>
                </div>
            </div>
        </div>
    </template>
</div>
