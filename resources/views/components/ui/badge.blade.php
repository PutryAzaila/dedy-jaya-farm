{{--
    Small pill label.

    @props
      tone  neutral|brand|accent|success|warn|warning|danger|info|solid  (default neutral)
      size  sm|md|lg (default md)
      icon  string|null  <x-ui.icon> name
      dot   bool        coloured dot before the label
    Usage: <x-ui.badge tone="accent" icon="star">Siap qurban</x-ui.badge>
--}}
@props(['tone' => 'neutral', 'size' => 'md', 'icon' => null, 'dot' => false])

@php
    $tones = [
        'neutral' => 'bg-cream-200 text-ink-muted ring-cream-300',
        'brand' => 'bg-brand-50 text-brand-800 ring-brand-200',
        'accent' => 'bg-accent-50 text-accent-800 ring-accent-200',
        'success' => 'bg-success-50 text-success-700 ring-success-100',
        'warn' => 'bg-warn-50 text-warn-700 ring-warn-100',
        'danger' => 'bg-danger-50 text-danger-700 ring-danger-100',
        'info' => 'bg-info-50 text-info-700 ring-info-100',
        'solid' => 'bg-brand-800 text-white ring-brand-800',
    ];
    $dots = [
        'neutral' => 'bg-ink-soft', 'brand' => 'bg-brand-600', 'accent' => 'bg-accent-500', 'success' => 'bg-success-600',
        'warn' => 'bg-warn-600', 'danger' => 'bg-danger-600', 'info' => 'bg-info-600', 'solid' => 'bg-accent-300',
    ];
    $tone = $tone === 'warning' ? 'warn' : $tone;
    $sizes = [
        'sm' => 'gap-1 px-2 py-0.5 text-xs',
        'md' => 'gap-1.5 px-2.5 py-1 text-sm',
        'lg' => 'gap-2 px-3.5 py-1.5 text-base',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center rounded-full font-semibold whitespace-nowrap ring-1 ring-inset',
    $tones[$tone] ?? $tones['neutral'],
    $sizes[$size] ?? $sizes['md'],
]) }}>
    @if ($dot)
        <span class="size-2 rounded-full {{ $dots[$tone] ?? $dots['neutral'] }}" aria-hidden="true"></span>
    @endif
    @if ($icon)
        <x-ui.icon :name="$icon" class="{{ $size === 'lg' ? 'size-5' : 'size-4' }}" />
    @endif
    {{ $slot }}
</span>
