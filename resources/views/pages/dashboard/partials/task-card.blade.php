{{--
    Dashboard "Perlu dikerjakan" card (Alpine-rendered list). Must stay a single root element (used inside <template x-if>).

    @param tone    danger|warn|accent|info|brand
    @param icon    x-icon name
    @param title   heading text
    @param count   Alpine expression → total number
    @param list    Alpine expression → array of items
    @param kind    health|booking|request|weight (decides the item layout and action)
    @param moreUrl link to the full list
--}}
@php
    $tones = [
        'danger' => ['ring-danger-200', 'bg-danger-100 text-danger-700', 'bg-danger-600 text-white'],
        'warn' => ['ring-warn-200', 'bg-warn-100 text-warn-700', 'bg-warn-600 text-white'],
        'accent' => ['ring-accent-200', 'bg-accent-100 text-accent-800', 'bg-accent-500 text-brand-950'],
        'info' => ['ring-info-100', 'bg-info-100 text-info-700', 'bg-info-600 text-white'],
        'brand' => ['ring-brand-100', 'bg-brand-100 text-brand-800', 'bg-brand-700 text-white'],
    ];
    [$ring, $iconTone, $countTone] = $tones[$tone] ?? $tones['brand'];
    $headingId = 'tugas-'.\Illuminate\Support\Str::slug($title);
@endphp
<article class="flex flex-col overflow-hidden rounded-card bg-white shadow-card ring-1 {{ $ring }}" aria-labelledby="{{ $headingId }}">
    <header class="flex items-center gap-3 px-4 pt-4 pb-2">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $iconTone }}"><x-ui.icon :name="$icon" class="size-6" /></span>
        <h3 id="{{ $headingId }}" class="flex-1 text-base font-bold leading-snug text-brand-900">{{ $title }}</h3>
        <span class="nums grid min-w-9 place-items-center rounded-full px-2.5 py-1 text-sm font-bold {{ $countTone }}" x-text="{{ $count }}"></span>
    </header>
    <ul class="flex flex-col divide-y divide-line px-4">
        <template x-for="item in ({{ $list }}).slice(0, 5)" :key="item.id ?? item.animal.id">
            <li class="relative flex items-center gap-3 py-3">
                <a :href="item.animal.admin_url" class="focus-ring shrink-0 rounded-xl" tabindex="-1" aria-hidden="true">
                    <template x-if="item.animal.cover_url">
                        <img :src="item.animal.cover_url" alt="" class="size-12 rounded-xl object-cover" loading="lazy">
                    </template>
                    <template x-if="!item.animal.cover_url">
                        <span class="grid size-12 place-items-center rounded-xl bg-cream-200 text-brand-700">
                            <template x-if="item.animal.species.value === 'goat'"><x-ui.icon name="goat" class="size-6" /></template>
                            <template x-if="item.animal.species.value !== 'goat'"><x-ui.icon name="cow" class="size-6" /></template>
                        </span>
                    </template>
                </a>
                <div class="flex min-w-0 flex-1 flex-col">
                    <a :href="item.animal.admin_url" class="font-bold text-brand-900 after:absolute after:inset-0 hover:underline focus-ring" x-text="`${item.animal.display_name}`"></a>
                    @switch($kind)
                        @case('health')
                            <span class="line-clamp-2 text-sm text-ink" x-text="item.title"></span>
                            <span class="text-sm font-semibold"
                                :class="item.days_late > 0 ? 'text-danger-700' : (item.days_until === 0 ? 'text-warn-700' : 'text-ink-muted')"
                                x-text="item.days_late > 0 ? `Terlambat ${item.days_late} hari` : (item.days_until === 0 ? 'Hari ini' : `${$fmt.formatDate(item.scheduled_for)} · ${$fmt.relativeDays(item.scheduled_for)}`)"></span>
                            @break
                        @case('booking')
                            <span class="truncate text-sm text-ink" x-text="`${item.buyer_name ?? 'Pembeli'} · DP ${$fmt.rupiah(item.down_payment)}`"></span>
                            <span class="text-sm font-semibold" :class="item.is_expired ? 'text-danger-700' : 'text-warn-700'"
                                x-text="item.is_expired ? `Lewat ${Math.abs(item.days_left)} hari dari batas` : (item.days_left === 0 ? 'Batas waktunya hari ini' : `Batas waktu ${item.days_left} hari lagi`)"></span>
                            @break
                        @case('request')
                            <span class="truncate text-sm text-ink" x-text="`${item.buyer_name ?? 'Pembeli'} ingin booking`"></span>
                            <span class="truncate text-sm text-ink-muted" x-text="item.message ? `“${item.message}”` : $fmt.timeAgo(item.created_at)"></span>
                            @break
                        @case('weight')
                            <span class="text-sm text-ink-muted" x-text="item.animal.tag_number"></span>
                            <span class="text-sm font-semibold text-info-700"
                                x-text="item.days_since === null ? 'Belum pernah ditimbang' : `Terakhir ditimbang ${item.days_since} hari lalu`"></span>
                            @break
                    @endswitch
                </div>
                @switch($kind)
                    @case('health')
                        <x-ui.button size="sm" variant="secondary" class="relative z-10" x-bind:href="item.animal.admin_url + '#kesehatan'" href="#">Kerjakan</x-ui.button>
                        @break
                    @case('booking')
                        <x-ui.button size="sm" variant="secondary" class="relative z-10" x-bind:href="item.animal.admin_url + '#booking'" href="#">Lihat</x-ui.button>
                        @break
                    @case('request')
                        <x-ui.button size="sm" variant="secondary" class="relative z-10" href="{{ url('/dashboard/penjualan#permintaan') }}">Tanggapi</x-ui.button>
                        @break
                    @case('weight')
                        <x-ui.button size="sm" variant="secondary" class="relative z-10" x-bind:href="'{{ url('/dashboard/catat/timbang') }}?ternak=' + item.animal.id" href="#">Timbang</x-ui.button>
                        @break
                @endswitch
            </li>
        </template>
    </ul>
    <a href="{{ $moreUrl }}"
        class="focus-ring mt-auto flex min-h-12 items-center justify-center gap-1 border-t border-line text-sm font-semibold text-brand-700 hover:bg-brand-50">
        <span x-text="{{ $count }} > 5 ? `Lihat semua (${ {{ $count }} })` : 'Buka halaman lengkap'"></span>
        <x-ui.icon name="chevron-right" class="size-4" />
    </a>
</article>
