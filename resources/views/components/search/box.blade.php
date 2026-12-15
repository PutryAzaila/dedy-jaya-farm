{{--
    Smart search box (SEARCH module): a plain GET form to /cari that works without JS.
    resources/js/components/search-box.js enhances it with live suggestions (mountSearchBox / mountAllSearchBoxes).

    @props
      value        string  current query
      id           string  form id (input gets "{id}-q")
      placeholder  string
      autofocus    bool    focus the input on load (search page only)
      tone         'light'|'dark'  input on a light page or on a dark hero
    Usage: <x-search.box :value="$query" id="cari-ternak" />
--}}
@props([
    'value' => '',
    'id' => 'cari-ternak',
    'placeholder' => 'Contoh: kambing PE jantan 3 juta',
    'autofocus' => false,
    'tone' => 'light',
])

<form id="{{ $id }}" action="{{ route('search') }}" method="get" role="search" data-search-box
    data-examples='@json(array_values((array) config('search.examples', [])))'
    {{ $attributes->class(['flex w-full flex-col gap-3 sm:flex-row']) }}>
    <label for="{{ $id }}-q" class="sr-only">Cari sapi atau kambing</label>
    <div class="relative flex-1" data-search-anchor>
        <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-4 z-10 size-6 -translate-y-1/2 text-ink-soft" />
        <input id="{{ $id }}-q" name="q" type="search" value="{{ $value }}" maxlength="200" autocomplete="off" enterkeyhint="search"
            placeholder="{{ $placeholder }}" @if ($autofocus) autofocus @endif
            @class([
                'focus-ring h-14 w-full rounded-control pr-4 pl-13 text-lg text-ink placeholder:text-ink-soft',
                'border border-line bg-white shadow-card' => $tone === 'light',
                'border-0 bg-white shadow-lift' => $tone === 'dark',
            ])>
    </div>
    <x-ui.button type="submit" :variant="$tone === 'dark' ? 'accent' : 'primary'" size="lg" icon="search">Cari</x-ui.button>
</form>
