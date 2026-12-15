{{--
    Sticky form action bar: stays at the bottom of the screen on phones (above the dashboard tab bar, respecting the
    safe area), and sits inline at the end of the form from lg. Use it for the main Save/Next buttons of long forms.
    Pages with a sticky bar should also pass 'hideTabBar' => true to the dashboard layout so nothing covers it.

    @props
      align  string  end|between|stretch (default stretch on phones, end from sm)
    Usage:
      <x-ui.sticky-actions>
          <x-ui.button variant="ghost" href="…">Batal</x-ui.button>
          <x-ui.button type="submit" icon="check">Simpan</x-ui.button>
      </x-ui.sticky-actions>
--}}
@props(['align' => 'end'])

<div {{ $attributes->class([
    'sticky z-30 -mx-4 mt-6 flex flex-col-reverse gap-3 border-t border-line bg-cream-50/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-md',
    'bottom-[var(--tabbar-h,0px)] sm:mx-0 sm:flex-row sm:rounded-control sm:border sm:px-4 sm:pb-3 sm:shadow-card',
    'lg:static lg:border-0 lg:bg-transparent lg:px-0 lg:shadow-none lg:backdrop-blur-none',
    'sm:justify-end' => $align === 'end',
    'sm:justify-between' => $align === 'between',
    'sm:[&>*]:flex-1' => $align === 'stretch',
]) }}>
    {{ $slot }}
</div>
