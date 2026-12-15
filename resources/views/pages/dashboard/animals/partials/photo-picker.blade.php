{{--
    Photo picker for the new-animal stepper (Alpine "photoPicker" from dashboard-components.js):
    preview, client-side downscale, reorder (▲/▼ or drag), choose cover (★), remove.
    The form module reads the picked files via Alpine.$data(#animal-photo-picker).
--}}
<div id="animal-photo-picker" x-data="photoPicker({ max: 12, maxSize: 1920 })" class="flex flex-col gap-4">
    <label class="focus-within:shadow-[var(--shadow-focus)] flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 rounded-card border-2 border-dashed border-brand-300 bg-brand-50/50 px-4 py-6 text-center transition hover:bg-brand-50"
        x-show="canAdd">
        <x-ui.icon name="camera" class="size-9 text-brand-700" />
        <span class="text-lg font-bold text-brand-900">Ambil atau pilih foto</span>
        <span class="text-sm text-ink-muted">Bisa pilih beberapa sekaligus · sisa <span class="nums" x-text="remaining"></span> foto</span>
        <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="pick($event)">
    </label>

    <p x-show="processing > 0" x-cloak class="flex items-center gap-2 text-sm font-semibold text-brand-700" aria-live="polite">
        <x-ui.icon name="refresh" class="size-4 motion-safe:animate-spin" /> Menyiapkan foto…
    </p>

    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3" x-show="items.length" x-cloak>
        <template x-for="(item, index) in items" :key="item.key">
            <li class="group relative overflow-hidden rounded-xl bg-cream-200 ring-1 ring-cream-300 motion-safe:animate-pop"
                draggable="true" @dragstart="dragStart(item.key)" @dragover.prevent="dragOver(item.key)" @dragend="dragEnd()"
                :class="item.isCover && 'ring-4 ring-accent-400'">
                <img :src="item.url" alt="" class="aspect-square w-full object-cover" :class="item.processing && 'opacity-60'">
                <span x-show="item.isCover" class="absolute top-2 left-2 rounded-full bg-accent-400 px-2 py-0.5 text-xs font-bold text-brand-950">★ Sampul</span>
                <div class="flex items-center justify-between gap-1 bg-white/95 p-1">
                    <button type="button" class="tap grid place-items-center rounded-lg text-ink-muted hover:bg-cream-200 disabled:opacity-30" @click="move(item.key, -1)" :disabled="index === 0">
                        <x-ui.icon name="chevron-left" class="size-5" /><span class="sr-only">Geser ke kiri</span>
                    </button>
                    <button type="button" class="tap grid place-items-center rounded-lg hover:bg-accent-50" :class="item.isCover ? 'text-accent-600' : 'text-ink-soft'" @click="setCover(item.key)">
                        <x-ui.icon name="star" class="size-5" /><span class="sr-only">Jadikan foto sampul</span>
                    </button>
                    <button type="button" class="tap grid place-items-center rounded-lg text-ink-muted hover:bg-cream-200 disabled:opacity-30" @click="move(item.key, 1)" :disabled="index === items.length - 1">
                        <x-ui.icon name="chevron-right" class="size-5" /><span class="sr-only">Geser ke kanan</span>
                    </button>
                    <button type="button" class="tap grid place-items-center rounded-lg text-danger-700 hover:bg-danger-50" @click="remove(item.key)">
                        <x-ui.icon name="trash" class="size-5" /><span class="sr-only">Buang foto ini</span>
                    </button>
                </div>
            </li>
        </template>
    </ul>
</div>
