{{--
    Accessible tabs (Alpine `tabs`), synced to the URL hash. Panels use <x-ui.tab-panel name="…">.

    @props
      tabs    array  [key => 'Label'] or [key => ['label' => .., 'icon' => .., 'count' => ..]]
      active  string|null  default tab (first key otherwise)
      hash    bool   sync with location.hash (default true)
      id      string prefix for element ids (default 'tabs')
      sticky  bool   stick the tab bar under the app bar while scrolling
    Usage:
      <x-ui.tabs :tabs="['ringkasan' => 'Ringkasan', 'timbang' => ['label' => 'Timbang', 'icon' => 'scale']]">
          <x-ui.tab-panel name="ringkasan">…</x-ui.tab-panel>
          <x-ui.tab-panel name="timbang">…</x-ui.tab-panel>
      </x-ui.tabs>
    Inside you may also listen to @tab-changed="…($event.detail.name)".
--}}
@props(['tabs' => [], 'active' => null, 'hash' => true, 'id' => 'tabs', 'sticky' => false])

@php
    $keys = array_keys($tabs);
@endphp

<div x-data="tabs({ tabs: @js($keys), active: @js($active), hash: @js($hash), id: @js($id) })" {{ $attributes->class(['flex flex-col gap-5']) }}>
    <div x-scroll-row @class([
        'scroll-row -mx-4 px-4 sm:mx-0 sm:px-0',
        'sticky top-[var(--app-bar-height,0px)] z-20 bg-cream-100/95 py-2 backdrop-blur' => $sticky,
    ])>
        <div role="tablist" class="inline-flex min-w-full gap-1 rounded-2xl bg-cream-200/80 p-1 sm:min-w-0">
            @foreach ($tabs as $key => $tab)
                @php $tab = is_array($tab) ? $tab : ['label' => $tab]; @endphp
                <button x-bind="tab(@js($key))"
                    class="flex min-h-11 shrink-0 items-center gap-2 rounded-xl px-4 font-semibold whitespace-nowrap text-ink-muted transition hover:text-brand-900 aria-selected:bg-white aria-selected:text-brand-900 aria-selected:shadow-sm"
                    aria-selected="{{ ($active ?? $keys[0] ?? null) === $key ? 'true' : 'false' }}">
                    @isset($tab['icon'])
                        <x-ui.icon :name="$tab['icon']" class="size-5" />
                    @endisset
                    {{ $tab['label'] }}
                    @if (isset($tab['count']) && $tab['count'] !== null)
                        <span class="nums rounded-full bg-cream-200 px-2 text-sm text-ink-muted">{{ $tab['count'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>
    {{ $slot }}
</div>
