{{--
    Print layout (A4). On screen: a toolbar (Cetak / Kembali) above a white A4 sheet preview; on paper: only the sheet.

    Usage:
      @extends('layouts.print', ['title' => 'Cetak label QR', 'page' => 'dashboard/qr/print', 'back' => url('/dashboard/qr')])
      @section('toolbar') …extra controls (layout picker)… @endsection   (optional)
      @section('content') …A4 content… @endsection

    Variables: $title, $page, $back (URL for "Kembali"), $orientation ('portrait'|'landscape', default portrait),
               $margin (CSS length for @page margin, default 10mm)
    Sections: content, toolbar. Stacks: head, scripts.
--}}
@php
    $orientation = $orientation ?? 'portrait';
    $margin = $margin ?? '10mm';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['entry' => 'app', 'pwa' => false, 'noindex' => true, 'seo' => null])
    <style>
        @page { size: A4 {{ $orientation }}; margin: {{ $margin }}; }
        @media print { .print-sheet { zoom: 1 !important; box-shadow: none !important; margin: 0 !important; width: auto !important; min-height: 0 !important; padding: 0 !important; } }
    </style>
</head>
<body x-data data-page="{{ $page ?? '' }}" class="bg-cream-200 print:bg-white">
    <div class="sticky top-0 z-10 border-b border-line bg-white/95 backdrop-blur print:hidden" data-print-hide>
        <div class="mx-auto flex max-w-[210mm] flex-wrap items-center gap-3 px-4 py-3">
            @if (! empty($back))
                <x-ui.button variant="ghost" icon="arrow-left" :href="$back">Kembali</x-ui.button>
            @endif
            <p class="flex-1 font-bold text-brand-900">{{ $title ?? 'Cetak' }}</p>
            @yield('toolbar')
            <x-ui.button icon="printer" onclick="window.print()">Cetak</x-ui.button>
        </div>
    </div>
    <main class="print-sheet mx-auto my-2 sm:my-6 bg-white p-[10mm] text-black shadow-lift {{ $orientation === 'landscape' ? 'min-h-[210mm] w-[297mm]' : 'min-h-[297mm] w-[210mm]' }}">
        @yield('content')
    </main>
    <x-layout.toast-container />
    <script>
        /* Screen preview only: shrink the fixed-mm sheet to the viewport. Print output keeps exact mm (zoom reset in print CSS). */
        (function () {
            var sheet = document.querySelector('.print-sheet');
            var fit = function () {
                sheet.style.zoom = '';
                var ratio = (document.documentElement.clientWidth - 16) / sheet.offsetWidth;
                sheet.style.zoom = ratio < 1 ? String(Math.max(ratio, 0.3)) : '';
            };
            fit();
            window.addEventListener('resize', fit);
        })();
    </script>
    @stack('scripts')
</body>
</html>
