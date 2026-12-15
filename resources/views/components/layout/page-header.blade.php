{{--
    Page heading block.

    @props
      title     string
      subtitle  string|null
      eyebrow   string|null  small label above the title
      back      string|null  URL for a "Kembali" link (shown on desktop; mobile app bar has its own back)
      backLabel string (default 'Kembali')
    Slots: default (extra content under subtitle), `actions` (buttons, right on desktop / full-width on mobile)
    Usage: <x-layout.page-header title="Ternak" subtitle="Semua sapi & kambing"><x-slot:actions><x-ui.button icon="plus">Tambah</x-ui.button></x-slot:actions></x-layout.page-header>
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null, 'back' => null, 'backLabel' => 'Kembali'])

<header {{ $attributes->class(['flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="flex min-w-0 flex-col gap-1.5">
        @if ($back)
            <a href="{{ $back }}" class="focus-ring -ml-1 inline-flex min-h-11 w-fit items-center gap-1 rounded-lg px-1 font-semibold text-brand-700 hover:text-brand-900">
                <x-ui.icon name="arrow-left" class="size-5" />{{ $backLabel }}
            </a>
        @endif
        @if ($eyebrow)
            <p class="text-sm font-bold tracking-wide text-accent-700">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-2xl sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="max-w-2xl text-ink-muted">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-3 sm:shrink-0 [&>*]:flex-1 sm:[&>*]:flex-none">{{ $actions }}</div>
    @endisset
</header>
