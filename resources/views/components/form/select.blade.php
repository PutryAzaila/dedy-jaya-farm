{{--
    Custom select (APG select-only combobox + listbox). Bottom sheet on phones, dropdown on larger screens.
    Keyboard: ↓/↑/Home/End/PageUp/PageDown move, Enter/Space choose, Esc close, type letters to jump.
    Submits via a hidden input `name`; works with Alpine x-model on the component (x-modelable).

    @props
      name, label, id, value, hint, error, alpineError, required, optional, disabled
      options      array  [value => label] | [value => ['label' => .., 'description' => .., 'icon' => .., 'disabled' => bool]]
                          | list of ['value' => .., 'label' => .., 'description' => ..]
      placeholder  string  text shown when nothing is chosen (default "Pilih…")
      size         md|lg  (lg = 56px trigger for primary filters)
    Events: change {value, option}
    Usage: <x-form.select name="sort" label="Urutkan" :options="['newest' => 'Terbaru', 'price_asc' => 'Harga termurah']" x-model="filters.sort" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'options' => [],
    'placeholder' => 'Pilih…',
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'disabled' => false,
    'size' => 'md',
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null;
    $selected = old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $normalized = collect(array_is_list($options) && isset($options[0]) && is_array($options[0])
        ? $options
        : collect($options)->map(fn ($option, $key) => is_array($option) ? ['value' => $key, ...$option] : ['value' => $key, 'label' => $option])->values()->all())
        ->map(fn ($option) => ['value' => $option['value'], 'label' => (string) $option['label'], 'description' => $option['description'] ?? null, 'icon' => $option['icon'] ?? null, 'disabled' => (bool) ($option['disabled'] ?? false)])
        ->values()->all();
    $selectedLabel = collect($normalized)->first(fn ($option) => $selected !== null && (string) $option['value'] === (string) $selected)['label'] ?? null;
    $describedBy = trim(($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="select" x-data="uiSelect({ value: @js($selected), options: @js($normalized), placeholder: @js($placeholder), disabled: @js((bool) $disabled) })"
    x-modelable="value" @keydown.escape="onEscape($event)" @focusout="onFocusOut($event)"
    {{ $attributes->class(['relative min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <button type="button" id="{{ $id }}" x-ref="trigger" role="combobox" aria-haspopup="listbox"
            :aria-expanded="open.toString()" :aria-controls="listId" :aria-activedescendant="activeId"
            @if ($label) aria-labelledby="{{ $id }}-label {{ $id }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($required) aria-required="true" @endif
            @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
            @disabled($disabled) :disabled="disabled"
            @click="toggle()" @keydown="onKeydown($event)"
            @class([
                'group flex w-full min-w-0 items-center gap-3 rounded-control bg-white pr-3 pl-4 text-left text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition',
                'hover:ring-brand-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 aria-expanded:ring-2 aria-expanded:ring-brand-600',
                'aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600 disabled:cursor-not-allowed disabled:bg-cream-100 disabled:text-ink-muted',
                'min-h-12 py-2.5' => $size !== 'lg',
                'min-h-14 py-3 text-lg' => $size === 'lg',
            ])>
            <span class="min-w-0 flex-1 truncate" :class="selected ? 'text-ink' : 'text-ink-soft'"
                x-text="display || placeholder">{{ $selectedLabel ?? $placeholder }}</span>
            <x-ui.icon name="chevron-down" class="size-5 shrink-0 text-ink-muted transition group-aria-expanded:rotate-180" />
        </button>
        @if ($name)
            <input type="hidden" name="{{ $name }}" :value="value ?? ''" value="{{ $selected }}">
        @endif
    </x-form.field>

    <x-form.popover :title="$label ?? $placeholder">
        <ul :id="listId" role="listbox" tabindex="-1" @if ($label) aria-labelledby="{{ $id }}-label" @endif class="scroll-area flex min-h-0 flex-col gap-0.5 p-1.5">
            <template x-for="(option, index) in options" :key="String(option.value)">
                <li :id="`${listId}-${index}`" role="option" :aria-selected="isSelected(option).toString()" :aria-disabled="option.disabled ? 'true' : null"
                    :data-active="(active === index).toString()" @click="choose(option)" @mousemove="option.disabled || (active = index)"
                    class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-base text-ink select-none data-[active=true]:bg-brand-50 aria-selected:font-semibold aria-selected:text-brand-900 aria-disabled:cursor-not-allowed aria-disabled:opacity-50">
                    <template x-if="option.icon">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-cream-100 text-brand-800" x-html="$refs['icon-' + option.icon]?.innerHTML ?? ''"></span>
                    </template>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="break-words" x-text="option.label"></span>
                        <span x-show="option.description" class="text-sm font-normal text-ink-muted" x-text="option.description"></span>
                    </span>
                    <x-ui.icon name="check" class="size-5 shrink-0 text-brand-700" x-show="isSelected(option)" />
                </li>
            </template>
            <li x-show="options.length === 0" class="px-3 py-4 text-ink-muted" role="presentation">Belum ada pilihan.</li>
        </ul>
    </x-form.popover>

    @php $icons = collect($normalized)->pluck('icon')->filter()->unique(); @endphp
    @foreach ($icons as $icon)
        <template x-ref="icon-{{ $icon }}"><x-ui.icon :name="$icon" class="size-5" /></template>
    @endforeach
</div>
</div>
