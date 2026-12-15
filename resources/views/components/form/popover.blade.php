{{--
    Internal floating panel for the custom form controls (select, combobox, multi-select, date).
    Desktop: fixed-position dropdown next to the trigger (style computed by the Alpine `popover` mixin).
    Phones (< 640px): bottom sheet with a backdrop, title row and close button; options stay ≥ 48px.

    @props
      title     string|null  sheet title on phones (usually the field label)
      minWidth  int          minimum desktop width in px (e.g. 336 for the calendar)
      maxHeight int          maximum desktop height in px (default 352; content scrolls inside)
      keepFocus bool         prevent mousedown from moving focus (listboxes keep focus on the trigger/input)
    Usage (inside an element with x-data="uiSelect(...)"): <x-form.popover :title="$label"> …listbox… </x-form.popover>
--}}
@props(['title' => null, 'minWidth' => 0, 'maxHeight' => 352, 'keepFocus' => true])

<div x-show="open && sheet" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-[70] bg-brand-950/45 sm:hidden"
    @click.stop="closePanel(true)" aria-hidden="true"></div>
<div x-ref="panel" x-show="open" x-cloak :style="panelStyle" data-min-width="{{ (int) $minWidth }}" data-max-height="{{ (int) $maxHeight }}"
    @if ($keepFocus) @mousedown.prevent @endif
    x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none"
    x-transition:enter-start="opacity-0 max-sm:translate-y-full sm:-translate-y-1"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0 max-sm:translate-y-full"
    {{ $attributes->class([
        'z-[71] flex flex-col overflow-hidden bg-white text-ink shadow-lift ring-1 ring-cream-300',
        'max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:max-h-[82dvh] max-sm:rounded-t-sheet max-sm:pb-[env(safe-area-inset-bottom)]',
        'sm:rounded-control',
    ]) }}>
    <div class="flex items-center gap-3 border-b border-line py-2 pr-2 pl-5 sm:hidden">
        <p class="min-w-0 flex-1 truncate text-lg font-bold text-brand-900">{{ $title ?? 'Pilih' }}</p>
        <button type="button" class="tap grid place-items-center rounded-full text-ink-muted hover:bg-cream-200" @click="closePanel(true)">
            <x-ui.icon name="x" class="size-6" /><span class="sr-only">Tutup</span>
        </button>
    </div>
    {{ $slot }}
</div>
