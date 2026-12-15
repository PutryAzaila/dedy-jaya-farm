{{--
    Reason chips + free text, bound to salesActions.form.reason.
    @var string $reasons  Alpine expression with the list of suggested reasons
    @var string $label
--}}
<div class="flex flex-col gap-3">
    <p class="font-semibold text-brand-900" id="sales-reason-label">{{ $label }}</p>
    <div class="flex flex-wrap gap-2" role="group" aria-labelledby="sales-reason-label">
        <template x-for="reason in {{ $reasons }}" :key="reason">
            <button type="button" class="tap focus-ring rounded-full px-4 text-sm font-semibold ring-1 transition"
                :class="form.reason === reason ? 'bg-brand-800 text-white ring-brand-800' : 'bg-white text-brand-800 ring-cream-300 hover:bg-brand-50'"
                :aria-pressed="form.reason === reason" @click="pickReason(reason)" x-text="reason"></button>
        </template>
    </div>
    <x-form.textarea name="reason" label="Atau tulis alasan sendiri" rows="2" x-model="form.reason" alpine-error="errors.reason" />
</div>
