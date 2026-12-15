{{--
    Brand logo: mark + farm name.

    @props
      name     string|null  farm name (default config app.name)
      tagline  string|null
      href     string|null  wrap in link
      light    bool   for dark backgrounds
      markOnly bool
      imageUrl string|null  uploaded logo (default: the farm logo from settings; falls back to the built-in mark)
    Usage: <x-layout.logo :name="$farm['farm_name']" href="/" />
--}}
@props(['name' => null, 'tagline' => null, 'href' => null, 'light' => false, 'markOnly' => false, 'imageUrl' => null])

@php
    $name ??= config('app.name', 'Dedy Jaya Farm');
    $imageUrl ??= rescue(fn () => app(\App\Services\SettingsService::class)->logoUrl(), null, false);
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['focus-ring inline-flex min-w-0 items-center gap-2.5 rounded-xl', 'min-h-11 min-w-11' => (bool) $href]) }}>
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="" width="40" height="40" decoding="async" class="size-10 shrink-0 rounded-xl bg-white object-contain p-0.5 ring-1 ring-black/5" data-farm-logo>
    @else
    <svg viewBox="0 0 48 48" class="size-10 shrink-0" aria-hidden="true" data-farm-logo-mark>
        <rect width="48" height="48" rx="14" fill="{{ $light ? '#f7f6f1' : '#21462f' }}" />
        <path d="M14 15c-3-1-5-4-4.5-7 2 1.8 4.3 3 6.8 3.6M34 15c3-1 5-4 4.5-7-2 1.8-4.3 3-6.8 3.6" stroke="#e7a54a" stroke-width="2.6" fill="none" stroke-linecap="round" />
        <path d="M13 14.5h22l-2 13.5a9 9 0 0 1-18 0z" fill="{{ $light ? '#21462f' : '#f7f6f1' }}" />
        <ellipse cx="24" cy="33" rx="7.5" ry="5" fill="#e7a54a" />
        <circle cx="19" cy="21" r="1.8" fill="{{ $light ? '#f7f6f1' : '#21462f' }}" />
        <circle cx="29" cy="21" r="1.8" fill="{{ $light ? '#f7f6f1' : '#21462f' }}" />
        <path d="M24 9c1.8-2.6 4.6-3.6 7-3-1.2 2.6-3.8 3.8-7 3z" fill="#8fbca0" />
    </svg>
    @endif
    @unless ($markOnly)
        <span class="flex min-w-0 flex-col leading-tight">
            <span class="truncate text-lg font-extrabold tracking-tight {{ $light ? 'text-white' : 'text-brand-900' }}">{{ $name }}</span>
            @if ($tagline)
                <span class="text-xs font-medium {{ $light ? 'text-white/70' : 'text-ink-muted' }}">{{ $tagline }}</span>
            @endif
        </span>
    @else
        <span class="sr-only">{{ $name }}</span>
    @endunless
</{{ $tag }}>
