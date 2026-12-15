{{--
    Big tappable radio cards (e.g. species, gender, health category).

    @props
      name     string
      label    string|null  legend
      options  array  [value => 'Label'] or [value => ['label' => .., 'description' => .., 'icon' => ..]]
      value    mixed  checked value (falls back to old())
      columns  int    columns from sm breakpoint (default 2)
      hint, error, alpineError, required, optional
    Extra attributes (e.g. x-model="form.species") are applied to every radio input.
    Usage: <x-form.radio-cards name="species" label="Jenis ternak" :options="['cow' => ['label' => 'Sapi', 'icon' => 'cow'], 'goat' => ['label' => 'Kambing', 'icon' => 'goat']]" x-model="form.species" />
--}}
@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'columns' => 2,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
])

@php
    $error ??= isset($errors) ? $errors->first($name) : null;
    $checked = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $gridCols = [1 => 'sm:grid-cols-1', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-4'][$columns] ?? 'sm:grid-cols-2';
    $baseId = str_replace(['[', ']', '.'], ['-', '', '-'], $name);
@endphp

<fieldset class="flex min-w-0 flex-col gap-2">
    @if ($label)
        <legend class="mb-1.5 flex flex-wrap items-baseline gap-x-2 font-semibold text-brand-900">
            {{ $label }} @if ($optional && ! $required)<span class="text-sm font-normal text-ink-soft">(boleh kosong)</span>@endif
        </legend>
    @endif
    <div class="grid grid-cols-1 gap-3 {{ $gridCols }}">
        @foreach ($options as $optionValue => $option)
            @php
                $option = is_array($option) ? $option : ['label' => $option];
                $optionId = $baseId.'-'.\Illuminate\Support\Str::slug((string) $optionValue);
            @endphp
            <label for="{{ $optionId }}"
                class="relative flex min-h-14 min-w-0 cursor-pointer items-center gap-3 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition select-none hover:ring-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700 has-[:focus-visible]:shadow-[var(--shadow-focus)] has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-55">
                <input type="radio" id="{{ $optionId }}" name="{{ $name }}" value="{{ $optionValue }}" class="peer sr-only"
                    @checked($checked !== '' && $checked === (string) $optionValue) @if ($required) required @endif {{ $attributes }}>
                @isset($option['icon'])
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-cream-100 text-brand-800 peer-checked:bg-brand-800 peer-checked:text-white">
                        <x-ui.icon :name="$option['icon']" class="size-6" />
                    </span>
                @endisset
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="font-semibold break-words text-brand-900">{{ $option['label'] }}</span>
                    @isset($option['description'])
                        <span class="text-sm text-ink-muted">{{ $option['description'] }}</span>
                    @endisset
                </span>
                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-white ring-2 ring-inset ring-cream-400 transition peer-checked:bg-brand-700 peer-checked:ring-brand-700 [&>svg]:opacity-0 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
                    <x-ui.icon name="check" class="size-4 text-white" stroke-width="3" />
                </span>
            </label>
        @endforeach
    </div>
    @if ($hint)
        <p class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="flex items-center gap-1.5 text-sm font-semibold text-danger-700" role="alert"><x-ui.icon name="alert" class="size-4" />{{ $error }}</p>
    @elseif ($alpineError)
        <p class="flex items-center gap-1.5 text-sm font-semibold text-danger-700" role="alert" x-show="{{ $alpineError }}" x-cloak>
            <x-ui.icon name="alert" class="size-4" /><span x-text="{{ $alpineError }}"></span>
        </p>
    @endif
</fieldset>
