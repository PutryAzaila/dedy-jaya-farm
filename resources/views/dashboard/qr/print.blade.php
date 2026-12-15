{{--
    /dashboard/qr/cetak — printable QR labels on A4 (server-rendered so printing is reliable).
    Variables: $labels (Collection of arrays: id, code, svg, display_url, animal_name, tag_number, species, breed),
               $sheets (labels chunked per A4 page), $size (App\Enums\QrLabelSize), $sizes, $selectedIds, $farmName
--}}
@php
    use App\Enums\QrLabelSize;

    $isSmall = $size === QrLabelSize::Small;
    $sizeUrl = fn (QrLabelSize $option): string => route('dashboard.qr.print', array_filter(['ids' => $selectedIds ?: null, 'ukuran' => $option->value]));
@endphp
@extends('layouts.print', [
    'title' => 'Cetak label QR',
    'back' => route('dashboard.qr.index'),
    'margin' => $isSmall ? '7mm' : '10mm',
])

@section('toolbar')
    <div class="flex flex-wrap gap-2" role="group" aria-label="Ukuran label">
        @foreach ($sizes as $option)
            <a href="{{ $sizeUrl($option) }}" @if ($option === $size) aria-current="true" @endif
                class="tap inline-flex items-center rounded-full px-4 text-sm font-semibold ring-1 ring-inset focus-ring {{ $option === $size ? 'bg-brand-800 text-white ring-brand-800' : 'bg-white text-brand-800 ring-brand-200 hover:bg-brand-50' }}">
                {{ $option->label() }}
            </a>
        @endforeach
    </div>
@endsection

@section('content')
    <div data-label-size="{{ $size->value }}">
        @if ($labels->isEmpty())
            <div class="flex flex-col items-center gap-4 py-16 text-center">
                <x-illustration name="empty-box" class="w-40" />
                <h1 class="text-2xl font-bold text-brand-900">Belum ada QR untuk dicetak</h1>
                <p class="max-w-md text-ink-muted">Buat QR dulu dan pasang ke ternak, atau pilih QR di halaman QR Code lalu tekan "Cetak".</p>
                <x-button icon="qr" :href="route('dashboard.qr.index', ['aksi' => 'buat'])">Buat QR</x-button>
            </div>
        @else
            <p class="mb-4 rounded-xl bg-cream-100 p-3 text-sm text-ink print:hidden" data-print-hide>
                {{ $labels->count() }} label · {{ $sheets->count() }} lembar A4. Tekan <b>Cetak</b> di atas.
                Pilih "Ukuran sebenarnya / 100%" di pengaturan cetak, lalu gunting di garis putus-putus. Laminating label supaya tahan hujan.
            </p>

            @foreach ($sheets as $sheetIndex => $sheet)
                @if (! $loop->first)
                    <p class="my-6 border-t-2 border-dashed border-cream-300 pt-2 text-center text-sm text-ink-soft print:hidden" data-print-hide>Halaman {{ $loop->iteration }}</p>
                @endif
                <section @class([
                    'grid justify-center [print-color-adjust:exact]',
                    'auto-rows-[70mm] grid-cols-[repeat(2,50mm)] gap-x-[12mm]' => $isSmall,
                    'auto-rows-[100mm] grid-cols-[repeat(2,70mm)] gap-x-[12mm] gap-y-[8mm]' => ! $isSmall,
                    'break-after-page' => ! $loop->last,
                ])>
                    @foreach ($sheet as $label)
                        <article @class([
                            'flex flex-col items-center justify-between overflow-hidden border border-dashed border-black/40 bg-white text-center text-black break-inside-avoid',
                            'h-[70mm] w-[50mm] px-[3mm] py-[2.5mm]' => $isSmall,
                            'h-[100mm] w-[70mm] px-[5mm] py-[4mm]' => ! $isSmall,
                        ])>
                            <p @class(['w-full truncate font-bold uppercase tracking-wide', 'text-[7pt]' => $isSmall, 'text-[10pt]' => ! $isSmall])>{{ $farmName }}</p>
                            <div @class(['[&>svg]:size-full', 'size-[38mm]' => $isSmall, 'size-[56mm]' => ! $isSmall]) aria-label="QR {{ $label['code'] }}" role="img">{!! $label['svg'] !!}</div>
                            <p @class(['font-mono leading-none font-extrabold tracking-widest', 'text-[17pt]' => $isSmall, 'text-[26pt]' => ! $isSmall])>{{ $label['code'] }}</p>
                            @if ($label['animal_name'])
                                <p @class(['w-full leading-tight', 'text-[7pt]' => $isSmall, 'text-[10pt]' => ! $isSmall])>
                                    <span class="block truncate font-bold">{{ $label['animal_name'] }}@if ($label['tag_number'] && $label['tag_number'] !== $label['animal_name']) · {{ $label['tag_number'] }}@endif</span>
                                    <span class="block truncate">{{ collect([$label['species'], $label['breed']])->filter()->implode(' · ') }}</span>
                                </p>
                            @else
                                <p @class(['w-full text-left leading-snug', 'text-[7pt]' => $isSmall, 'text-[10pt]' => ! $isSmall])>
                                    <span class="block">Nama: ______________________</span>
                                </p>
                            @endif
                            <p @class(['w-full truncate', 'text-[6pt]' => $isSmall, 'text-[8pt]' => ! $isSmall])>Pindai atau buka {{ $label['display_url'] }}</p>
                        </article>
                    @endforeach
                </section>
            @endforeach
        @endif
    </div>
@endsection
