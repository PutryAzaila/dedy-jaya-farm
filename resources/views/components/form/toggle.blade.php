{{--
    On/off switch (checkbox with role="switch"). A hidden "0" input is sent when unchecked.

    @props
      name         string
      label        string
      description  string|null
      checked      bool
      id           string|null
    Extra attributes (x-model…) go to the checkbox.
    Usage: <x-form.toggle name="is_published" label="Tampilkan di website" description="Pembeli bisa melihat ternak ini." :checked="true" />
--}}
@props(['name', 'label', 'description' => null, 'checked' => false, 'id' => null])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $isChecked = (bool) old($name, $checked);
@endphp

<label for="{{ $id }}" class="flex min-h-14 cursor-pointer items-center justify-between gap-4 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
    <span class="flex flex-col">
        <span class="font-semibold text-brand-900">{{ $label }}</span>
        @if ($description)
            <span class="text-sm text-ink-muted">{{ $description }}</span>
        @endif
    </span>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" class="peer sr-only" @checked($isChecked) {{ $attributes }}>
    <span class="relative h-8 w-14 shrink-0 rounded-full bg-cream-300 transition peer-checked:bg-brand-700 after:absolute after:top-1 after:left-1 after:size-6 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-6" aria-hidden="true"></span>
</label>
