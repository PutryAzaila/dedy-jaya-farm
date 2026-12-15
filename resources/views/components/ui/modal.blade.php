{{--
    Modal dialog / bottom sheet (Alpine `overlay`). Focus-trapped (x-trap.noscroll.inert), Esc & backdrop close,
    teleported to <body>. Open with: $dispatch('open-modal', 'name') or $dispatch('open-modal', { name: 'name', payload: {...} }).
    Close with: $dispatch('close-modal', 'name') or close() inside. `payload` is available inside the slots.
    Backdrop click / Esc only close the modal when it is the top-most layer (lib/layers.js): a combobox, date picker,
    search suggestion list or confirm dialog opened inside it closes first, and a press that starts inside the dialog
    and ends on the backdrop (text selection, drag) never closes it.

    @props
      name         string  unique id
      title        string|null
      description  string|null
      size         sm|md|lg|xl (desktop max width, default md)
      sheet        bool  slide-up bottom sheet on mobile (default true) — centered dialog from sm: breakpoint
      show         bool  open on load
      dismissible  bool  allow backdrop/Esc close (default true)
    Slots: default (body), `footer` (sticky actions), `icon` (optional header icon)
    Layout (same for every modal/sheet): header px-5/sm:px-6 with a 44px close button, scrollable body (custom scrollbar,
      max 92dvh on phones / 88dvh on desktop), footer buttons stacked full-width with gap-3 on phones (primary on top)
      and a right-aligned row with gap-3 from sm: up. Put the primary button LAST in the footer slot.
      Without a title the body must render its own <h2> and leave ~3rem free on its right for the floating close button.
    Usage:
      <x-ui.modal name="catat-timbang" title="Catat timbang">
          …form…
          <x-slot:footer><x-ui.button block type="submit" form="form-timbang">Simpan</x-ui.button></x-slot:footer>
      </x-ui.modal>
--}}
@props([
    'name',
    'title' => null,
    'description' => null,
    'size' => 'md',
    'sheet' => true,
    'show' => false,
    'dismissible' => true,
])

@php
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-lg', 'lg' => 'sm:max-w-2xl', 'xl' => 'sm:max-w-4xl'];
    $titleId = 'modal-'.$name.'-title';
@endphp

{{-- @overlay-closed listeners sit outside the overlay's Alpine scope so parent handlers keep their own `this`. --}}
<div {{ $attributes->only(['x-on:overlay-closed', '@overlay-closed']) }}>
<div x-data="overlay({ name: @js($name), open: @js($show) })"
    x-on:open-modal.window="onOpenEvent($event)"
    x-on:close-modal.window="onCloseEvent($event)">
    <template x-teleport="body">
        <div x-show="open" x-cloak data-overlay-root="{{ $name }}" class="fixed inset-0 z-[60] flex {{ $sheet ? 'items-end' : 'items-center p-4' }} justify-center sm:items-center sm:p-6"
            role="dialog" aria-modal="true" @if ($title) aria-labelledby="{{ $titleId }}" @endif>
            <div x-show="open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-brand-950/60"
                @if ($dismissible) @pointerdown.self="onBackdropPress($event)" @click.self="onBackdropClick($event)" @endif aria-hidden="true"></div>

            <div x-show="open"
                x-trap.noscroll.inert="open"
                @if ($dismissible) @keydown.escape.prevent.stop="onEscape()" @endif
                x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                x-transition:enter-start="{{ $sheet ? 'translate-y-full sm:translate-y-4 sm:opacity-0' : 'opacity-0 scale-95' }}"
                x-transition:enter-end="translate-y-0 opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="{{ $sheet ? 'translate-y-full sm:translate-y-4 sm:opacity-0' : 'opacity-0 scale-95' }}"
                {{ $attributes->except(['x-on:overlay-closed', '@overlay-closed'])->class([
                    'relative flex max-h-[92dvh] w-full flex-col bg-cream-50 shadow-sheet sm:max-h-[min(88dvh,52rem)]',
                    $sheet ? 'rounded-t-sheet sm:rounded-sheet' : 'rounded-sheet',
                    $widths[$size] ?? $widths['md'],
                ]) }}>
                @if ($sheet)
                    <div class="flex shrink-0 justify-center pt-3 sm:hidden" aria-hidden="true"><span class="h-1.5 w-12 rounded-full bg-cream-300"></span></div>
                @endif

                @if ($title)
                    <div class="flex shrink-0 items-start gap-4 px-5 pt-4 pb-4 sm:px-6 sm:pt-6">
                        @isset($icon)
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800">{{ $icon }}</span>
                        @endisset
                        <div class="flex min-w-0 flex-1 flex-col gap-1 pt-1">
                            <h2 id="{{ $titleId }}" class="text-xl font-bold text-brand-900">{{ $title }}</h2>
                            @if ($description)
                                <p class="text-ink-muted">{{ $description }}</p>
                            @endif
                        </div>
                        @if ($dismissible)
                            <button type="button" class="focus-ring -mt-1 -mr-2 grid size-11 shrink-0 place-items-center rounded-full text-ink-muted transition hover:bg-cream-200 hover:text-ink" @click="close()">
                                <x-ui.icon name="x" class="size-6" /><span class="sr-only">Tutup</span>
                            </button>
                        @endif
                    </div>
                @elseif ($dismissible)
                    {{-- Untitled modal (the body renders its own heading): the close button floats in the corner. --}}
                    <button type="button" class="focus-ring absolute top-3 right-3 z-10 grid size-11 place-items-center rounded-full bg-cream-50 text-ink-muted transition hover:bg-cream-200 hover:text-ink sm:top-4 sm:right-4" @click="close()">
                        <x-ui.icon name="x" class="size-6" /><span class="sr-only">Tutup</span>
                    </button>
                @endif

                <div @class([
                    'scroll-area min-h-0 flex-1 px-5 sm:px-6',
                    'pt-1' => $title,
                    'pt-5 sm:pt-6' => ! $title,
                    'pb-5' => isset($footer),
                    'pb-6' => ! isset($footer),
                ])>
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div {{ $footer->attributes->class(['flex shrink-0 flex-col-reverse gap-3 rounded-b-[inherit] border-t border-line bg-cream-50 px-5 pt-4 safe-pb-5 sm:flex-row sm:items-center sm:justify-end sm:px-6 sm:safe-pb-6 sm:[&>*]:w-auto']) }}>
                        {{ $footer }}
                    </div>
                @else
                    <div class="safe-bottom shrink-0"></div>
                @endisset
            </div>
        </div>
    </template>
</div>
</div>
