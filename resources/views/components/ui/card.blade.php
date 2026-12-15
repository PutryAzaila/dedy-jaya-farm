{{--
    Card surface.

    @props
      padding  none|sm|md|lg (default md)
      href     string|null  whole card is a link (adds hover lift + focus ring)
      hover    bool  hover lift without link
      tone     white|cream|brand|accent (default white)
    Slots: default, `header` (optional title row), `footer`
    Usage: <x-ui.card><x-slot:header>Jadwal hari ini</x-slot:header> … </x-ui.card>
--}}
@props(['padding' => 'md', 'href' => null, 'hover' => false, 'tone' => 'white'])

@php
    $paddings = ['none' => '', 'sm' => 'p-4', 'md' => 'p-5 sm:p-6', 'lg' => 'p-6 sm:p-8'];
    $tones = [
        'white' => 'bg-white',
        'cream' => 'bg-cream-50',
        'brand' => 'bg-brand-800 text-white [&_h2]:text-white [&_h3]:text-white',
        'accent' => 'bg-accent-100',
    ];
    $classes = [
        'block rounded-card border border-brand-900/6 shadow-card',
        $tones[$tone] ?? $tones['white'],
        'hover-lift focus-ring' => $href || $hover,
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class($classes) }}>
    @isset($header)
        <div {{ $header->attributes->class(['flex items-center justify-between gap-3 border-b border-line px-5 py-4 font-bold text-brand-900 sm:px-6']) }}>
            {{ $header }}
        </div>
    @endisset
    <div class="{{ $paddings[$padding] ?? $paddings['md'] }}">
        {{ $slot }}
    </div>
    @isset($footer)
        <div {{ $footer->attributes->class(['border-t border-line px-5 py-4 sm:px-6']) }}>
            {{ $footer }}
        </div>
    @endisset
</{{ $tag }}>
