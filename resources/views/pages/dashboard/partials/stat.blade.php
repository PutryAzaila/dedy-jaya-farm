{{--
    Alpine-driven stat tile (value from the API, animated with countUp). Single root element.

    @param label     static label (or null when labelExpr is used)
    @param labelExpr Alpine expression for the label
    @param icon      x-icon name (static); iconExpr=true renders a cow/goat icon from `row.species.value`
    @param tone      icon tone classes
    @param value     Alpine expression → number
    @param format    number|rupiah|rupiahShort|kg (default number)
    @param hint      Alpine expression → hint text (optional)
    @param href      static link (optional) / hrefExpr Alpine expression
--}}
@php
    $format ??= 'number';
    $tag = isset($href) || isset($hrefExpr) ? 'a' : 'div';
@endphp
<{{ $tag }} @isset($href) href="{{ $href }}" @endisset @isset($hrefExpr) x-bind:href="{{ $hrefExpr }}" @endisset
    @class(['flex flex-col gap-3 rounded-card border border-brand-900/6 bg-white p-4 shadow-card sm:p-5', 'hover-lift focus-ring' => $tag === 'a'])>
    <div class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}">
            @if (! empty($iconExpr))
                <template x-if="row.species.value === 'goat'"><x-ui.icon name="goat" class="size-6" /></template>
                <template x-if="row.species.value !== 'goat'"><x-ui.icon name="cow" class="size-6" /></template>
            @else
                <x-ui.icon :name="$icon" class="size-6" />
            @endif
        </span>
        <span class="text-sm font-semibold leading-tight text-ink-muted" @isset($labelExpr) x-text="{{ $labelExpr }}" @endisset>{{ $label ?? '' }}</span>
    </div>
    <span class="nums text-2xl font-extrabold tracking-tight text-brand-900 sm:text-3xl"
        x-data="countUp({ to: 0, format: @js($format) })" x-effect="update({{ $value }})" x-text="text"></span>
    @isset($hint)
        <span class="text-sm text-ink-muted" x-text="{{ $hint }}"></span>
    @endisset
</{{ $tag }}>
