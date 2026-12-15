{{--
    One block of the settings page: title + explanation on the left, the fields in a card on the right.
    Stacks (title on top, card below) on phones. Every settings tab is built from these so all blocks line up.

    @props
      title        string       heading of the block
      description  string|null  short plain explanation
    Slots: default (the fields), `aside` (optional extra under the description, e.g. a link)
    Usage: <x-settings.section title="Kontak" description="…"> … </x-settings.section>
--}}
@props(['title', 'description' => null])

<section {{ $attributes->class(['grid grid-cols-1 gap-x-10 gap-y-4 py-8 first:pt-2 last:pb-2 lg:grid-cols-[minmax(0,17rem)_minmax(0,1fr)] xl:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] [&:not(:first-child)]:border-t [&:not(:first-child)]:border-line']) }}>
    <div class="flex flex-col gap-2 lg:pt-1">
        <h2 class="text-lg font-bold text-brand-900">{{ $title }}</h2>
        @if ($description)
            <p class="text-ink-muted">{{ $description }}</p>
        @endif
        @isset($aside)
            <div>{{ $aside }}</div>
        @endisset
    </div>
    <div class="min-w-0 rounded-card border border-brand-900/6 bg-white p-5 shadow-card sm:p-6">
        {{ $slot }}
    </div>
</section>
