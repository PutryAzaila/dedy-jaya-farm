{{--
    Segmented control: a row of radio buttons drawn as one pill group (native radios stay in the DOM, visually hidden,
    so arrow keys, forms and screen readers work). Use for 2–5 short, mutually exclusive choices
    (species scope, status filter, Otomatis/Ya/Tidak, BCS 1–5, print layout).
    Segments share the width equally (three fit a 360px phone; narrow segments hide their icon); with many/long labels
    they wrap to a grid instead of overflowing.

    @props
      name     string
      label    string|null  legend (visually hidden when `hideLabel`)
      hideLabel bool
      options  array  [value => 'Label'] or [value => ['label' => .., 'icon' => .., 'count' => .., 'description' => ..]]
      value    mixed  checked value (falls back to old())
      size     sm|md|lg  (sm = 44px for dense filter bars, md = 48px, lg = 56px)
      columns  int|null  force a grid with N columns (e.g. 3 on phones for many options)
      hint, error, alpineError, required, optional
    Extra attributes (x-model, @change…) go to every radio input.
    Usage: <x-form.segmented name="species" label="Jenis" hide-label :options="['' => 'Semua', 'cow' => 'Sapi', 'goat' => 'Kambing']" x-model="filters.species" />
--}}
@props([
    'name',
    'label' => null,
    'hideLabel' => false,
    'options' => [],
    'value' => null,
    'size' => 'md',
    'columns' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
])

@php
    $error ??= isset($errors) ? $errors->first($name) : null;
    $checked = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $baseId = str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $heights = ['sm' => 'min-h-11 text-sm', 'md' => 'min-h-12 text-base', 'lg' => 'min-h-14 text-lg'];
    $grid = $columns
        ? ['grid', [1 => 'grid-cols-1', 2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-5'][$columns] ?? 'grid-cols-3']
        : ['grid', 'grid-cols-[repeat(auto-fit,minmax(min(100%,6rem),1fr))]'];
@endphp

<fieldset {{ $attributes->only('class')->class(['flex min-w-0 flex-col gap-1.5']) }}>
    @if ($label)
        <legend @class(['mb-1.5 flex flex-wrap items-baseline gap-x-2 font-semibold text-brand-900', 'sr-only' => $hideLabel])>
            {{ $label }}
            @if ($optional && ! $required)<span class="text-sm font-normal text-ink-soft">(boleh kosong)</span>@endif
        </legend>
    @endif
    <div @class([...$grid, 'gap-1 rounded-control bg-cream-200 p-1'])>
        @foreach ($options as $optionValue => $option)
            @php
                $option = is_array($option) ? $option : ['label' => $option];
                $optionId = $baseId.'-'.(\Illuminate\Support\Str::slug((string) $optionValue) ?: 'semua');
            @endphp
            <label for="{{ $optionId }}"
                class="@container relative flex min-w-0 cursor-pointer items-center justify-center gap-2 rounded-[calc(var(--radius-control)-0.25rem)] px-3 py-2 text-center font-semibold text-ink-muted transition select-none hover:text-brand-900 has-[:checked]:bg-white has-[:checked]:text-brand-900 has-[:checked]:shadow-sm has-[:focus-visible]:shadow-[var(--shadow-focus)] has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50 {{ $heights[$size] ?? $heights['md'] }}">
                <input type="radio" id="{{ $optionId }}" name="{{ $name }}" value="{{ $optionValue }}" class="sr-only"
                    @checked($checked === (string) $optionValue) @if ($required) required @endif
                    @if ($error) aria-invalid="true" @endif {{ $attributes->except('class') }}>
                @isset($option['icon'])
                    {{-- Narrow segments (three on a 360px phone) drop the icon so the label never breaks mid-word. --}}
                    <x-ui.icon :name="$option['icon']" class="size-5 shrink-0 @max-[6.5rem]:hidden" />
                @endisset
                <span class="flex min-w-0 flex-col leading-tight">
                    <span class="break-words">{{ $option['label'] }}</span>
                    @isset($option['description'])
                        <span class="text-xs font-medium text-ink-muted">{{ $option['description'] }}</span>
                    @endisset
                </span>
                @if (isset($option['count']) && $option['count'] !== null)
                    <span class="nums rounded-full bg-cream-100 px-2 text-sm font-bold text-ink-muted">{{ $option['count'] }}</span>
                @endif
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
