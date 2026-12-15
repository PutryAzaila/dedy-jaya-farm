{{--
    Text-like input with label/hint/error (48px+ tall).

    @props
      name        string
      label       string|null
      type        string (default text)
      id          string|null (default = name)
      value       mixed  (falls back to old($name))
      hint, error, alpineError, required, optional – see <x-form.field>
      icon        string|null  leading icon
      prefix      string|null  leading text (e.g. "Rp")
      suffix      string|null  trailing text (e.g. "kg")
    Any other attribute (x-model, inputmode, placeholder, autocomplete, step…) goes to the <input>.
    Usage: <x-form.input name="weight_kg" label="Bobot" type="number" step="0.1" suffix="kg" required x-model="form.weight_kg" alpine-error="errors.weight_kg" />
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'icon' => null,
    'prefix' => null,
    'suffix' => null,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null;
    $describedBy = trim(($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
    $control = 'w-full min-h-12 rounded-control border-0 bg-white py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none disabled:bg-cream-100 disabled:text-ink-soft aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600';
@endphp

<x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
    <div class="relative flex items-center">
        @if ($icon)
            <x-ui.icon :name="$icon" class="pointer-events-none absolute left-4 size-5 text-ink-soft" />
        @elseif ($prefix)
            <span class="pointer-events-none absolute left-4 font-semibold text-ink-muted">{{ $prefix }}</span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
            {{ $attributes->class([$control, 'pl-11' => $icon || $prefix, 'pl-4' => ! $icon && ! $prefix, 'pr-14' => $suffix, 'pr-4' => ! $suffix]) }}>
        @if ($suffix)
            <span class="pointer-events-none absolute right-4 font-semibold text-ink-muted">{{ $suffix }}</span>
        @endif
    </div>
    {{ $slot }}
</x-form.field>
