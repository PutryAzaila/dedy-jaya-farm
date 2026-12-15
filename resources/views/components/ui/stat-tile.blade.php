{{--
    KPI / stat tile with optional animated count-up.

    @props
      label   string
      value   int|float|string|null  numeric values animate (motion-safe) via countUp
      format  number|rupiah|rupiahShort|kg (default number) – client format for animated values
      display string|null  server-formatted text shown before JS runs (defaults to number_format id-ID)
      icon    string|null
      tone    brand|accent|success|warn|danger|info (default brand)
      hint    string|null  small helper text under the value
      href    string|null  makes the tile a link
    Slot: optional extra content (e.g. mini list)
    Usage: <x-ui.stat-tile label="Sapi tersedia" :value="12" icon="cow" hint="3 sudah dipesan" />
--}}
@props([
    'label',
    'value' => null,
    'format' => 'number',
    'display' => null,
    'icon' => null,
    'tone' => 'brand',
    'hint' => null,
    'href' => null,
])

@php
    $iconTones = [
        'brand' => 'bg-brand-100 text-brand-800',
        'accent' => 'bg-accent-100 text-accent-800',
        'success' => 'bg-success-100 text-success-700',
        'warn' => 'bg-warn-100 text-warn-700',
        'danger' => 'bg-danger-100 text-danger-700',
        'info' => 'bg-info-100 text-info-700',
    ];
    $isNumeric = is_numeric($value);
    $fallback = $display ?? ($isNumeric
        ? match ($format) {
            'rupiah', 'rupiahShort' => 'Rp '.number_format((float) $value, 0, ',', '.'),
            'kg' => number_format((float) $value, 1, ',', '.').' kg',
            default => number_format((float) $value, 0, ',', '.'),
        }
        : ($value ?? '–'));
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['flex flex-col gap-3 rounded-card border border-brand-900/6 bg-white p-5 shadow-card', 'hover-lift focus-ring' => $href]) }}>
    <div class="flex items-center gap-3">
        @if ($icon)
            <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $iconTones[$tone] ?? $iconTones['brand'] }}">
                <x-ui.icon :name="$icon" class="size-6" />
            </span>
        @endif
        <span class="text-sm font-semibold text-ink-muted">{{ $label }}</span>
    </div>
    <div class="nums text-3xl font-extrabold tracking-tight text-brand-900"
        @if ($isNumeric) x-data="countUp({ to: {{ (float) $value }}, format: @js($format) })" x-intersect.once="start()" @endif>
        <span @if ($isNumeric) x-text="started || current ? text : @js($fallback)" @endif>{{ $fallback }}</span>
    </div>
    @if ($hint)
        <p class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    {{ $slot }}
</{{ $tag }}>
