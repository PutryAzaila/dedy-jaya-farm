{{--
    Reason chips + free text, bound to salesActions.form.reason.
    @var string $reasons  Alpine expression with the list of suggested reasons
    @var string $label
--}}
<x-form.field :label="$label" for="sales-reason" required alpine-error="errors.reason">
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap gap-2">
            <template x-for="reason in {{ $reasons }}" :key="reason">
                <button type="button" class="tap rounded-full px-4 text-sm font-semibold ring-1 transition"
                    :class="form.reason === reason ? 'bg-brand-800 text-white ring-brand-800' : 'bg-white text-brand-800 ring-cream-300 hover:bg-brand-50'"
                    @click="pickReason(reason)" x-text="reason"></button>
            </template>
        </div>
        <textarea id="sales-reason" rows="2" x-model="form.reason" placeholder="Atau tulis alasan sendiri"
            class="min-h-12 w-full rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none"></textarea>
    </div>
</x-form.field>
