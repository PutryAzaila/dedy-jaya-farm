{{--
    Big tappable radio cards (e.g. species, gender, health category).

    @props
      name     string
      label    string|null  legend
      options  array  [value => 'Label'] or [value => ['label' => .., 'description' => .., 'icon' => ..]]
      value    mixed  checked value (falls back to old())
      columns  int    columns from sm breakpoint (default 2)
      hint, error, alpineError, required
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
])

@php
    $error ??= isset($errors) ? $errors->first($name) : null;
    $checked = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $gridCols = [1 => 'sm:grid-cols-1', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-4'][$columns] ?? 'sm:grid-cols-2';
    $baseId = str_replace(['[', ']', '.'], ['-', '', '-'], $name);
@endphp

<fieldset class="flex flex-col gap-2">
    @if ($label)
        <legend class="mb-1.5 flex items-baseline gap-2 font-semibold text-brand-900">
            {{ $label }} @if ($required)<span class="text-sm font-medium text-danger-600">wajib</span>@endif
        </legend>
    @endif
    <div class="grid grid-cols-1 gap-3 {{ $gridCols }}">
        @foreach ($options as $optionValue => $option)
            @php
                $option = is_array($option) ? $option : ['label' => $option];
                $optionId = $baseId.'-'.\Illuminate\Support\Str::slug((string) $optionValue);
            @endphp
            <label for="{{ $optionId }}"
                class="relative flex min-h-14 cursor-pointer items-center gap-3 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition hover:ring-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
                <input type="radio" id="{{ $optionId }}" name="{{ $name }}" value="{{ $optionValue }}" class="peer sr-only"
                    @checked($checked !== '' && $checked === (string) $optionValue) @if ($required) required @endif {{ $attributes }}>
                @isset($option['icon'])
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-cream-100 text-brand-800 peer-checked:bg-brand-800 peer-checked:text-white">
                        <x-icon :name="$option['icon']" class="size-6" />
                    </span>
                @endisset
                <span class="flex flex-1 flex-col">
                    <span class="font-semibold text-brand-900">{{ $option['label'] }}</span>
                    @isset($option['description'])
                        <span class="text-sm text-ink-muted">{{ $option['description'] }}</span>
                    @endisset
                </span>
                <span class="grid size-6 shrink-0 place-items-center rounded-full ring-2 ring-cream-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700" aria-hidden="true">
                    <x-icon name="check" class="size-4 text-white" />
                </span>
            </label>
        @endforeach
    </div>
    @if ($hint)
        <p class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="flex items-center gap-1.5 text-sm font-semibold text-danger-700" role="alert"><x-icon name="alert" class="size-4" />{{ $error }}</p>
    @elseif ($alpineError)
        <p class="flex items-center gap-1.5 text-sm font-semibold text-danger-700" role="alert" x-show="{{ $alpineError }}" x-cloak>
            <x-icon name="alert" class="size-4" /><span x-text="{{ $alpineError }}"></span>
        </p>
    @endif
</fieldset>
