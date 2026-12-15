{{--
    WhatsApp link button (wa.me). Renders nothing when no number is available.

    @props
      number   string|null  any format (08…, +62…, 62…) — normalised to 62…
      message  string|null  pre-filled text
      label    string  (default 'Tanya via WhatsApp')
      floating bool    round floating action button (bottom-right, above safe area)
      size     sm|md|lg (button mode)
      block    bool
    Usage: <x-ui.whatsapp-button :number="$farm['whatsapp']" message="Halo, saya tertarik dengan Sapi Bima (SP-012)" />
--}}
@props(['number' => null, 'message' => null, 'label' => 'Tanya via WhatsApp', 'floating' => false, 'size' => 'md', 'block' => false])

@php
    $digits = preg_replace('/\D+/', '', (string) $number);
    if (str_starts_with($digits, '0')) {
        $digits = '62'.substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62'.$digits;
    }
    $url = $digits ? 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '') : null;
@endphp

@if ($url)
    @if ($floating)
        <a href="{{ $url }}" target="_blank" rel="noopener"
            {{ $attributes->class(['fixed right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-40 inline-flex min-h-14 items-center gap-2 rounded-full bg-whatsapp pr-5 pl-4 font-bold text-white shadow-lift transition hover:bg-whatsapp-dark motion-safe:hover:-translate-y-0.5 focus-ring']) }}
            data-print-hide>
            <x-ui.icon name="whatsapp" class="size-7" />
            <span>{{ $label }}</span>
        </a>
    @else
        <x-ui.button variant="whatsapp" icon="whatsapp" :href="$url" target="_blank" rel="noopener" :size="$size" :block="$block" {{ $attributes }}>{{ $label }}</x-ui.button>
    @endif
@endif
