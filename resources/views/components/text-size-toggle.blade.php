{{--
    A- / A+ text size control bound to Alpine.store('textSize') (persisted in localStorage "dj-text-size").

    @props
      compact  bool  icon-only buttons (still labelled for screen readers)
      light    bool  for dark backgrounds
    Usage: <x-text-size-toggle />
--}}
@props(['compact' => false, 'light' => false])

@php
    $buttonClass = $light
        ? 'text-white ring-white/30 hover:bg-white/10 disabled:opacity-40'
        : 'bg-white text-brand-800 ring-cream-300 hover:bg-brand-50 disabled:opacity-40';
@endphp

<div x-data {{ $attributes->class(['flex items-center gap-2']) }} role="group" aria-label="Ukuran tulisan">
    @unless ($compact)
        <span class="text-sm font-semibold {{ $light ? 'text-white/80' : 'text-ink-muted' }}">Ukuran tulisan</span>
    @endunless
    <button type="button" class="tap grid place-items-center rounded-xl px-2 font-bold ring-1 transition {{ $buttonClass }}"
        @click="$store.textSize.decrease()" :disabled="!$store.textSize.canDecrease">
        <span aria-hidden="true" class="text-sm">A−</span><span class="sr-only">Perkecil tulisan</span>
    </button>
    <button type="button" class="tap grid place-items-center rounded-xl px-2 text-lg font-bold ring-1 transition {{ $buttonClass }}"
        @click="$store.textSize.increase()" :disabled="!$store.textSize.canIncrease">
        <span aria-hidden="true">A+</span><span class="sr-only">Perbesar tulisan</span>
    </button>
</div>
