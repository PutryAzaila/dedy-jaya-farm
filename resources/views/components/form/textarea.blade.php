{{--
    Textarea.

    @props name, label, id, value, rows (default 4), hint, error, alpineError, required, optional
    Usage: <x-form.textarea name="note" label="Catatan" optional x-model="form.note" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first($name) : null;
@endphp

<x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($required) required @endif
        @if ($hint || $error || $alpineError) aria-describedby="{{ trim(($hint ? $id.'-hint ' : '').(($error || $alpineError) ? $id.'-error' : '')) }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class(['w-full rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600']) }}>{{ old($name, $value) }}</textarea>
</x-form.field>
