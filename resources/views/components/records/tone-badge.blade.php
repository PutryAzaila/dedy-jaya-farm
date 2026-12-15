{{--
    Badge whose tone and text come from Alpine (records module).

    @props
      tone  string  Alpine expression → neutral|brand|accent|success|warn|warning|danger|info
      text  string  Alpine expression for the label
    Usage: <x-records.tone-badge tone="task.status.tone" text="task.status.label" />
--}}
@props(['tone', 'text'])

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-sm font-semibold whitespace-nowrap ring-1 ring-inset']) }}
    :class="({
        neutral: 'bg-cream-200 text-ink-muted ring-cream-300',
        brand: 'bg-brand-50 text-brand-800 ring-brand-200',
        accent: 'bg-accent-50 text-accent-800 ring-accent-200',
        success: 'bg-success-50 text-success-700 ring-success-100',
        warn: 'bg-warn-50 text-warn-700 ring-warn-100',
        warning: 'bg-warn-50 text-warn-700 ring-warn-100',
        danger: 'bg-danger-50 text-danger-700 ring-danger-100',
        info: 'bg-info-50 text-info-700 ring-info-100',
    })[{{ $tone }}] ?? 'bg-cream-200 text-ink-muted ring-cream-300'"
    x-text="{{ $text }}"></span>
