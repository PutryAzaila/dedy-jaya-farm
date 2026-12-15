{{--
    Sticky bar for bulk actions on the current selection: "N dipilih" + action buttons + Batal.
    Phones: floats at the bottom above the tab bar; desktop (lg): floats at the top over the top bar.
    Only render it when the user has at least one bulk permission; put each action (already
    permission-gated with @can) in the slot.

    @props
      count  Alpine expression with the number of selected items (default "selectedIds.length")
      clear  Alpine expression that clears the selection (default "clearSelection()")
      noun   word after the number, e.g. "ternak" → "3 ternak dipilih" (default empty → "3 dipilih")
    Usage:
      <x-ui.selection-bar noun="ternak">
          @can('dashboard:animals:delete')
              <x-ui.button size="sm" variant="danger" icon="trash" data-bulk-action="trash" @click="bulkTrash()">Pindahkan ke Sampah</x-ui.button>
          @endcan
      </x-ui.selection-bar>
--}}
@props(['count' => 'selectedIds.length', 'clear' => 'clearSelection()', 'noun' => ''])

<div data-selection-bar x-show="{{ $count }} > 0" x-cloak role="region" aria-label="Aksi untuk pilihan"
    x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
    x-transition:enter-start="translate-y-4 opacity-0 lg:-translate-y-4" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    {{ $attributes->class(['fixed inset-x-0 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-30 px-3 lg:top-2.5 lg:bottom-auto lg:left-72 lg:px-8']) }} data-print-hide>
    <div class="mx-auto flex max-w-4xl flex-wrap items-center gap-2 rounded-sheet bg-brand-900 p-2.5 pl-4 text-white shadow-lift">
        {{-- min-w-max: the label keeps its width and the buttons wrap to the next row instead of covering it. --}}
        <p class="flex min-h-11 min-w-max flex-1 items-center gap-2 font-semibold" aria-live="polite">
            <x-ui.icon name="check-circle" class="size-5 shrink-0 text-accent-300" />
            <span><span class="nums" x-text="{{ $count }}"></span>{{ $noun !== '' ? ' '.$noun : '' }} dipilih</span>
        </p>
        <button type="button" class="focus-ring min-h-11 rounded-control px-3 font-semibold text-white/80 hover:bg-white/10 hover:text-white sm:order-last" @click="{{ $clear }}">Batal</button>
        <div class="flex w-full flex-wrap gap-2 sm:w-auto [&>*]:flex-1 sm:[&>*]:flex-none">
            {{ $slot }}
        </div>
    </div>
</div>
