{{-- Animal header row of a list card. Expects an Alpine variable `animal` in scope. --}}
<a :href="animal.admin_url" class="group flex min-w-0 flex-1 items-center gap-3 rounded-xl focus-ring">
    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-cream-200 text-brand-700">
        <template x-if="animal.photo_url"><img :src="animal.photo_url" alt="" class="size-full object-cover" loading="lazy"></template>
        <template x-if="!animal.photo_url"><span class="contents"><x-ui.icon name="cow" class="size-7" x-show="animal.species.value !== 'goat'" /><x-ui.icon name="goat" class="size-7" x-show="animal.species.value === 'goat'" /></span></template>
    </span>
    <span class="flex min-w-0 flex-col">
        <span class="truncate text-lg font-bold text-brand-900 group-hover:underline" x-text="animal.display_name"></span>
        <span class="truncate text-sm text-ink-muted">
            <span x-text="animal.species.label"></span> · <span class="nums" x-text="animal.tag_number"></span><template x-if="animal.breed"><span> · <span x-text="animal.breed"></span></span></template>
        </span>
    </span>
</a>
