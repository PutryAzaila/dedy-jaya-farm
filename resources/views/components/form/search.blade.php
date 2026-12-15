{{--
    Search field: search icon, custom clear (×) button, loading spinner, debounced `search` event and optional
    suggestion listbox (APG combobox) from an API endpoint or a custom `suggestions` slot.
    The native WebKit cancel button is hidden globally (app.css).
    Keyboard: ↓/↑ move through suggestions, Enter picks (or submits), Esc closes suggestions, then clears.

    @props
      name         string  input name (default "q")
      label        string  accessible label (visually hidden unless `showLabel`)
      showLabel    bool
      id, value, placeholder, hint
      url          string|null  API path for suggestions (GET /api/v1/{url}?q=…); rows may carry `url` to navigate on pick
      params       array   extra query params
      labelKey     string  row key for the suggestion title (default "name")
      descriptionKey string|null
      minLength    int     characters before suggestions (default 2)
      delay        int     debounce ms for the `search` event (default 300)
      loading      string|null  Alpine expression that is true while the page is filtering (shows the spinner)
      action       string|null  wrap in a GET <form> to this URL (works without JS)
      size         md|lg   (lg = 56px, hero/catalog)
      tone         light|dark  (dark = on a dark hero: no ring, bigger shadow)
    Events: search {q, submit?}, select {item}
    Slots: suggestions (custom listbox content; has access to results, active, pick(item)), button (submit button for `action` forms)
    Usage:
      <x-form.search label="Cari ternak" placeholder="Nomor, nama, atau ras" x-model="q" loading="list.busy" @search="list.setParams({ q: $event.detail.q })" />
      <x-form.search label="Cari ternak" action="{{ url('/dashboard/ternak') }}" url="animals" label-key="name" description-key="tag_number" />
--}}
@props([
    'name' => 'q',
    'label' => 'Cari',
    'showLabel' => false,
    'id' => null,
    'value' => null,
    'placeholder' => 'Cari…',
    'hint' => null,
    'url' => null,
    'params' => [],
    'labelKey' => 'name',
    'descriptionKey' => null,
    'minLength' => 2,
    'delay' => 300,
    'loading' => null,
    'action' => null,
    'size' => 'md',
    'tone' => 'light',
])

@php
    $id ??= 'cari-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $initial = (string) ($value ?? request($name, ''));
    $lg = $size === 'lg';
    $config = [
        'value' => $initial,
        'url' => $url,
        'params' => (object) $params,
        'minLength' => (int) $minLength,
        'delay' => (int) $delay,
        'labelKey' => $labelKey,
        'descriptionKey' => $descriptionKey,
    ];
    $tag = $action ? 'form' : 'div';
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<{{ $tag }} data-form-control="search" x-data="uiSearch(@js($config))" x-modelable="q"
    @if ($action) action="{{ $action }}" method="get" role="search" @else role="search" @endif
    @click.outside="open = false"
    {{ $attributes->class(['relative flex min-w-0 flex-col gap-1.5']) }}>
    <label for="{{ $id }}" @class(['font-semibold text-brand-900' => $showLabel, 'sr-only' => ! $showLabel])>{{ $label }}</label>
    <div class="flex min-w-0 gap-2">
        <div class="relative flex min-w-0 flex-1 items-center">
            <x-ui.icon name="search" @class(['pointer-events-none absolute left-4 text-ink-soft', 'size-6' => $lg, 'size-5' => ! $lg]) />
            <input id="{{ $id }}" x-ref="input" name="{{ $name }}" type="search" value="{{ $initial }}" x-model="q" @input="onInput()" @keydown="onKeydown($event)"
                @focus="open = results.length > 0" enterkeyhint="search" autocomplete="off" maxlength="200" placeholder="{{ $placeholder }}"
                @if ($url) role="combobox" aria-autocomplete="list" :aria-expanded="open.toString()" aria-controls="{{ $id }}-saran" :aria-activedescendant="activeId" @endif
                @if ($hint) aria-describedby="{{ $id }}-hint" @endif
                @class([
                    'w-full min-w-0 rounded-control border-0 bg-white pr-12 text-ink transition placeholder:text-ink-soft focus:outline-none [&::-webkit-search-cancel-button]:hidden',
                    'h-14 pl-13 text-lg' => $lg,
                    'min-h-12 pl-11 text-base' => ! $lg,
                    'shadow-sm ring-1 ring-inset ring-cream-300 hover:ring-brand-300 focus:ring-2 focus:ring-brand-600' => $tone !== 'dark',
                    'shadow-lift ring-2 ring-transparent focus:ring-accent-400' => $tone === 'dark',
                ])>
            <div class="absolute right-1 flex items-center">
                <span @if ($loading) x-show="loading || ({{ $loading }})" @else x-show="loading" @endif x-cloak class="grid size-11 place-items-center" role="status">
                    <span class="size-5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-700" aria-hidden="true"></span><span class="sr-only">Mencari…</span>
                </span>
                <button type="button" x-show="q && !loading @if ($loading) && !({{ $loading }}) @endif" x-cloak @click="clear()"
                    class="grid size-11 place-items-center rounded-full text-ink-muted hover:bg-cream-200 hover:text-ink">
                    <x-ui.icon name="x" class="size-5" /><span class="sr-only">Hapus pencarian</span>
                </button>
            </div>
        </div>
        @isset($button)
            {{ $button }}
        @endisset
    </div>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif

    @if ($url || isset($suggestions))
        <div x-show="open" x-cloak x-transition.opacity.duration.100ms
            class="absolute inset-x-0 top-full z-30 mt-1.5 overflow-hidden rounded-control bg-white shadow-lift ring-1 ring-cream-300">
            <ul id="{{ $id }}-saran" role="listbox" aria-label="Saran pencarian" class="scroll-area flex max-h-80 flex-col gap-0.5 p-1.5">
                @isset($suggestions)
                    {{ $suggestions }}
                @else
                    <template x-for="(item, index) in results" :key="item.id ?? index">
                        <li :id="`${listId}-${index}`" role="option" :aria-selected="(active === index).toString()" @mousedown.prevent @click="pick(item)" @mousemove="active = index"
                            class="flex min-h-12 cursor-pointer flex-col justify-center rounded-xl px-3 py-2 aria-selected:bg-brand-50">
                            <span class="font-semibold break-words text-brand-900" x-text="labelOf(item)"></span>
                            <span x-show="descriptionOf(item)" class="text-sm text-ink-muted" x-text="descriptionOf(item)"></span>
                        </li>
                    </template>
                    <li x-show="!loading && results.length === 0" class="px-3 py-3 text-ink-muted" role="presentation">Tidak ada saran.</li>
                @endisset
            </ul>
        </div>
    @endif
</{{ $tag }}>
</div>
