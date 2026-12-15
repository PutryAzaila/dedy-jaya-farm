{{--
    Horizontal chip / tab row: no visible scrollbar, snap, momentum, and edge fades that appear only where more items are hidden.
    Bleeds to the screen edge on phones so the first chip lines up with the page padding.

    @props
      label  string|null  aria-label for the group (role="group" when given)
      bleed  bool  extend to the screen edges below sm (default true)
      as     string  wrapper tag (default div; use nav for navigation rows)
    Usage: <x-ui.scroll-row label="Jenis ternak" class="gap-2"> <a …>Semua</a> <a …>Sapi</a> </x-ui.scroll-row>
--}}
@props(['label' => null, 'bleed' => true, 'as' => 'div'])

<{{ $as }} x-data x-scroll-row @if ($label) @if ($as !== 'nav') role="group" @endif aria-label="{{ $label }}" @endif
    {{ $attributes->class(['scroll-row min-w-0 gap-2 py-1', '-mx-4 px-4 sm:mx-0 sm:px-0' => $bleed]) }}>
    {{ $slot }}
</{{ $as }}>
