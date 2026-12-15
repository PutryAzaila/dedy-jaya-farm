{{--
    Button / link button.

    @props
      variant     primary|secondary|accent|ghost|danger|whatsapp|outline  (default primary)
      size        sm (44px) | md (48px) | lg (56px)                       (default md)
      href        string|null  renders <a> when set
      type        button|submit|reset (default button; ignored for links)
      icon        string|null  <x-ui.icon> name shown before the label
      iconRight   string|null  icon after the label
      loading     bool         server-side loading state (disabled + spinner)
      loadingWhen string|null  Alpine expression; shows spinner & disables while truthy, e.g. loading-when="saving"
      block       bool         full width
      confirm     string|array|null  ask first via the global confirm dialog (x-confirm): title string or
                                     ['title' => …, 'message' => …, 'confirmText' => …, 'tone' => 'danger', 'reason' => true]
    Labels wrap (centered) instead of overflowing narrow screens or the A+ text size.
    Slots: default (label), `leading` (custom left content)
    Usage: <x-ui.button variant="whatsapp" icon="whatsapp" href="https://wa.me/…" target="_blank">Tanya via WhatsApp</x-ui.button>
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconRight' => null,
    'loading' => false,
    'loadingWhen' => null,
    'block' => false,
    'confirm' => null,
])

@php
    $variants = [
        'primary' => 'bg-brand-800 text-white shadow-sm hover:bg-brand-700 active:bg-brand-900',
        'secondary' => 'bg-white text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 hover:ring-brand-300',
        'accent' => 'bg-accent-400 text-brand-950 shadow-sm hover:bg-accent-300 active:bg-accent-500',
        'ghost' => 'bg-transparent text-brand-800 hover:bg-brand-50',
        'outline' => 'bg-transparent text-brand-800 ring-2 ring-inset ring-brand-800 hover:bg-brand-800 hover:text-white',
        'danger' => 'bg-danger-600 text-white shadow-sm hover:bg-danger-700',
        'whatsapp' => 'bg-whatsapp text-white shadow-sm hover:bg-whatsapp-dark',
    ];
    $sizes = [
        'sm' => 'min-h-11 gap-1.5 rounded-xl px-3.5 py-2 text-sm',
        'md' => 'min-h-12 gap-2 rounded-control px-5 py-2.5 text-base',
        'lg' => 'min-h-14 gap-2.5 rounded-control px-6 py-3 text-lg',
    ];
    $iconSize = ['sm' => 'size-4', 'md' => 'size-5', 'lg' => 'size-6'][$size] ?? 'size-5';
    $classes = implode(' ', [
        'relative inline-flex max-w-full select-none items-center justify-center text-center leading-tight font-semibold transition',
        'motion-safe:active:scale-[0.98] disabled:pointer-events-none disabled:opacity-55 aria-disabled:pointer-events-none aria-disabled:opacity-55',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $block ? 'w-full' : '',
    ]);
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    @if ($loading) @if ($href) aria-disabled="true" @else disabled @endif aria-busy="true" @endif
    @if ($confirm) x-confirm="{{ \Illuminate\Support\Js::from($confirm) }}" @endif
    @if ($loadingWhen) x-bind:disabled="{{ $loadingWhen }}" x-bind:aria-busy="({{ $loadingWhen }}) ? 'true' : 'false'" @endif
    {{ $attributes->class($classes) }}>
    @if ($loading || $loadingWhen)
        <span class="absolute inset-0 grid place-items-center" @if ($loadingWhen) x-show="{{ $loadingWhen }}" x-cloak @endif>
            <svg class="{{ $iconSize }} motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
            </svg>
            <span class="sr-only">Memproses…</span>
        </span>
    @endif
    <span class="inline-flex items-center justify-center gap-[inherit] {{ $loading ? 'invisible' : '' }}"
        @if ($loadingWhen) x-bind:class="({{ $loadingWhen }}) && 'invisible'" @endif>
        {{ $leading ?? '' }}
        @if ($icon)
            <x-ui.icon :name="$icon" :class="$iconSize.' shrink-0'" />
        @endif
        {{ $slot }}
        @if ($iconRight)
            <x-ui.icon :name="$iconRight" :class="$iconSize.' shrink-0'" />
        @endif
    </span>
</{{ $tag }}>
