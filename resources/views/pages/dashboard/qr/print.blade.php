{{--
    /dashboard/qr/cetak — printable QR labels on A4 (server-rendered so printing is reliable).
    Variables: $labels (Collection of arrays: id, code, svg, display_url, animal_name, tag_number, species, breed),
               $sheets (labels chunked per A4 page), $size (App\Enums\QrLabelSize), $sizes, $selectedIds, $farmName,
               $fromAnimals (opened from the Ternak list with ?ternak[]=), $animalsWithoutTag (selected animals without a QR)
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
    <div class="flex w-full flex-wrap items-end gap-x-6 gap-y-3 sm:w-auto" data-print-hide>
        <nav class="flex min-w-0 flex-col gap-1" aria-label="Ukuran label">
            <span class="text-sm font-semibold text-brand-900">Ukuran label</span>
            <div class="flex gap-1 rounded-control bg-cream-200 p-1">
                @foreach ($sizes as $option)
                    @php
                        $dims = $option->dimensions();
                        $cols = 2;
                        $rows = (int) ($option->perSheet() / $cols);
                    @endphp
                    <a href="{{ $sizeUrl($option) }}" @if ($option === $size) aria-current="true" @endif
                        class="focus-ring flex min-h-12 items-center gap-2.5 rounded-[calc(var(--radius-control)-0.25rem)] px-3 py-1.5 text-left text-sm font-semibold transition {{ $option === $size ? 'bg-white text-brand-900 shadow-sm' : 'text-ink-muted hover:text-brand-900' }}">
                        <span class="grid shrink-0 gap-0.5 rounded-sm bg-cream-100 p-0.5 ring-1 ring-cream-300" style="grid-template-columns: repeat({{ $cols }}, 0.5rem)" aria-hidden="true">
                            @for ($i = 0; $i < $option->perSheet(); $i++)<span class="h-2.5 w-2 rounded-[1px] {{ $option === $size ? 'bg-brand-700' : 'bg-ink-soft/50' }}"></span>@endfor
                        </span>
                        <span class="flex flex-col leading-tight">
                            <span>{{ $dims['width'] / 10 }} × {{ $dims['height'] / 10 }} cm</span>
                            <span class="text-xs font-normal text-ink-muted">{{ $option->perSheet() }} per kertas</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </nav>
        <form method="get" action="{{ route('dashboard.qr.print') }}" class="flex items-end gap-2" x-data @change.debounce.700ms="$el.requestSubmit()">
            @foreach ($selectedIds as $selectedId)<input type="hidden" name="ids[]" value="{{ $selectedId }}">@endforeach
            <input type="hidden" name="ukuran" value="{{ $size->value }}">
            <x-form.number-stepper name="lewati" label="Lewati label pertama" :value="$skipped" :min="0" :max="$size->perSheet() - 1" :decimals="0" unit="label"
                hint="Untuk kertas stiker yang sudah terpakai sebagian." class="w-56" />
            <noscript><x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button></noscript>
        </form>
    </div>
@endsection
@section('content')
    <div data-label-size="{{ $size->value }}" data-skipped="{{ $skipped }}">
        @if ($labels->isEmpty())
            <div class="flex flex-col items-center gap-4 py-16 text-center">
                <x-ui.illustration name="empty-box" class="w-40" />
                @if ($fromAnimals ?? false)
                    <h1 class="text-2xl font-bold text-brand-900">Ternak yang dipilih belum punya QR</h1>
                    <p class="max-w-md text-ink-muted">Pasang QR ke ternak itu dulu (buka ternaknya, tab "QR"), lalu cetak lagi dari daftar ternak.</p>
                @else
                    <h1 class="text-2xl font-bold text-brand-900">Belum ada QR untuk dicetak</h1>
                    <p class="max-w-md text-ink-muted">Buat QR dulu dan pasang ke ternak, atau pilih QR di halaman QR Code lalu tekan "Cetak".</p>
                @endif
                <x-ui.button icon="qr" :href="route('dashboard.qr.index', ['aksi' => 'buat'])">Buat QR</x-ui.button>
            </div>
        @else
            <div class="mb-4 flex flex-col gap-2 rounded-xl bg-brand-50 p-3 text-sm text-ink ring-1 ring-brand-100 print:hidden" data-print-hide>
                @if (($animalsWithoutTag ?? 0) > 0)
                    <p class="flex items-start gap-2 rounded-lg bg-warn-50 p-2 font-semibold text-warn-700 ring-1 ring-warn-200" role="status"><x-ui.icon name="alert" class="mt-0.5 size-4 shrink-0" />{{ $animalsWithoutTag }} ternak terpilih belum punya QR, jadi tidak ikut dicetak.</p>
                @endif
                <p class="font-bold text-brand-900">{{ $labels->count() }} label · {{ $sheets->count() }} lembar A4 @if ($skipped > 0)· {{ $skipped }} tempat dikosongkan di lembar pertama @endif</p>
                <ol class="list-decimal space-y-0.5 pl-5">
                    <li>Tekan <b>Cetak</b>, lalu pilih ukuran kertas <b>A4</b> dan skala <b>100%</b> (jangan "Sesuaikan ke halaman").</li>
                    <li>Gunting label di garis putus-putus.</li>
                    <li>Laminating supaya tahan hujan dan debu.</li>
                </ol>
            </div>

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
                        @if ($label === null)
                            <div @class(['h-[70mm] w-[50mm]' => $isSmall, 'h-[100mm] w-[70mm]' => ! $isSmall]) aria-hidden="true" data-skipped-slot></div>
                            @continue
                        @endif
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
