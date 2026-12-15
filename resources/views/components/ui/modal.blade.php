{{--
    Modal dialog / bottom sheet (Alpine `overlay`). Focus-trapped (x-trap.noscroll.inert), Esc & backdrop close,
    teleported to <body>. Open with: $dispatch('open-modal', 'name') or $dispatch('open-modal', { name: 'name', payload: {...} }).
    Close with: $dispatch('close-modal', 'name') or close() inside. `payload` is available inside the slots.

    @props
      name         string  unique id
      title        string|null
      description  string|null
      size         sm|md|lg|xl (desktop max width, default md)
      sheet        bool  slide-up bottom sheet on mobile (default true) — centered dialog from sm: breakpoint
      show         bool  open on load
      dismissible  bool  allow backdrop/Esc close (default true)
    Slots: default (body), `footer` (sticky actions), `icon` (optional header icon)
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

<div x-data="overlay({ name: @js($name), open: @js($show) })"
    x-on:open-modal.window="onOpenEvent($event)"
    x-on:close-modal.window="onCloseEvent($event)"
    {{ $attributes->only(['x-on:overlay-closed', '@overlay-closed']) }}>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex {{ $sheet ? 'items-end' : 'items-center p-4' }} justify-center sm:items-center sm:p-6"
            role="dialog" aria-modal="true" @if ($title) aria-labelledby="{{ $titleId }}" @endif>
            <div x-show="open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-brand-950/55 backdrop-blur-[2px]"
                @if ($dismissible) @click="close()" @endif aria-hidden="true"></div>

            <div x-show="open"
                x-trap.noscroll.inert="open"
                @if ($dismissible) @keydown.escape.prevent.stop="close()" @endif
                x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                x-transition:enter-start="{{ $sheet ? 'translate-y-full sm:translate-y-4 sm:opacity-0' : 'opacity-0 scale-95' }}"
                x-transition:enter-end="translate-y-0 opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="{{ $sheet ? 'translate-y-full sm:translate-y-4 sm:opacity-0' : 'opacity-0 scale-95' }}"
                {{ $attributes->except(['x-on:overlay-closed', '@overlay-closed'])->class([
                    'relative flex max-h-[92dvh] w-full flex-col bg-cream-50 shadow-sheet',
                    $sheet ? 'rounded-t-sheet sm:rounded-sheet' : 'rounded-sheet',
                    $widths[$size] ?? $widths['md'],
                ]) }}>
                @if ($sheet)
                    <div class="flex justify-center pt-3 sm:hidden" aria-hidden="true"><span class="h-1.5 w-12 rounded-full bg-cream-300"></span></div>
                @endif

                @if ($title || $dismissible)
                    <div class="flex items-start gap-3 px-5 pt-4 pb-2 sm:px-6 sm:pt-6">
                        @isset($icon)
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800">{{ $icon }}</span>
                        @endisset
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            @if ($title)
                                <h2 id="{{ $titleId }}" class="text-xl font-bold text-brand-900">{{ $title }}</h2>
                            @endif
                            @if ($description)
                                <p class="text-ink-muted">{{ $description }}</p>
                            @endif
                        </div>
                        @if ($dismissible)
                            <button type="button" class="tap -mt-1 -mr-2 grid place-items-center rounded-full text-ink-muted hover:bg-cream-200" @click="close()">
                                <x-ui.icon name="x" class="size-6" /><span class="sr-only">Tutup</span>
                            </button>
                        @endif
                    </div>
                @endif

                <div class="scroll-area min-h-0 flex-1 px-5 py-3 sm:px-6">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div {{ $footer->attributes->class(['safe-bottom flex flex-col-reverse gap-3 border-t border-line bg-cream-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6']) }}>
                        {{ $footer }}
                    </div>
                @else
                    <div class="safe-bottom pb-3"></div>
                @endisset
            </div>
        </div>
    </template>
</div>
