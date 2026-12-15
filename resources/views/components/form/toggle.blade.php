{{--
    On/off switch (checkbox with role="switch"). The whole row is the tap target (≥ 56px). A hidden "0" input is sent when unchecked.

    @props
      name         string
      label        string
      description  string|null
      checked      bool
      id           string|null
      compact      bool  no card around the row (inside lists/sheets that already have a surface)
      disabled     bool
    Extra attributes (x-model, @change…) go to the checkbox.
    Usage: <x-form.toggle name="is_published" label="Tampilkan di website" description="Pembeli bisa melihat ternak ini." :checked="true" />
--}}
@props(['name', 'label', 'description' => null, 'checked' => false, 'id' => null, 'compact' => false, 'disabled' => false])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $isChecked = (bool) old($name, $checked);
@endphp

<label for="{{ $id }}" @class([
    'group flex min-h-14 min-w-0 cursor-pointer items-center justify-between gap-4 select-none has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-55',
    'rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition hover:ring-brand-300 has-[:focus-visible]:shadow-[var(--shadow-focus)]' => ! $compact,
    'rounded-xl py-2' => $compact,
])>
    <span class="flex min-w-0 flex-col">
        <span class="font-semibold break-words text-brand-900">{{ $label }}</span>
        @if ($description)
            <span id="{{ $id }}-description" class="text-sm text-ink-muted">{{ $description }}</span>
        @endif
    </span>
    <input type="hidden" name="{{ $name }}" value="0" @disabled($disabled)>
    <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" class="peer sr-only" @checked($isChecked) @disabled($disabled)
        @if ($description) aria-describedby="{{ $id }}-description" @endif {{ $attributes }}>
    <span class="relative inline-flex h-8 w-14 shrink-0 items-center rounded-full bg-ink-soft/70 p-1 transition peer-checked:bg-brand-700 peer-focus-visible:shadow-[var(--shadow-focus)] peer-checked:[&>span]:translate-x-6" aria-hidden="true">
        <span class="grid size-6 place-items-center rounded-full bg-white shadow transition motion-reduce:transition-none"></span>
    </span>
</label>
