{{--
    Selection checkbox for bulk actions inside lists rendered by Alpine (x-for): no id/for pair, the <label> wraps
    the visually hidden native checkbox (keyboard + screen readers keep working) and draws the same 24px box as
    <x-form.checkbox>. The tap target is 48×48px; clicks never bubble to a clickable row/card behind it.

    @props (Alpine expressions)
      checked        expression, e.g. "isSelected(animal.id)"
      toggle         expression run on change, e.g. "toggleSelected(animal.id)"
      label          expression for aria-label, e.g. "`Pilih ${animal.tag_number}`"
      indeterminate  expression (optional) for the "some selected" state of a select-all box
    Usage:
      <x-form.select-box checked="isSelected(tag.id)" toggle="toggleSelected(tag.id)" label="`Pilih QR ${tag.code}`" />
--}}
@props(['checked', 'toggle', 'label', 'indeterminate' => null])

<label data-bulk-select @click.stop {{ $attributes->class(['group relative grid size-12 shrink-0 cursor-pointer place-items-center rounded-xl select-none has-[:focus-visible]:shadow-[var(--shadow-focus)]']) }}>
    <input type="checkbox" class="peer sr-only" :checked="{{ $checked }}" @change="{{ $toggle }}" :aria-label="{{ $label }}"
        @if ($indeterminate) x-effect="$el.indeterminate = Boolean({{ $indeterminate }})" @endif>
    <span class="grid size-6 place-items-center rounded-md bg-white ring-2 ring-inset ring-cream-400 transition group-hover:ring-brand-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700 peer-indeterminate:bg-brand-700 peer-indeterminate:ring-brand-700 [&>svg]:scale-50 [&>svg]:opacity-0 peer-checked:[&>.check]:scale-100 peer-checked:[&>.check]:opacity-100 peer-indeterminate:[&>.dash]:scale-100 peer-indeterminate:[&>.dash]:opacity-100" aria-hidden="true">
        <x-ui.icon name="check" class="check col-start-1 row-start-1 size-4 text-white transition" stroke-width="3" />
        <x-ui.icon name="minus" class="dash col-start-1 row-start-1 size-4 text-white transition" stroke-width="3" />
    </span>
</label>
