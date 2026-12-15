{{--
    Skeleton placeholders rendered server-side at real size (no layout shift).
    Wrap a group in a container with aria-busy="true"; this component adds sr-only "Memuat data…" once per group.

    @props
      variant  line|lines|card|animal-card|table-row|stat|chart|list-item|avatar|text-block (default line)
      count    int  repeat (default 1)
      lines    int  number of lines for `lines`/`text-block` (default 3)
      cols     int  columns for `table-row` (default 4)
      label    bool render sr-only loading text (default true)
    Usage: <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-busy="true"><x-ui.skeleton variant="animal-card" :count="4" /></div>
--}}
@props(['variant' => 'line', 'count' => 1, 'lines' => 3, 'cols' => 4, 'label' => true])

@if ($label)
    <span class="sr-only" role="status">Memuat data…</span>
@endif
@for ($i = 0; $i < $count; $i++)
    @switch($variant)
        @case('lines')
        @case('text-block')
            <div {{ $attributes->class(['flex flex-col gap-2.5']) }} aria-hidden="true">
                @for ($l = 0; $l < $lines; $l++)
                    <div class="skeleton h-4 {{ $l === $lines - 1 ? 'w-2/3' : 'w-full' }}"></div>
                @endfor
            </div>
        @break

        @case('card')
            <div {{ $attributes->class(['flex flex-col gap-4 rounded-card bg-white p-5 shadow-card']) }} aria-hidden="true">
                <div class="skeleton h-6 w-1/2"></div>
                <div class="skeleton h-4 w-full"></div>
                <div class="skeleton h-4 w-5/6"></div>
                <div class="skeleton mt-2 h-12 w-36 rounded-control"></div>
            </div>
        @break

        @case('animal-card')
            <div {{ $attributes->class(['flex flex-col overflow-hidden rounded-card bg-white shadow-card']) }} aria-hidden="true">
                <div class="skeleton aspect-[4/3] w-full rounded-none"></div>
                <div class="flex flex-col gap-3 p-4">
                    <div class="flex gap-2"><div class="skeleton h-6 w-16 rounded-full"></div><div class="skeleton h-6 w-20 rounded-full"></div></div>
                    <div class="skeleton h-6 w-3/4"></div>
                    <div class="skeleton h-4 w-1/2"></div>
                    <div class="skeleton h-7 w-2/3"></div>
                </div>
            </div>
        @break

        @case('table-row')
            <div {{ $attributes->class(['flex items-center gap-4 border-b border-line px-4 py-4']) }} aria-hidden="true">
                <div class="skeleton size-12 shrink-0 rounded-xl"></div>
                @for ($c = 0; $c < $cols; $c++)
                    <div class="skeleton h-4 {{ $c === 0 ? 'flex-[2]' : 'flex-1' }}"></div>
                @endfor
            </div>
        @break

        @case('list-item')
            <div {{ $attributes->class(['flex items-center gap-3 rounded-2xl bg-white p-3 shadow-card']) }} aria-hidden="true">
                <div class="skeleton size-14 shrink-0 rounded-xl"></div>
                <div class="flex flex-1 flex-col gap-2"><div class="skeleton h-5 w-2/3"></div><div class="skeleton h-4 w-1/3"></div></div>
            </div>
        @break

        @case('stat')
            <div {{ $attributes->class(['flex flex-col gap-3 rounded-card bg-white p-5 shadow-card']) }} aria-hidden="true">
                <div class="flex items-center gap-3"><div class="skeleton size-11 rounded-xl"></div><div class="skeleton h-4 w-24"></div></div>
                <div class="skeleton h-9 w-28"></div>
                <div class="skeleton h-4 w-32"></div>
            </div>
        @break

        @case('chart')
            <div {{ $attributes->class(['flex h-64 items-end gap-3 rounded-card bg-white p-5 shadow-card']) }} aria-hidden="true">
                @foreach ([40, 65, 50, 80, 60, 90] as $height)
                    <div class="skeleton flex-1 rounded-t-lg rounded-b-none" style="height: {{ $height }}%"></div>
                @endforeach
            </div>
        @break

        @case('avatar')
            <div {{ $attributes->class(['skeleton size-12 rounded-full']) }} aria-hidden="true"></div>
        @break

        @default
            <div {{ $attributes->class(['skeleton h-4 w-full']) }} aria-hidden="true"></div>
    @endswitch
@endfor
