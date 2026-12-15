{{--
    "⋯" overflow menu for list cards (secondary / risky actions kept away from the main button).
    Items: <button type="button" role="menuitem" class="tap flex w-full items-center gap-2 rounded-lg px-3 text-left font-semibold hover:bg-cream-100" @click="open = false; …">Label</button>
    Usage: <x-sales.card-menu label="Pilihan lain"> … </x-sales.card-menu>
--}}
@props(['label' => 'Pilihan lain'])

<div x-data="{ open: false }" class="relative" @keydown.escape.stop="open = false" @click.outside="open = false">
    <button type="button" class="tap focus-ring grid place-items-center rounded-control bg-white px-3 text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50"
        aria-haspopup="menu" :aria-expanded="open" @click="open = !open">
        <x-ui.icon name="more" class="size-5" /><span class="sr-only">{{ $label }}</span>
    </button>
    <div x-show="open" x-cloak role="menu" x-transition.opacity.duration.120ms
        class="absolute right-0 bottom-full z-20 mb-2 flex w-max min-w-52 max-w-[calc(100vw-2rem)] flex-col rounded-control bg-white p-1 shadow-lift ring-1 ring-cream-300">
        {{ $slot }}
    </div>
</div>
