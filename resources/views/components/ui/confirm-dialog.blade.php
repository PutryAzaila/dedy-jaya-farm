{{--
    Global confirmation dialog bound to Alpine.store('confirm'). Rendered once by every layout; never include it yourself.
    Use it for EVERY crucial action: logout, delete/hapus, archive, cancel booking, mark sold, sale correction,
    release/reassign QR, deactivate user, delete role/breed, restore, bulk actions, settings that affect printed QR.

    ── 1. Declarative: x-confirm (forms, links, buttons) ──────────────────────────────────────────────
      <form method="post" action="…" x-confirm="{ title: 'Keluar dari dasbor?', confirmText: 'Ya, keluar' }">…</form>
      <a href="…" x-confirm="{ title: 'Pulihkan ternak ini?' }">Pulihkan</a>
      <x-ui.button variant="danger" icon="trash" :confirm="['title' => 'Hapus foto ini?', 'tone' => 'danger']" @click="removePhoto(photo)">Hapus</x-ui.button>
      The original click/submit only continues after "Ya". Every @click handler on the element runs after confirming.
      With a reason, the element first receives a bubbling `confirmed` event { reason } and forms get a hidden
      input (name from reason.name, default "reason").

    ── 2. JavaScript: await the answer ─────────────────────────────────────────────────────────────────
      if (await Alpine.store('confirm').ask({ title, message, confirmText, tone: 'danger', details: [{ label, value }] })) { … }
      const reason = await Alpine.store('confirm').askReason({ title, reason: { label: 'Alasan', minLength: 5 } }); // null = Batal
      Template: @click="if (await $store.confirm.ask({ … })) remove()"

    ── 3. JavaScript: let the dialog run the request (spinner, errors stay inside the dialog) ────────────
      await Alpine.store('confirm').ask({ title: 'Hapus ras Limousin?', tone: 'danger', confirmText: 'Ya, hapus',
          action: () => api.delete(`breeds/${id}`) });       // resolves true only after the request succeeded

    Options: title (string, required) · message (what will happen) · confirmText (default "Ya, lanjutkan") ·
      cancelText (default "Batal") · tone 'danger'|'primary' · details [{label, value}] ·
      reason true|{label, placeholder, hint, required (default true), minLength, maxLength, name} ·
      action async (reason) => … (throwing keeps the dialog open and shows error.data.message / error.message).
    Keyboard: focus is trapped, Esc / Batal cancels, Ctrl+Enter in the reason field confirms. Works on top of an open modal.
--}}
<div x-data x-cloak>
    <template x-teleport="body">
        <div id="confirm-dialog" x-show="$store.confirm.open" class="fixed inset-0 z-[80] flex items-end justify-center sm:items-center sm:p-6"
            role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
            <div x-show="$store.confirm.open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-brand-950/60" @click="$store.confirm.cancel()" aria-hidden="true"></div>
            <div x-show="$store.confirm.open" x-trap.noscroll.inert="$store.confirm.open"
                @keydown.escape.prevent.stop="$store.confirm.cancel()"
                x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
                x-transition:enter-start="translate-y-full sm:translate-y-2 sm:scale-95 sm:opacity-0"
                x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
                x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0"
                class="relative flex max-h-[92dvh] w-full flex-col rounded-t-sheet bg-cream-50 shadow-sheet sm:max-w-md sm:rounded-sheet">
                <div class="scroll-area flex min-h-0 flex-1 flex-col gap-5 px-5 pt-6 pb-2 sm:px-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl"
                            :class="$store.confirm.tone === 'danger' ? 'bg-danger-100 text-danger-700' : 'bg-brand-100 text-brand-800'">
                            <x-ui.icon name="alert" class="size-6" x-show="$store.confirm.tone === 'danger'" />
                            <x-ui.icon name="info" class="size-6" x-show="$store.confirm.tone !== 'danger'" />
                        </span>
                        <div class="flex min-w-0 flex-col gap-1.5 pt-1">
                            <h2 id="confirm-title" class="text-xl font-bold text-brand-900" x-text="$store.confirm.title"></h2>
                            <p id="confirm-message" class="text-ink-muted" x-show="$store.confirm.message" x-text="$store.confirm.message"></p>
                        </div>
                    </div>

                    <template x-if="$store.confirm.details.length">
                        <dl class="divide-y divide-line rounded-2xl bg-white px-4 ring-1 ring-line">
                            <template x-for="detail in $store.confirm.details" :key="detail.label">
                                <div class="flex justify-between gap-4 py-3">
                                    <dt class="text-ink-muted" x-text="detail.label"></dt>
                                    <dd class="nums text-right font-semibold text-brand-900" x-text="detail.value"></dd>
                                </div>
                            </template>
                        </dl>
                    </template>

                    <div x-show="$store.confirm.reason.enabled" class="flex flex-col gap-1.5">
                        <label for="confirm-reason" class="font-semibold text-brand-900">
                            <span x-text="$store.confirm.reason.label"></span>
                            <span x-show="!$store.confirm.reason.required" class="font-normal text-ink-muted">(boleh kosong)</span>
                        </label>
                        <textarea id="confirm-reason" rows="3" x-model="$store.confirm.reasonValue"
                            :placeholder="$store.confirm.reason.placeholder" :maxlength="$store.confirm.reason.maxLength"
                            :aria-required="$store.confirm.reason.required ? 'true' : 'false'" :aria-invalid="$store.confirm.reasonError ? 'true' : 'false'"
                            aria-describedby="confirm-reason-hint confirm-reason-error"
                            @input="$store.confirm.reasonError = null"
                            @keydown.ctrl.enter.prevent="$store.confirm.confirm()" @keydown.meta.enter.prevent="$store.confirm.confirm()"
                            class="w-full rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600"></textarea>
                        <p id="confirm-reason-hint" class="text-sm text-ink-muted" x-show="$store.confirm.reason.hint" x-text="$store.confirm.reason.hint"></p>
                        <p id="confirm-reason-error" class="text-sm font-semibold text-danger-700" role="alert" x-show="$store.confirm.reasonError" x-text="$store.confirm.reasonError"></p>
                    </div>

                    <p x-show="$store.confirm.error" class="rounded-xl bg-danger-50 p-3 font-semibold text-danger-700" role="alert" x-text="$store.confirm.error"></p>
                </div>

                <div class="flex shrink-0 flex-col-reverse gap-3 border-t border-line px-5 pt-4 safe-pb-5 sm:flex-row sm:justify-end sm:px-6 sm:safe-pb-6">
                    <x-ui.button variant="secondary" class="w-full sm:w-auto" @click="$store.confirm.cancel()" ::disabled="$store.confirm.busy">
                        <span x-text="$store.confirm.cancelText">Batal</span>
                    </x-ui.button>
                    <button type="button" @click="$store.confirm.confirm()" :disabled="$store.confirm.busy" :aria-busy="$store.confirm.busy ? 'true' : 'false'"
                        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-control px-5 font-semibold text-white shadow-sm transition disabled:opacity-70 sm:w-auto motion-safe:active:scale-[0.98]"
                        :class="$store.confirm.tone === 'danger' ? 'bg-danger-600 hover:bg-danger-700' : 'bg-brand-800 hover:bg-brand-700'">
                        <span x-show="$store.confirm.busy" class="size-5 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                        <span x-text="$store.confirm.confirmText"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
