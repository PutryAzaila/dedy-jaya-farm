{{--
    Panel for <x-ui.tabs>. Must be a descendant of <x-ui.tabs>.

    @props
      name  string  tab key
      lazy  bool    render content only after the tab is first opened (x-if) — useful for charts/API lists
    Usage: <x-ui.tab-panel name="timbang" lazy> … </x-ui.tab-panel>
--}}
@props(['name', 'lazy' => false])

<div x-bind="panel(@js($name))" {{ $attributes->class(['focus:outline-none']) }}
    @if ($lazy) x-data="{ opened: false }" x-effect="if (isActive(@js($name))) opened = true" @endif>
    @if ($lazy)
        <template x-if="opened">
            <div>{{ $slot }}</div>
        </template>
    @else
        {{ $slot }}
    @endif
</div>
