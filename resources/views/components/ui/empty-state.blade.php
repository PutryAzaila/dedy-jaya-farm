{{--
    Empty / zero-result / error state.

    @props
      title         string
      illustration  string|null  <x-ui.illustration> name (cow|goat|barn|empty-box|magnifier|broken-fence); default empty-box
      compact       bool  smaller paddings/illustration (for inside cards)
    Slots: default (explanatory text), `actions` (buttons), `art` (custom illustration overrides `illustration`)
    Usage:
      <x-ui.empty-state title="Belum ada ternak" illustration="barn">Tambahkan ternak pertama Anda.
          <x-slot:actions><x-ui.button icon="plus" href="…">Tambah ternak</x-ui.button></x-slot:actions>
      </x-ui.empty-state>
--}}
@props(['title', 'illustration' => 'empty-box', 'compact' => false])

<div {{ $attributes->class(['flex flex-col items-center text-center', 'gap-3 px-4 py-8' => $compact, 'gap-4 px-6 py-12' => ! $compact]) }}>
    @isset($art)
        {{ $art }}
    @else
        <x-ui.illustration :name="$illustration" class="{{ $compact ? 'w-28' : 'w-40 sm:w-48' }}" />
    @endisset
    <h3 class="{{ $compact ? 'text-lg' : 'text-xl' }} font-bold text-brand-900">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <div class="max-w-md text-ink-muted">{{ $slot }}</div>
    @endif
    @isset($actions)
        <div class="mt-2 flex flex-wrap items-center justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
