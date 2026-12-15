{{--
    Rupiah input with thousand separators and live "terbilang". Submits raw integer via hidden input `name`.

    @props
      name, label, id, value (int|null), hint, error, alpineError, required, optional
      model  string|null  Alpine path to keep in sync with the raw integer, e.g. "form.price_min"
    Usage: <x-form.rupiah name="price_min" label="Harga terendah" :value="$animal->price_min" model="form.price_min" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'model' => null,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first($name) : null;
    $initial = old($name, $value);
@endphp

<div class="min-w-0" x-data="rupiahInput({ value: @js($initial) })"
    @if ($model) x-init="$watch('raw', (v) => { {{ $model }} = v }); if ({{ $model }} != null) { set({{ $model }}) }" @endif>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <div class="relative flex items-center">
            <span class="pointer-events-none absolute left-4 font-semibold text-ink-muted">Rp</span>
            <input id="{{ $id }}" type="text" x-bind="field" value="{{ is_numeric($initial) ? number_format((float) $initial, 0, ',', '.') : '' }}"
                placeholder="{{ $attributes->get('placeholder', 'Ketik angka') }}" @if ($required) required @endif @if ($error) aria-invalid="true" @endif
                aria-describedby="{{ $id }}-words"
                {{ $attributes->except('placeholder')->class(['nums w-full min-h-12 rounded-control border-0 bg-white py-3 pr-4 pl-12 text-lg font-semibold text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600']) }}>
            <input type="hidden" name="{{ $name }}" :value="raw ?? ''" value="{{ $initial }}">
        </div>
        <p id="{{ $id }}-words" class="min-h-5 text-sm font-medium text-brand-700" aria-live="polite" x-text="words"></p>
    </x-form.field>
</div>
