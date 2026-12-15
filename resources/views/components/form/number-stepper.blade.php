{{--
    Number stepper (APG spinbutton): big field with − / + buttons (48px), decimal comma, unit suffix,
    optional comparison with a previous value ("Naik 12 kg") and a warning for big jumps.
    Keyboard: ↑/↓ = step, PageUp/PageDown = 10 steps, Home/End = min/max. Submits a dot-decimal number via hidden `name`.

    @props
      name, label, id, value, hint, error, alpineError, required, optional, disabled, placeholder
      step         float  (default 1; weight usually 0.5)
      min, max     float|null  (default min 0)
      decimals     int    max decimals kept (default 1)
      unit         string|null  suffix, e.g. "kg", "ekor", "label"
      compare      float|null  previous value to show the change against (e.g. last weight)
      compareLabel string|null  e.g. "dari timbang 3 Des"
      warnPercent  float|null  show a warning when |change| > this percent of `compare`
      size         md|lg  (lg = 72px tall weight entry)
      chips        array  quick set buttons [value => 'Label'] (e.g. [4 => '4', 8 => '8'])
    Events: change {value}
    Usage:
      <x-form.number-stepper name="weight_kg" label="Berat" unit="kg" step="0.5" size="lg" :compare="$last" compare-label="dari timbang terakhir" warn-percent="15" x-model="form.weight_kg" />
      <x-form.number-stepper name="count" label="Jumlah label" :min="1" :max="50" :decimals="0" unit="label" :chips="[4 => '4', 8 => '8', 12 => '12', 16 => '16']" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'step' => 1,
    'min' => 0,
    'max' => null,
    'decimals' => 1,
    'unit' => null,
    'compare' => null,
    'compareLabel' => null,
    'warnPercent' => null,
    'size' => 'md',
    'chips' => [],
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'disabled' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null;
    $initial = old($name, $value);
    $initial = $initial === '' || $initial === null ? null : (float) $initial;
    $lg = $size === 'lg';
    $describedBy = trim("{$id}-change ".($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
    $config = [
        'value' => $initial,
        'step' => (float) $step,
        'min' => $min === null || $min === '' ? null : (float) $min,
        'max' => $max === null || $max === '' ? null : (float) $max,
        'decimals' => (int) $decimals,
        'compare' => $compare === null || $compare === '' ? null : (float) $compare,
        'unit' => (string) $unit,
        'warnPercent' => $warnPercent === null ? null : (float) $warnPercent,
    ];
    $display = $initial === null ? '' : rtrim(rtrim(number_format($initial, (int) $decimals, ',', ''), '0'), ',');
    $button = 'grid shrink-0 place-items-center rounded-control bg-white text-brand-800 shadow-sm ring-1 ring-inset ring-cream-300 transition hover:bg-brand-50 active:bg-brand-100 disabled:cursor-not-allowed disabled:opacity-40 '.($lg ? 'size-16 sm:size-[4.5rem]' : 'size-12');
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="number-stepper" x-data="uiNumberStepper(@js($config))" x-modelable="value" {{ $attributes->class(['min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <div class="flex min-w-0 items-stretch gap-2">
            <button type="button" class="{{ $button }}" @click="bump(-1)" :disabled="disabled || !canDecrease" tabindex="-1" @disabled($disabled)>
                <x-ui.icon name="minus" class="{{ $lg ? 'size-7' : 'size-5' }}" stroke-width="2.6" /><span class="sr-only">Kurangi {{ rtrim(rtrim(number_format((float) $step, 2, ',', ''), '0'), ',') }}{{ $unit ? ' '.$unit : '' }}</span>
            </button>
            <div class="relative min-w-0 flex-1">
                <input id="{{ $id }}" type="text" inputmode="decimal" autocomplete="off" role="spinbutton"
                    :aria-valuenow="value" aria-valuemin="{{ $config['min'] }}" @if ($config['max'] !== null) aria-valuemax="{{ $config['max'] }}" @endif
                    :aria-valuetext="value === null ? 'kosong' : `${text} {{ $unit }}`"
                    value="{{ $display }}" :value="text" @input="onInput($event)" @blur="onBlur()" @keydown="onKeydown($event)"
                    placeholder="{{ $placeholder ?? ($lg ? 'contoh 350' : '') }}"
                    aria-describedby="{{ $describedBy }}"
                    @if ($required) required aria-required="true" @endif
                    @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
                    @disabled($disabled)
                    @class([
                        'nums w-full min-w-0 rounded-control border-0 bg-white text-center font-bold text-brand-900 shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:font-normal placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600 disabled:bg-cream-100',
                        'h-16 text-[clamp(1.75rem,7vw,2.75rem)] sm:h-[4.5rem] placeholder:text-lg' => $lg,
                        'h-12 text-lg' => ! $lg,
                        'pr-12 pl-4' => $unit && ! $lg,
                        'pr-14 pl-6' => $unit && $lg,
                        'px-3' => ! $unit,
                    ])>
                @if ($unit)
                    <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 font-semibold text-ink-muted {{ $lg ? 'text-lg' : '' }}">{{ $unit }}</span>
                @endif
            </div>
            <button type="button" class="{{ $button }}" @click="bump(1)" :disabled="disabled || !canIncrease" tabindex="-1" @disabled($disabled)>
                <x-ui.icon name="plus" class="{{ $lg ? 'size-7' : 'size-5' }}" stroke-width="2.6" /><span class="sr-only">Tambah {{ rtrim(rtrim(number_format((float) $step, 2, ',', ''), '0'), ',') }}{{ $unit ? ' '.$unit : '' }}</span>
            </button>
        </div>
        @if ($chips)
            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan cepat">
                @foreach ($chips as $chipValue => $chipLabel)
                    <button type="button" @click="set({{ (float) $chipValue }})" :aria-pressed="(value === {{ (float) $chipValue }}).toString()"
                        class="nums min-h-11 min-w-12 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-inset ring-cream-300 hover:bg-brand-50 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800">{{ $chipLabel }}</button>
                @endforeach
            </div>
        @endif
        <p id="{{ $id }}-change" aria-live="polite" @class(['text-sm font-semibold', 'min-h-5' => $compare !== null])
            :class="isBigChange ? 'text-warn-700' : (diff > 0 ? 'text-success-700' : 'text-ink-muted')">
            <span x-show="diffLabel" x-text="diffLabel + @js($compareLabel ? ' '.$compareLabel : '')"></span>
            <span x-show="isBigChange" x-cloak class="block">Beda jauh dari sebelumnya. Periksa lagi angkanya.</span>
        </p>
        @if ($name)
            <input type="hidden" name="{{ $name }}" :value="value ?? ''" value="{{ $initial }}">
        @endif
    </x-form.field>
</div>
</div>
