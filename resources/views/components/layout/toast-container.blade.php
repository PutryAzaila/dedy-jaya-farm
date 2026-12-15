{{--
    Toast stack bound to Alpine.store('toast'). Rendered once per layout.
    Flash messages: pass session('status') / session('error') via `flash` and they appear on load.

    @props
      offset  bool  lift above the mobile bottom tab bar (dashboard)
      flash   array|null  ['message' => .., 'tone' => 'success'|'error'|'warn'|'info']
    JS: Alpine.store('toast').success('Bobot tersimpan') ; notify.success(…) from lib/notify ;
        undo: $store.toast.push({ message: 'Catatan dihapus', tone: 'info', action: { label: 'Urungkan', handler: () => restore() } })
        details: $store.toast.push({ title: '5 berhasil, 2 dilewati', message: '…', tone: 'warn', details: ['Bima (DJF-1): alasan'] }) — expandable list
--}}
@props(['offset' => false, 'flash' => null])

<div x-data @if ($flash && ($flash['message'] ?? null)) x-init="$store.toast.push(@js(['message' => $flash['message'], 'tone' => $flash['tone'] ?? 'success']))" @endif
    class="pointer-events-none fixed inset-x-0 z-[80] flex flex-col items-center gap-2 px-4 {{ $offset ? 'bottom-[calc(5.75rem+env(safe-area-inset-bottom))] lg:bottom-6' : 'bottom-[calc(1.5rem+env(safe-area-inset-bottom))]' }} sm:items-end sm:px-6"
    aria-live="polite" aria-atomic="false" data-print-hide>
    <template x-for="toast in $store.toast.items" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl bg-brand-950 px-4 py-3.5 text-white shadow-lift motion-safe:animate-toast-in"
            :role="toast.tone === 'error' ? 'alert' : 'status'">
            <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full"
                :class="{ 'bg-success-600': toast.tone === 'success', 'bg-danger-600': toast.tone === 'error', 'bg-accent-500 text-brand-950': toast.tone === 'warn', 'bg-info-600': toast.tone === 'info' }">
                <x-ui.icon name="check" class="size-4" x-show="toast.tone === 'success'" />
                <x-ui.icon name="x" class="size-4" x-show="toast.tone === 'error'" />
                <x-ui.icon name="alert" class="size-4" x-show="toast.tone === 'warn'" />
                <x-ui.icon name="info" class="size-4" x-show="toast.tone === 'info'" />
            </span>
            <div class="flex min-w-0 flex-1 flex-col">
                <p class="font-semibold" x-show="toast.title" x-text="toast.title"></p>
                <p class="text-[0.95rem] leading-snug text-white/90" x-text="toast.message"></p>
                <template x-if="toast.details.length">
                    <details class="group/details mt-1.5" @toggle="$store.toast.pin(toast.id)">
                        <summary class="focus-ring -mx-1 inline-flex min-h-11 cursor-pointer list-none items-center gap-1 rounded-lg px-1 text-sm font-bold text-accent-300 hover:text-accent-200">
                            <span x-text="`Lihat alasan (${toast.details.length})`"></span>
                            <x-ui.icon name="chevron-down" class="size-4 transition group-open/details:rotate-180" />
                        </summary>
                        <ul class="scroll-area mt-1 flex max-h-48 list-disc flex-col gap-1 overflow-y-auto pr-1 pl-5 text-sm leading-snug text-white/85">
                            <template x-for="(line, index) in toast.details" :key="index"><li x-text="line"></li></template>
                        </ul>
                    </details>
                </template>
            </div>
            <template x-if="toast.action">
                <button type="button" class="-my-1 min-h-11 shrink-0 rounded-xl px-3 font-bold text-accent-300 hover:bg-white/10"
                    @click="$store.toast.runAction(toast)" x-text="toast.action.label"></button>
            </template>
            <button type="button" class="-my-1 -mr-2 grid size-11 shrink-0 place-items-center rounded-xl text-white/70 hover:bg-white/10 hover:text-white"
                @click="$store.toast.dismiss(toast.id)">
                <x-ui.icon name="x" class="size-5" /><span class="sr-only">Tutup pesan</span>
            </button>
        </div>
    </template>
</div>
