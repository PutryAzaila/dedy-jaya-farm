{{--
    Searchable select (APG editable combobox with list autocomplete). Local options or remote search via api.js.
    Typing filters; ↓/↑ move, Enter chooses, Esc closes (or clears when closed). Leaving without choosing restores the last choice.

    @props
      name, label, id, value, hint, error, alpineError, required, optional, disabled, placeholder
      valueLabel     string|null  label of the current value (needed for remote mode so the text shows on load)
      options        array  same shapes as <x-form.select> (local mode)
      url            string|null  API path for remote mode, e.g. "breeds" or "animals" (GET /api/v1/{url}?q=…)
      params         array  extra query params for remote mode, e.g. ['species' => 'cow']
      valueKey       string  remote row key used as value (default "id")
      labelKey       string  remote row key shown as label (default "name")
      descriptionKey string|null  remote row key shown under the label
      minLength      int     characters before a remote search (0 = load on focus)
      creatable      bool    offer “Tambah "…"” when nothing matches → dispatches `create` {query}; hidden `createName` input carries the text
      createName     string|null  hidden input name for the created text (e.g. "new_breed_name")
      createText     string  verb for the create row (default "Tambah")
      freeText       bool    any typed text is the value (like a datalist; e.g. coat colour with suggestions)
      icon           string  leading icon (default "search")
    Events: change {value, option, created?}, create {query}
    Slots: empty (shown when nothing matches and not creatable)
    Usage:
      <x-form.combobox name="breed_id" label="Ras" url="breeds" :params="['species' => 'cow']" creatable create-name="breed_name" x-model="form.breed_id" @create="form.breed_name = $event.detail.query" />
      <x-form.combobox name="coat_color" label="Warna bulu" :options="['Putih', 'Coklat', 'Hitam']" free-text optional x-model="form.coat_color" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'valueLabel' => null,
    'options' => [],
    'url' => null,
    'params' => [],
    'valueKey' => 'id',
    'labelKey' => 'name',
    'descriptionKey' => null,
    'minLength' => 1,
    'creatable' => false,
    'createName' => null,
    'createText' => 'Tambah',
    'freeText' => false,
    'placeholder' => 'Ketik untuk mencari…',
    'icon' => 'search',
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'disabled' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null;
    $selected = old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $normalized = collect(array_is_list($options) && isset($options[0]) && is_array($options[0])
        ? $options
        : (array_is_list($options)
            ? collect($options)->map(fn ($option) => ['value' => $option, 'label' => $option])->all()
            : collect($options)->map(fn ($option, $key) => is_array($option) ? ['value' => $key, ...$option] : ['value' => $key, 'label' => $option])->values()->all()))
        ->map(fn ($option) => ['value' => $option['value'], 'label' => (string) $option['label'], 'description' => $option['description'] ?? null, 'disabled' => (bool) ($option['disabled'] ?? false)])
        ->values()->all();
    $valueLabel ??= collect($normalized)->first(fn ($option) => $selected !== null && (string) $option['value'] === (string) $selected)['label'] ?? ($freeText ? $selected : null);
    $describedBy = trim(($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
    $config = [
        'value' => $selected,
        'label' => (string) ($valueLabel ?? ''),
        'options' => $normalized,
        'url' => $url,
        'params' => (object) $params,
        'valueKey' => $valueKey,
        'labelKey' => $labelKey,
        'descriptionKey' => $descriptionKey,
        'minLength' => (int) $minLength,
        'creatable' => (bool) $creatable,
        'createText' => $createText,
        'freeText' => (bool) $freeText,
        'disabled' => (bool) $disabled,
    ];
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="combobox" x-data="uiCombobox(@js($config))" x-modelable="value" @focusout="onFocusOut($event)"
    {{ $attributes->class(['relative min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <div x-ref="anchor" class="relative flex items-center">
            <x-ui.icon :name="$icon" class="pointer-events-none absolute left-4 size-5 text-ink-soft" />
            <input id="{{ $id }}" x-ref="trigger" type="text" role="combobox" aria-autocomplete="list" autocomplete="off" autocapitalize="off" spellcheck="false"
                :aria-expanded="open.toString()" :aria-controls="listId" :aria-activedescendant="activeId"
                x-model="query" @input="onInput()" @change.stop @focus="onFocus()" @click="open || show()" @keydown="onKeydown($event)"
                value="{{ $valueLabel }}" placeholder="{{ $placeholder }}"
                @if ($required) aria-required="true" @endif
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
                @disabled($disabled) :disabled="disabled"
                class="min-h-12 w-full min-w-0 rounded-control border-0 bg-white py-3 pr-24 pl-11 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none disabled:bg-cream-100 aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600">
            <div class="absolute right-1 flex items-center">
                <span x-show="loading" x-cloak class="grid size-11 place-items-center" aria-hidden="true">
                    <span class="size-5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-700"></span>
                </span>
                <button type="button" x-show="query && !loading && !disabled" x-cloak @click="clear()" tabindex="-1"
                    class="grid size-11 place-items-center rounded-full text-ink-muted hover:bg-cream-200 hover:text-ink">
                    <x-ui.icon name="x" class="size-5" /><span class="sr-only">Hapus pilihan</span>
                </button>
                <button type="button" @click="toggle()" tabindex="-1" :disabled="disabled" aria-hidden="true"
                    class="grid size-11 place-items-center rounded-full text-ink-muted hover:bg-cream-200">
                    <x-ui.icon name="chevron-down" class="size-5 transition" ::class="open && 'rotate-180'" />
                </button>
            </div>
        </div>
        @if ($name)
            <input type="hidden" name="{{ $name }}" :value="value ?? ''" value="{{ $selected }}">
        @endif
        @if ($createName)
            <input type="hidden" name="{{ $createName }}" :value="created ?? ''" value="">
        @endif
        <p x-show="created" x-cloak class="flex items-center gap-1.5 text-sm font-semibold text-brand-700">
            <x-ui.icon name="plus" class="size-4" /><span x-text="`“${created}” akan ditambahkan sebagai pilihan baru.`"></span>
        </p>
    </x-form.field>

    <x-form.popover :title="$label ?? 'Pilih'">
        <div class="border-b border-line p-3 sm:hidden">
            <label for="{{ $id }}-sheet" class="sr-only">{{ $label ?? 'Cari' }}</label>
            <div class="relative flex items-center">
                <x-ui.icon name="search" class="pointer-events-none absolute left-4 size-5 text-ink-soft" />
                <input id="{{ $id }}-sheet" x-ref="sheetInput" type="text" role="combobox" aria-autocomplete="list" autocomplete="off"
                    :aria-expanded="open.toString()" :aria-controls="listId" :aria-activedescendant="activeId" x-model="query" @input="onInput()" @change.stop @keydown="onKeydown($event)" placeholder="{{ $placeholder }}"
                    @mousedown.stop
                    class="min-h-12 w-full rounded-control border-0 bg-cream-50 py-3 pr-4 pl-11 text-base text-ink ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
            </div>
        </div>
        <ul :id="listId" role="listbox" tabindex="-1" @if ($label) aria-labelledby="{{ $id }}-label" @endif class="scroll-area flex min-h-0 flex-col gap-0.5 p-1.5">
            <template x-for="(option, index) in items" :key="String(option.value)">
                <li :id="`${listId}-${index}`" role="option" :aria-selected="isSelected(option).toString()" :aria-disabled="option.disabled ? 'true' : null"
                    :data-active="(active === index).toString()" @click="choose(option)" @mousemove="option.disabled || (active = index)"
                    class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-base text-ink select-none data-[active=true]:bg-brand-50 aria-selected:font-semibold aria-selected:text-brand-900 aria-disabled:cursor-not-allowed aria-disabled:opacity-50">
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="break-words" x-text="option.label"></span>
                        <span x-show="option.description" class="text-sm font-normal text-ink-muted" x-text="option.description"></span>
                    </span>
                    <x-ui.icon name="check" class="size-5 shrink-0 text-brand-700" x-show="isSelected(option)" />
                </li>
            </template>
            <li x-show="showCreate" :id="`${listId}-${items.length}`" role="option" aria-selected="false" :data-active="(active === items.length).toString()"
                @click="create()" @mousemove="active = items.length"
                class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3 py-2 font-semibold text-brand-800 select-none data-[active=true]:bg-brand-50">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-brand-100"><x-ui.icon name="plus" class="size-5" /></span>
                <span class="min-w-0 flex-1 break-words" x-text="createLabel"></span>
            </li>
            <li x-show="loading && items.length === 0" class="flex flex-col gap-2 p-2" role="presentation" aria-hidden="true">
                <span class="skeleton h-10"></span><span class="skeleton h-10"></span>
            </li>
            <li x-show="error" class="px-3 py-3 text-sm font-semibold text-danger-700" role="presentation" x-text="error"></li>
            <li x-show="!loading && !error && items.length === 0 && !showCreate" class="px-3 py-4 text-ink-muted" role="presentation">
                @isset($empty)
                    {{ $empty }}
                @else
                    <span x-text="query.trim() ? 'Tidak ada yang cocok. Coba kata lain.' : 'Ketik untuk mencari.'"></span>
                @endisset
            </li>
        </ul>
    </x-form.popover>
</div>
</div>
