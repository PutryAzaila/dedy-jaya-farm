{{--
    Inline callout / notice.

    @props
      tone   info|success|warn|danger|brand (default info)
      title  string|null
      icon   string|null (defaults per tone)
    Slots: default (text), `actions`
    Usage: <x-ui.alert tone="warn" title="Perhatian">QR yang sudah dicetak akan ikut berubah.</x-ui.alert>
--}}
@props(['tone' => 'info', 'title' => null, 'icon' => null])

@php
    $tone = $tone === 'warning' ? 'warn' : $tone;
    $tones = [
        'info' => ['bg-info-50 ring-info-100 text-info-700', 'info'],
        'success' => ['bg-success-50 ring-success-100 text-success-700', 'check-circle'],
        'warn' => ['bg-warn-50 ring-warn-100 text-warn-700', 'alert'],
        'danger' => ['bg-danger-50 ring-danger-100 text-danger-700', 'alert'],
        'brand' => ['bg-brand-50 ring-brand-100 text-brand-800', 'leaf'],
    ];
    [$classes, $defaultIcon] = $tones[$tone] ?? $tones['info'];
@endphp

<div {{ $attributes->class(['flex gap-3 rounded-2xl p-4 ring-1 ring-inset', $classes]) }} role="{{ in_array($tone, ['danger', 'warn']) ? 'alert' : 'note' }}">
    <x-ui.icon :name="$icon ?? $defaultIcon" class="mt-0.5 size-6" />
    <div class="flex flex-1 flex-col gap-1">
        @if ($title)
            <p class="font-bold">{{ $title }}</p>
        @endif
        <div class="text-ink">{{ $slot }}</div>
        @isset($actions)
            <div class="mt-2 flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
