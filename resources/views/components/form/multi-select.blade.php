{{--
    Multi-select: trigger shows removable chips, listbox (aria-multiselectable) with check boxes; optional filter field.
    Submits one hidden input per value as `name[]`. Works with x-model (array) on the component.

    @props
      name, label, id, hint, error, alpineError, required, optional, disabled
      value        array  selected values (falls back to old())
      options      array  same shapes as <x-form.select>
      placeholder  string  (default "Pilih satu atau lebih")
      searchable   bool    show a filter field in the panel
      max          int|null  maximum selections
      selectAll    bool    show "Pilih semua" / "Kosongkan" actions
    Events: change {value: array}
    Usage: <x-form.multi-select name="breeds" label="Ras" :options="$breeds" searchable select-all x-model="filters.breeds" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => [],
    'options' => [],
    'placeholder' => 'Pilih satu atau lebih',
    'searchable' => false,
    'max' => null,
    'selectAll' => false,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'disabled' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? ($errors->first($name) ?: $errors->first($name.'.*')) : null;
    $selected = array_values((array) old($name, $value));
    $normalized = collect(array_is_list($options) && isset($options[0]) && is_array($options[0])
        ? $options
        : collect($options)->map(fn ($option, $key) => is_array($option) ? ['value' => $key, ...$option] : ['value' => $key, 'label' => $option])->values()->all())
        ->map(fn ($option) => ['value' => $option['value'], 'label' => (string) $option['label'], 'description' => $option['description'] ?? null, 'disabled' => (bool) ($option['disabled'] ?? false)])
        ->values()->all();
    $describedBy = trim(($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="multi-select"
    x-data="uiMultiSelect({ value: @js($selected), options: @js($normalized), searchable: @js((bool) $searchable), max: @js($max), disabled: @js((bool) $disabled) })"
    x-modelable="value" @keydown.escape="onEscape($event)" @focusout="onFocusOut($event)"
    {{ $attributes->class(['relative min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <div x-ref="anchor" class="flex min-w-0 flex-col gap-2">
            <button type="button" id="{{ $id }}" x-ref="trigger" role="combobox" aria-haspopup="listbox"
                :aria-expanded="open.toString()" :aria-controls="listId" :aria-activedescendant="activeId"
                @if ($label) aria-labelledby="{{ $id }}-label {{ $id }}" @endif
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
                @disabled($disabled) :disabled="disabled" @click="toggle()" @keydown="onKeydown($event)"
                class="group flex min-h-12 w-full min-w-0 items-center gap-3 rounded-control bg-white py-2.5 pr-3 pl-4 text-left text-base shadow-sm ring-1 ring-inset ring-cream-300 transition hover:ring-brand-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 aria-expanded:ring-2 aria-expanded:ring-brand-600 aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600 disabled:bg-cream-100">
                <span class="min-w-0 flex-1 truncate" :class="value.length ? 'font-semibold text-ink' : 'text-ink-soft'" x-text="summary || @js($placeholder)">{{ $placeholder }}</span>
                <span x-show="value.length" x-cloak class="nums grid min-w-7 place-items-center rounded-full bg-brand-800 px-2 text-sm font-bold text-white" x-text="value.length"></span>
                <x-ui.icon name="chevron-down" class="size-5 shrink-0 text-ink-muted transition group-aria-expanded:rotate-180" />
            </button>
            <ul x-show="value.length" x-cloak class="flex flex-wrap gap-2" aria-label="Pilihan terpilih">
                <template x-for="option in selectedOptions" :key="String(option.value)">
                    <li class="inline-flex max-w-full items-center gap-1 rounded-full bg-brand-50 py-1 pr-1 pl-3 text-sm font-semibold text-brand-800 ring-1 ring-inset ring-brand-200">
                        <span class="truncate" x-text="option.label"></span>
                        <button type="button" @click="remove(option.value)" class="grid size-9 shrink-0 place-items-center rounded-full hover:bg-brand-100" :aria-label="`Hapus ${option.label}`">
                            <x-ui.icon name="x" class="size-4" />
                        </button>
                    </li>
                </template>
            </ul>
        </div>
        @if ($name)
            <template x-for="item in value" :key="String(item)">
                <input type="hidden" name="{{ $name }}[]" :value="item">
            </template>
            @foreach ($selected as $item)
                <input type="hidden" name="{{ $name }}[]" value="{{ $item }}" x-init="$el.remove()">
            @endforeach
        @endif
    </x-form.field>

    <x-form.popover :title="$label ?? $placeholder">
        @if ($searchable)
            <div class="border-b border-line p-3">
                <label for="{{ $id }}-filter" class="sr-only">Saring pilihan</label>
                <div class="relative flex items-center">
                    <x-ui.icon name="search" class="pointer-events-none absolute left-4 size-5 text-ink-soft" />
                    <input id="{{ $id }}-filter" x-ref="filter" type="text" autocomplete="off" x-model="query" @keydown="onKeydown($event)" @input="active = 0" @mousedown.stop
                        placeholder="Saring…" :aria-controls="listId" :aria-activedescendant="activeId"
                        class="min-h-12 w-full rounded-control border-0 bg-cream-50 py-3 pr-4 pl-11 text-base text-ink ring-1 ring-inset ring-cream-300 placeholder:text-ink-soft focus:ring-2 focus:ring-brand-600 focus:outline-none">
                </div>
            </div>
        @endif
        @if ($selectAll)
            <div class="flex items-center justify-between gap-2 border-b border-line px-3 py-1.5">
                <button type="button" @click="selectAll()" class="min-h-11 rounded-lg px-3 font-semibold text-brand-800 hover:bg-brand-50">Pilih semua</button>
                <button type="button" @click="clearAll()" x-show="value.length" class="min-h-11 rounded-lg px-3 font-semibold text-ink-muted hover:bg-cream-100">Kosongkan</button>
            </div>
        @endif
        <ul :id="listId" role="listbox" aria-multiselectable="true" tabindex="-1" @if ($label) aria-labelledby="{{ $id }}-label" @endif class="scroll-area flex min-h-0 flex-col gap-0.5 p-1.5">
            <template x-for="(option, index) in items" :key="String(option.value)">
                <li :id="`${listId}-${index}`" role="option" :aria-selected="isSelected(option).toString()"
                    :aria-disabled="option.disabled || (atMax && !isSelected(option)) ? 'true' : null"
                    :data-active="(active === index).toString()" @click="toggleOption(option)" @mousemove="active = index"
                    class="group flex min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-base text-ink select-none data-[active=true]:bg-brand-50 aria-disabled:cursor-not-allowed aria-disabled:opacity-50">
                    <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white ring-2 ring-cream-400 transition group-aria-selected:bg-brand-700 group-aria-selected:ring-brand-700" aria-hidden="true">
                        <x-ui.icon name="check" class="size-4 text-white" stroke-width="3" />
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="break-words" x-text="option.label"></span>
                        <span x-show="option.description" class="text-sm text-ink-muted" x-text="option.description"></span>
                    </span>
                </li>
            </template>
            <li x-show="items.length === 0" class="px-3 py-4 text-ink-muted" role="presentation">Tidak ada yang cocok.</li>
        </ul>
        <div class="border-t border-line p-3 sm:hidden">
            <x-ui.button block @click="closePanel(true)"><span x-text="value.length ? `Selesai (${value.length} dipilih)` : 'Selesai'">Selesai</span></x-ui.button>
        </div>
    </x-form.popover>
</div>
</div>
