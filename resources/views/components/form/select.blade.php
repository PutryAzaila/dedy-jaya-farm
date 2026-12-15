{{--
    Native select (big, accessible).

    @props
      name, label, id, value, hint, error, alpineError, required, optional
      options      array  [value => label] or list of ['value' => .., 'label' => ..]
      placeholder  string|null  first empty option ("Pilih …")
    Usage: <x-form.select name="species" label="Jenis" :options="['cow' => 'Sapi', 'goat' => 'Kambing']" placeholder="Pilih jenis" x-model="form.species" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'options' => [],
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first($name) : null;
    $selected = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $normalized = array_is_list($options) && isset($options[0]) && is_array($options[0])
        ? collect($options)->mapWithKeys(fn ($option) => [$option['value'] => $option['label']])->all()
        : $options;
@endphp

<x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
    <div class="relative">
        <select id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif
            @if ($hint || $error || $alpineError) aria-describedby="{{ trim(($hint ? $id.'-hint ' : '').(($error || $alpineError) ? $id.'-error' : '')) }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->class(['w-full min-h-12 appearance-none rounded-control border-0 bg-white py-3 pr-12 pl-4 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600']) }}>
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($normalized as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($selected !== '' && $selected === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>
        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-4 size-5 -translate-y-1/2 text-ink-soft" />
    </div>
</x-form.field>
