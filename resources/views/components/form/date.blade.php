{{--
    Date input (defaults to today) with quick "Hari ini" / "Kemarin" buttons and a readable long date.

    @props
      name, label, id, hint, error, alpineError, required, optional
      value   string|null  'YYYY-MM-DD' (default today)
      max     string|null  'today' or 'YYYY-MM-DD' (e.g. weighing date cannot be in the future)
      min     string|null  'today' or 'YYYY-MM-DD' (e.g. schedule date)
      quick   bool  show quick buttons (default true)
      model   string|null  Alpine path to sync, e.g. "form.weighed_at"
    Usage: <x-form.date name="weighed_at" label="Tanggal timbang" max="today" model="form.weighed_at" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'max' => null,
    'min' => null,
    'quick' => true,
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
    $initial = old($name, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
@endphp

<div x-data="dateInput({ value: @js($initial), max: @js($max), min: @js($min) })"
    @if ($model) x-init="if ({{ $model }}) { value = {{ $model }} } else { {{ $model }} = value }; $watch('value', (v) => { {{ $model }} = v })" @endif>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <div class="flex flex-wrap items-center gap-2">
            <input id="{{ $id }}" name="{{ $name }}" type="date" x-model="value" :max="maxDate" :min="minDate"
                value="{{ $initial ?? now()->format('Y-m-d') }}" @if ($required) required @endif @if ($error) aria-invalid="true" @endif
                {{ $attributes->class(['nums min-h-12 flex-1 rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600']) }}>
            @if ($quick)
                <div class="flex gap-2">
                    <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50" :class="isToday && 'bg-brand-50 ring-brand-300'" @click="today()">Hari ini</button>
                    <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50" @click="yesterday()">Kemarin</button>
                </div>
            @endif
        </div>
        <p class="text-sm text-ink-muted" x-text="label" x-cloak></p>
    </x-form.field>
</div>
