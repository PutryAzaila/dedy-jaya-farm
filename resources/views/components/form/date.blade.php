{{--
    Custom date picker (APG date picker dialog). The field shows "Selasa, 15 Desember 2026"; the calendar has Indonesian
    month/day names, Monday first, 48px day cells, quick picks and min/max. Bottom sheet on phones.
    Keyboard in the calendar: arrows move a day/week, Home/End week start/end, PageUp/PageDown month (+Shift = year),
    Enter/Space choose, Esc close. Submits 'YYYY-MM-DD' via hidden input `name`.

    @props
      name, label, id, hint, error, alpineError, required, optional, disabled
      value         string|DateTimeInterface|null  'YYYY-MM-DD' (default today unless `empty`)
      max, min      string|null  'today' or 'YYYY-MM-DD'
      quick         bool|array  quick pick buttons under the field: true = Hari ini + Kemarin (past) or Hari ini + Besok (future),
                                or [offset => 'Label'] where offset is days or 'Nm' calendar months,
                                e.g. [0 => 'Hari ini', 7 => '1 minggu lagi', '1m' => '1 bulan lagi']
      quickFrom     string|null  Alpine expression for the date the quick picks count from when it is later than today
                                (e.g. the deadline a booking extends); default today
      empty         bool  start empty instead of today (e.g. birth date, optional deadline)
      clearable     bool  show "Kosongkan" (defaults to `optional`)
      placeholder   string  shown when empty
      model         string|null  legacy: Alpine path kept in sync (prefer x-model on the component)
    Events: change {value}
    Usage:
      <x-form.date name="weighed_at" label="Tanggal timbang" max="today" x-model="form.weighed_at" />
      <x-form.date name="birth_date" label="Tanggal lahir" max="today" empty optional />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'max' => null,
    'min' => null,
    'quick' => true,
    'quickFrom' => null,
    'empty' => false,
    'clearable' => null,
    'placeholder' => 'Pilih tanggal',
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
    'disabled' => false,
    'model' => null,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null;
    $initial = old($name, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
    $initial = $initial ?: ($empty ? null : now()->format('Y-m-d'));
    $clearable ??= (bool) $optional;
    $isFuture = $min === 'today' && $max === null;
    $quickPicks = match (true) {
        is_array($quick) => $quick,
        $quick && $isFuture => [0 => 'Hari ini', 1 => 'Besok', 7 => '1 minggu lagi'],
        (bool) $quick => [0 => 'Hari ini', -1 => 'Kemarin'],
        default => [],
    };
    $displayInitial = $initial ? \Illuminate\Support\Carbon::parse($initial)->locale('id')->translatedFormat('l, j F Y') : null;
    $describedBy = trim("{$id}-relative ".($hint ? "{$id}-hint " : '').(($error || $alpineError) ? "{$id}-error" : ''));
    $config = ['value' => $initial, 'min' => $min, 'max' => $max, 'defaultToday' => ! $empty, 'clearable' => $clearable, 'disabled' => (bool) $disabled];
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="date" x-data="uiDatePicker(@js($config))" x-modelable="value"
    @if ($quickFrom) x-effect="quickFrom = ({{ $quickFrom }}) || null" @endif
    @if ($model) x-init="if ({{ $model }}) { value = {{ $model }} } else { {{ $model }} = value }; $watch('value', (v) => { {{ $model }} = v })" @endif
    @keydown.escape="onEscape($event)" @focusout="onFocusOut($event)"
    {{ $attributes->class(['relative min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <button type="button" id="{{ $id }}" x-ref="trigger" aria-haspopup="dialog" :aria-expanded="open.toString()"
            @if ($label) aria-labelledby="{{ $id }}-label {{ $id }}" @endif
            aria-describedby="{{ $describedBy }}"
            @if ($required) aria-required="true" @endif
            @if ($error) aria-invalid="true" @elseif ($alpineError) x-bind:aria-invalid="{{ $alpineError }} ? 'true' : 'false'" @endif
            @disabled($disabled) :disabled="disabled" @click="toggle()" @keydown.down.prevent="show()"
            class="group flex min-h-12 w-full min-w-0 items-center gap-3 rounded-control bg-white py-2.5 pr-3 pl-4 text-left text-base shadow-sm ring-1 ring-inset ring-cream-300 transition hover:ring-brand-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 aria-expanded:ring-2 aria-expanded:ring-brand-600 aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600 disabled:bg-cream-100">
            <x-ui.icon name="calendar" class="size-5 shrink-0 text-brand-700" />
            <span class="min-w-0 flex-1 truncate" :class="value ? 'font-semibold text-ink' : 'text-ink-soft'" x-text="label || @js($placeholder)">{{ $displayInitial ?? $placeholder }}</span>
            <span id="{{ $id }}-relative" x-show="value" x-text="relative" class="hidden shrink-0 rounded-full bg-cream-100 px-2.5 py-0.5 text-sm font-semibold text-ink-muted min-[380px]:inline"></span>
        </button>
        @if ($quickPicks || $clearable)
            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan cepat tanggal">
                @foreach ($quickPicks as $offset => $quickLabel)
                    <button type="button" @click="quick(@js($offset))" :disabled="disabled || isDisabled(quickIso(@js($offset)))"
                        :aria-pressed="(value === quickIso(@js($offset))).toString()"
                        class="min-h-11 rounded-full bg-white px-4 text-sm font-semibold text-brand-800 ring-1 ring-inset ring-cream-300 transition hover:bg-brand-50 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800 disabled:hidden">
                        {{ $quickLabel }}
                    </button>
                @endforeach
                @if ($clearable)
                    <button type="button" x-show="value" x-cloak @click="clear()" class="min-h-11 rounded-full px-4 text-sm font-semibold text-ink-muted hover:bg-cream-200">Kosongkan</button>
                @endif
            </div>
        @endif
        @if ($name)
            <input type="hidden" name="{{ $name }}" :value="value ?? ''" value="{{ $initial }}">
        @endif
    </x-form.field>

    <x-form.popover :title="$label ?? 'Pilih tanggal'" :min-width="336" :max-height="560" :keep-focus="false" tabindex="-1" role="dialog" aria-modal="false"
        aria-label="{{ ($label ?? 'Tanggal').' — pilih tanggal' }}">
        <div class="scroll-area flex min-h-0 flex-col gap-2 p-3">
            <div class="flex items-center gap-1">
                <button type="button" @click="view === 'days' ? shiftMonths(-1) : shiftYear(-1)" :disabled="view === 'days' && !canPrevMonth"
                    class="tap grid place-items-center rounded-full text-brand-800 hover:bg-brand-50 disabled:opacity-35">
                    <x-ui.icon name="chevron-left" class="size-6" /><span class="sr-only" x-text="view === 'days' ? 'Bulan sebelumnya' : 'Tahun sebelumnya'"></span>
                </button>
                <button type="button" @click="view = view === 'days' ? 'months' : 'days'" :aria-expanded="(view === 'months').toString()"
                    class="flex min-h-12 flex-1 items-center justify-center gap-1.5 rounded-xl px-2 text-lg font-bold text-brand-900 hover:bg-brand-50" aria-live="polite">
                    <span x-text="view === 'days' ? monthLabel : String(year)"></span>
                    <x-ui.icon name="chevron-down" class="size-4 text-ink-muted transition" ::class="view === 'months' && 'rotate-180'" />
                </button>
                <button type="button" @click="view === 'days' ? shiftMonths(1) : shiftYear(1)" :disabled="view === 'days' && !canNextMonth"
                    class="tap grid place-items-center rounded-full text-brand-800 hover:bg-brand-50 disabled:opacity-35">
                    <x-ui.icon name="chevron-right" class="size-6" /><span class="sr-only" x-text="view === 'days' ? 'Bulan berikutnya' : 'Tahun berikutnya'"></span>
                </button>
            </div>

            <table x-show="view === 'days'" role="grid" :id="gridId" class="w-full table-fixed border-separate border-spacing-0.5" :aria-label="monthLabel"
                @keydown="onGridKeydown($event)">
                <thead>
                    <tr>
                        <template x-for="(dayName, index) in dayNames" :key="dayName">
                            <th scope="col" class="pb-1 text-center text-sm font-semibold text-ink-muted" :abbr="dayNamesLong[index]" x-text="dayName"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(week, weekIndex) in weeks" :key="weekIndex">
                        <tr>
                            <template x-for="day in week" :key="day.iso">
                                <td class="p-0 text-center" :aria-selected="day.isSelected.toString()" role="gridcell">
                                    <button type="button" :data-iso="day.iso" :tabindex="day.iso === cursor ? 0 : -1" :disabled="day.disabled"
                                        :aria-label="day.label + (day.isToday ? ', hari ini' : '')" :aria-current="day.isToday ? 'date' : null"
                                        :aria-pressed="day.isSelected.toString()" @click="set(day.iso)" @focus="cursor = day.iso"
                                        class="nums mx-auto grid aspect-square w-full max-w-12 min-w-10 place-items-center rounded-full text-base font-semibold transition hover:bg-brand-50 focus:outline-none focus-visible:shadow-[var(--shadow-focus)] disabled:cursor-not-allowed disabled:text-cream-400 disabled:line-through disabled:hover:bg-transparent aria-[current=date]:ring-2 aria-[current=date]:ring-accent-400 aria-[current=date]:ring-inset aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:hover:bg-brand-700"
                                        :class="day.inMonth ? 'text-ink' : 'text-ink-soft font-normal'" x-text="day.day"></button>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>

            <div x-show="view === 'months'" class="grid grid-cols-3 gap-2 py-1" role="group" aria-label="Pilih bulan">
                <template x-for="(monthName, monthIndex) in months" :key="monthName">
                    <button type="button" @click="pickMonth(monthIndex)" :disabled="monthDisabled(monthIndex)"
                        :aria-pressed="(cursorDate.getMonth() === monthIndex).toString()"
                        class="min-h-12 rounded-xl px-2 font-semibold text-ink ring-1 ring-inset ring-cream-300 hover:bg-brand-50 aria-pressed:bg-brand-800 aria-pressed:text-white aria-pressed:ring-brand-800 disabled:opacity-35"
                        x-text="monthName"></button>
                </template>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3">
                @foreach ($quickPicks as $offset => $quickLabel)
                    <button type="button" @click="set(quickIso(@js($offset)))" :disabled="isDisabled(quickIso(@js($offset)))"
                        class="min-h-11 rounded-full bg-cream-100 px-4 text-sm font-semibold text-brand-800 hover:bg-brand-50 disabled:hidden">{{ $quickLabel }}</button>
                @endforeach
                <span class="flex-1"></span>
                @if ($clearable)
                    <button type="button" @click="clear()" class="min-h-11 rounded-full px-4 text-sm font-semibold text-ink-muted hover:bg-cream-200">Kosongkan</button>
                @endif
            </div>
        </div>
    </x-form.popover>
</div>
</div>
