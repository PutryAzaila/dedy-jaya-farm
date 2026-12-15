{{--
    Custom checkbox: the real <input type="checkbox"> is visually hidden (keeps native semantics, keyboard and forms);
    a 24px box with a check mark is drawn instead. The whole row is the tap target (≥ 48px).

    @props
      name         string|null
      label        string  (or use the default slot for rich labels)
      description  string|null
      value        string  submitted value (default "1")
      checked      bool
      id           string|null
      card         bool  bordered card row (for lists of choices like roles/permissions)
      hidden       bool  also send name=0 when unchecked (boolean fields)
      error        string|null
    Extra attributes (x-model, @change, :checked, :disabled…) go to the <input>.
    Usage:
      <x-form.checkbox name="remember" label="Ingat saya di HP ini" :checked="true" />
      <x-form.checkbox name="permissions[]" value="dashboard:animals:view" label="Lihat ternak" card x-model="form.permissions" />
--}}
@props([
    'name' => null,
    'label' => null,
    'description' => null,
    'value' => '1',
    'checked' => false,
    'id' => null,
    'card' => false,
    'hidden' => false,
    'error' => null,
])

@php
    $id ??= $name ? str_replace(['[', ']', '.'], ['-', '', '-'], $name).(str_ends_with($name, '[]') ? '-'.\Illuminate\Support\Str::slug((string) $value) : '') : 'cb-'.\Illuminate\Support\Str::random(6);
    $oldValue = $name ? old(rtrim($name, '[]')) : null;
    $isChecked = $oldValue !== null ? (is_array($oldValue) ? in_array((string) $value, array_map('strval', $oldValue), true) : (bool) $oldValue) : (bool) $checked;
@endphp

<div class="flex min-w-0 flex-col gap-1">
    <label for="{{ $id }}" @class([
        'group relative flex min-h-12 min-w-0 cursor-pointer items-center gap-3 select-none has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-55',
        'rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition hover:ring-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700 has-[:focus-visible]:shadow-[var(--shadow-focus)]' => $card,
        'rounded-xl py-1' => ! $card,
    ])>
        @if ($hidden && $name)
            <input type="hidden" name="{{ $name }}" value="0">
        @endif
        <input type="checkbox" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" class="peer sr-only" @checked($isChecked)
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes }}>
        <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white ring-2 ring-inset ring-cream-400 transition group-hover:ring-brand-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700 peer-focus-visible:shadow-[var(--shadow-focus)] peer-aria-[invalid=true]:ring-danger-600 [&>svg]:scale-50 [&>svg]:opacity-0 peer-checked:[&>svg]:scale-100 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
            <x-ui.icon name="check" class="size-4 text-white transition" stroke-width="3" />
        </span>
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="font-semibold break-words text-brand-900">{{ $label ?? $slot }}</span>
            @if ($description)
                <span class="text-sm text-ink-muted">{{ $description }}</span>
            @endif
        </span>
    </label>
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert"><x-ui.icon name="alert" class="mt-0.5 size-4" />{{ $error }}</p>
    @endif
</div>
