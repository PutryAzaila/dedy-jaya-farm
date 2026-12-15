{{--
    Password input with show/hide toggle.

    @props name, label, id, hint, error, alpineError, required, autocomplete (default current-password)
    Usage: <x-form.password name="password" label="Kata sandi" required />
--}}
@props([
    'name' => 'password',
    'label' => 'Kata sandi',
    'id' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'autocomplete' => 'current-password',
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first($name) : null;
@endphp

<div x-data="{ visible: false }" class="min-w-0">
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required">
        <div class="relative flex items-center">
            <input id="{{ $id }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" autocomplete="{{ $autocomplete }}"
                @if ($required) required @endif @if ($error) aria-invalid="true" @endif
                {{ $attributes->class(['w-full min-h-12 rounded-control border-0 bg-white py-3 pr-28 pl-4 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600']) }}>
            <button type="button" class="absolute inset-y-0 right-0 flex min-w-12 items-center justify-center gap-1.5 rounded-r-control px-3 text-sm font-semibold text-brand-800 hover:bg-brand-50"
                @click="visible = !visible" :aria-pressed="visible.toString()" aria-controls="{{ $id }}">
                <x-ui.icon name="eye" class="size-5" x-show="!visible" />
                <x-ui.icon name="eye-off" class="size-5" x-show="visible" x-cloak />
                <span x-text="visible ? 'Sembunyikan' : 'Lihat'">Lihat</span>
            </button>
        </div>
    </x-form.field>
</div>
