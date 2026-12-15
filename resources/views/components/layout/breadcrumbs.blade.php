{{--
    Breadcrumb trail. The last item is the current page (no link). JSON-LD BreadcrumbList is emitted by <x-layout.seo>, not here.

    @props
      items  array  list of ['label' => string, 'url' => string|null]
      tone   default|light (light = for dark backgrounds)
    Usage: <x-layout.breadcrumbs :items="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Sapi', 'url' => '/sapi'], ['label' => 'Bima']]" />
--}}
@props(['items' => [], 'tone' => 'default'])

@if (count($items))
    <nav aria-label="Navigasi lokasi halaman" {{ $attributes->class(['min-w-0']) }}>
        <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-0 text-sm lg:gap-y-1 {{ $tone === 'light' ? 'text-white/80' : 'text-ink-muted' }}">
            @foreach ($items as $item)
                <li class="flex min-w-0 items-center gap-1.5">
                    @if (! $loop->first)
                        <x-ui.icon name="chevron-right" class="size-4 opacity-60" />
                    @endif
                    @if (! $loop->last && ! empty($item['url']))
                        <a href="{{ $item['url'] }}" class="focus-ring inline-flex max-lg:min-h-11 max-lg:min-w-11 items-center justify-center truncate rounded font-medium underline-offset-4 hover:underline {{ $tone === 'light' ? 'hover:text-white' : 'hover:text-brand-800' }}">{{ $item['label'] }}</a>
                    @else
                        <span class="truncate font-semibold {{ $tone === 'light' ? 'text-white' : 'text-brand-900' }}" @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
