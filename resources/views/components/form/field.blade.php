{{--
    Field wrapper: label + control slot + hint + error (server and/or Alpine).

    @props
      label       string|null
      for         string|null  id of the control
      hint        string|null
      error       string|null  server error message (other form components pass $errors->first($name))
      alpineError string|null  Alpine expression holding the client error, e.g. "errors.price"
      required    bool  no visible marker (the control gets the required attribute); mark the exceptions with `optional`
      optional    bool  shows "(boleh kosong)"
    Usage: <x-form.field label="Catatan" for="note" hint="…"><textarea id="note" …></textarea></x-form.field>
--}}
@props(['label' => null, 'for' => null, 'hint' => null, 'error' => null, 'alpineError' => null, 'required' => false, 'optional' => false])

<div {{ $attributes->class(['flex flex-col gap-1.5']) }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" id="{{ $for }}-label" @endif class="flex flex-wrap items-baseline gap-x-2 font-semibold text-brand-900">
            {{ $label }}
            @if ($optional && ! $required)
                <span class="text-sm font-normal text-ink-soft">(boleh kosong)</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p @if ($for) id="{{ $for }}-hint" @endif class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif

    @if ($error)
        <p @if ($for) id="{{ $for }}-error" @endif class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert">
            <x-ui.icon name="alert" class="mt-0.5 size-4" />{{ $error }}
        </p>
    @elseif ($alpineError)
        <p @if ($for) id="{{ $for }}-error" @endif class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert"
            x-show="{{ $alpineError }}" x-cloak>
            <x-ui.icon name="alert" class="mt-0.5 size-4" /><span x-text="{{ $alpineError }}"></span>
        </p>
    @endif
</div>
