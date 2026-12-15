{{--
    Compact animal row inside the action sheets (Alpine: reads `animal` from salesActions).
--}}
<div class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-cream-300" x-show="animal">
    <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
        <template x-if="animal?.photo_url"><img :src="animal.photo_url" alt="" class="size-full object-cover" loading="lazy"></template>
        <template x-if="!animal?.photo_url"><span class="contents"><x-ui.icon name="cow" class="size-7" x-show="animal?.species?.value !== 'goat'" /><x-ui.icon name="goat" class="size-7" x-show="animal?.species?.value === 'goat'" /></span></template>
    </div>
    <div class="flex min-w-0 flex-1 flex-col">
        <p class="truncate text-lg font-bold text-brand-900" x-text="animal?.display_name"></p>
        <p class="text-sm text-ink-muted">
            <span x-text="animal?.species?.label"></span> · <span class="nums" x-text="animal?.tag_number"></span>
            <template x-if="animal?.breed"><span> · <span x-text="animal.breed"></span></span></template>
        </p>
    </div>
    <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
        :class="toneClass(animal?.status?.tone)" x-text="animal?.status?.label"></span>
</div>
