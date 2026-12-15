{{--
    Smart search box (SEARCH module): a plain GET form to /cari that works without JS.
    resources/js/components/search-box.js enhances it with live suggestions (mountSearchBox / mountAllSearchBoxes).

    @props
      value        string  current query
      id           string  form id (input gets "{id}-q")
      placeholder  string
      autofocus    bool    focus the input on load (search page only)
      tone         'light'|'dark'  input on a light page or on a dark hero
      speciesRouting bool  open /sapi?q= or /kambing?q= for the species in the words; ask "Cari di Sapi /
                           Cari di Kambing" when none is named (without JS the form posts to /cari, which redirects)
    Usage: <x-search.box :value="$query" id="cari-ternak" />
--}}
@props([
    'value' => '',
    'id' => 'cari-ternak',
    'placeholder' => 'Contoh: kambing PE jantan 3 juta',
    'autofocus' => false,
    'tone' => 'light',
    'speciesRouting' => false,
])

<form id="{{ $id }}" action="{{ route('search') }}" method="get" role="search" data-search-box @if ($speciesRouting) data-species-routing @endif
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
        @if ($speciesRouting)
            <div x-show="choosing" x-cloak data-species-choice role="group" aria-labelledby="{{ $id }}-pilih-jenis"
                x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                class="absolute inset-x-0 top-full z-50 mt-2 flex flex-col gap-3 rounded-2xl bg-white p-4 text-left text-ink shadow-lift ring-1 ring-brand-900/10">
                <p id="{{ $id }}-pilih-jenis" class="font-bold text-brand-900">Mau cari “<span x-text="trimmed"></span>” di mana?</p>
                <div class="grid grid-cols-1 gap-2 min-[380px]:grid-cols-2">
                    @foreach (['cow' => ['Sapi', 'cow'], 'goat' => ['Kambing', 'goat']] as $value => [$label, $icon])
                        <button type="button" @click="goSpecies('{{ $value }}')"
                            class="focus-ring flex min-h-14 items-center gap-3 rounded-xl bg-cream-100 px-4 text-left font-bold text-brand-900 ring-1 ring-brand-900/10 transition hover:bg-brand-50">
                            <x-ui.icon :name="$icon" class="size-6 shrink-0 text-brand-700" />
                            <span class="flex flex-col"><span>Cari di {{ $label }}</span><span class="text-sm font-medium text-ink-muted" x-show="countLabel('{{ $value }}')" x-text="countLabel('{{ $value }}')"></span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    <x-ui.button type="submit" :variant="$tone === 'dark' ? 'accent' : 'primary'" size="lg" icon="search">Cari</x-ui.button>
</form>
