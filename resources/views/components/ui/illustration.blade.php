{{--
    Friendly inline SVG illustrations in brand colours. Decorative (aria-hidden) unless `title` is set.

    @props
      name  string  cow | goat | barn | empty-box | magnifier | broken-fence
      title string|null
    Usage: <x-ui.illustration name="cow" class="w-40" />
--}}
@props(['name' => 'cow', 'title' => null])

@php
    $ink = '#21462f';
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 170" fill="none"
    @if ($title) role="img" aria-label="{{ $title }}" @else aria-hidden="true" focusable="false" @endif
    {{ $attributes->class(['h-auto w-40']) }}>
    @switch($name)
        @case('goat')
            <ellipse cx="100" cy="160" rx="56" ry="6" fill="{{ $ink }}" opacity=".1"/>
            <path d="M80 42C72 20 54 12 42 21c13 0 23 9 27 23z" fill="#cbc2a6" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M120 42c8-22 26-30 38-21-13 0-23 9-27 23z" fill="#cbc2a6" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M70 58 28 66c5 11 24 13 42 4z" fill="#fff" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M130 58l42 8c-5 11-24 13-42 4z" fill="#fff" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M68 42h64c4 0 7 4 6 8l-12 70a26 26 0 0 1-52 0L62 50c-1-4 2-8 6-8z" fill="#fff" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M84 44h32l-4 18c-8 4-16 4-24 0z" fill="#e7a54a"/>
            <ellipse cx="84" cy="80" rx="8" ry="7" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="3"/>
            <ellipse cx="116" cy="80" rx="8" ry="7" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="3"/>
            <rect x="79" y="78.5" width="10" height="3.5" rx="1.75" fill="#0e2016"/>
            <rect x="111" y="78.5" width="10" height="3.5" rx="1.75" fill="#0e2016"/>
            <circle cx="74" cy="98" r="6" fill="#e7a54a" opacity=".35"/>
            <circle cx="126" cy="98" r="6" fill="#e7a54a" opacity=".35"/>
            <ellipse cx="94" cy="110" rx="3.5" ry="2.5" fill="{{ $ink }}"/>
            <ellipse cx="106" cy="110" rx="3.5" ry="2.5" fill="{{ $ink }}"/>
            <path d="M92 120q8 6 16 0" stroke="{{ $ink }}" stroke-width="3" stroke-linecap="round"/>
            <path d="M91 143c2 8 6 14 9 17 3-3 7-9 9-17z" fill="#cbc2a6" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
        @break

        @case('barn')
            <ellipse cx="100" cy="158" rx="80" ry="7" fill="{{ $ink }}" opacity=".1"/>
            <circle cx="160" cy="34" r="16" fill="#efbd6f"/>
            <path d="M30 156V78l70-48 70 48v78z" fill="#c26c1f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M22 82 100 26l78 56" stroke="{{ $ink }}" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="86" y="58" width="28" height="22" rx="3" fill="#faebd0" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="M100 58v22M86 69h28" stroke="{{ $ink }}" stroke-width="3"/>
            <rect x="70" y="98" width="60" height="58" fill="#faebd0" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="m70 98 60 58M130 98l-60 58" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="M14 156h172" stroke="{{ $ink }}" stroke-width="4" stroke-linecap="round"/>
            <path d="M40 156c0-8 4-12 8-14M160 156c0-8-4-12-8-14" stroke="#3f7d5a" stroke-width="4" stroke-linecap="round"/>
        @break

        @case('empty-box')
            <ellipse cx="100" cy="156" rx="64" ry="7" fill="{{ $ink }}" opacity=".1"/>
            <path d="M44 74 100 92l56-18v62l-56 18-56-18z" fill="#f5d59f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M100 92v62" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="M44 74 100 56l56 18-56 18z" fill="#c26c1f" opacity=".35"/>
            <path d="M44 74 26 98l56 18 18-24z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="m156 74 18 24-56 18-18-24z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M100 52c-6-14 2-28 16-32-2 14-6 24-16 32z" fill="#5f9a77" stroke="{{ $ink }}" stroke-width="3.5" stroke-linejoin="round"/>
            <path d="M100 52c4-12-2-22-12-26 0 11 4 19 12 26z" fill="#8fbca0" stroke="{{ $ink }}" stroke-width="3.5" stroke-linejoin="round"/>
        @break

        @case('magnifier')
            <ellipse cx="100" cy="158" rx="58" ry="6" fill="{{ $ink }}" opacity=".1"/>
            <circle cx="88" cy="74" r="46" fill="#faebd0" stroke="{{ $ink }}" stroke-width="6"/>
            <circle cx="88" cy="74" r="34" fill="#fff" opacity=".7"/>
            <path d="m122 108 36 36" stroke="{{ $ink }}" stroke-width="14" stroke-linecap="round"/>
            <path d="m122 108 36 36" stroke="#e7a54a" stroke-width="6" stroke-linecap="round"/>
            <path d="M76 64a12 12 0 1 1 18 10c-4 2-6 5-6 9" stroke="{{ $ink }}" stroke-width="6" stroke-linecap="round"/>
            <circle cx="88" cy="96" r="4" fill="{{ $ink }}"/>
        @break

        @case('broken-fence')
            <ellipse cx="100" cy="156" rx="84" ry="7" fill="{{ $ink }}" opacity=".1"/>
            <path d="M14 154h172" stroke="#3f7d5a" stroke-width="5" stroke-linecap="round"/>
            <path d="M30 154V58l10-12 10 12v96z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M150 154V58l10-12 10 12v96z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <rect x="50" y="74" width="46" height="14" rx="3" fill="#f5d59f" stroke="{{ $ink }}" stroke-width="4"/>
            <rect x="104" y="74" width="46" height="14" rx="3" fill="#f5d59f" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="m96 74 4 7-4 7M104 74l-4 7 4 7" stroke="{{ $ink }}" stroke-width="3" stroke-linejoin="round"/>
            <rect x="60" y="128" width="88" height="14" rx="3" transform="rotate(-12 104 135)" fill="#f5d59f" stroke="{{ $ink }}" stroke-width="4"/>
            <path d="M50 116h22M128 116h22" stroke="{{ $ink }}" stroke-width="4" stroke-linecap="round" stroke-dasharray="2 8"/>
            <path d="M24 154c0-10 4-14 8-16M178 154c0-10-4-14-8-16M96 154c0-8 3-11 6-12" stroke="#3f7d5a" stroke-width="4" stroke-linecap="round"/>
        @break

        @default
            <ellipse cx="100" cy="160" rx="64" ry="6" fill="{{ $ink }}" opacity=".1"/>
            <path d="M62 46C52 42 46 32 48 22c6 6 14 10 22 12z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M138 46c10-4 16-14 14-24-6 6-14 10-22 12z" fill="#efbd6f" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <ellipse cx="42" cy="68" rx="22" ry="11" transform="rotate(-18 42 68)" fill="#fff" stroke="{{ $ink }}" stroke-width="4"/>
            <ellipse cx="44" cy="68" rx="11" ry="5" transform="rotate(-18 44 68)" fill="#f5c9b8"/>
            <ellipse cx="158" cy="68" rx="22" ry="11" transform="rotate(18 158 68)" fill="#fff" stroke="{{ $ink }}" stroke-width="4"/>
            <ellipse cx="156" cy="68" rx="11" ry="5" transform="rotate(18 156 68)" fill="#f5c9b8"/>
            <path d="M64 40h72c7 0 12 6 11 13l-6 56H59l-6-56c-1-7 4-13 11-13z" fill="#fff" stroke="{{ $ink }}" stroke-width="4" stroke-linejoin="round"/>
            <path d="M68 43c11-1 18 6 16 15s-13 11-19 6c-5-4-6-20 3-21z" fill="{{ $ink }}"/>
            <path d="M120 42c8 0 14 4 15 10-6 3-14 1-17-4z" fill="{{ $ink }}"/>
            <path d="M88 42q6-12 12-2 6-10 12 2" fill="#e7a54a" stroke="{{ $ink }}" stroke-width="3" stroke-linejoin="round"/>
            <circle cx="82" cy="76" r="6.5" fill="#0e2016"/>
            <circle cx="118" cy="76" r="6.5" fill="#0e2016"/>
            <circle cx="84.5" cy="73.5" r="2" fill="#fff"/>
            <circle cx="120.5" cy="73.5" r="2" fill="#fff"/>
            <circle cx="66" cy="92" r="6" fill="#e7a54a" opacity=".35"/>
            <circle cx="134" cy="92" r="6" fill="#e7a54a" opacity=".35"/>
            <rect x="56" y="96" width="88" height="48" rx="24" fill="#f5c9b8" stroke="{{ $ink }}" stroke-width="4"/>
            <ellipse cx="84" cy="116" rx="5" ry="7" fill="{{ $ink }}"/>
            <ellipse cx="116" cy="116" rx="5" ry="7" fill="{{ $ink }}"/>
            <path d="M90 132q10 6 20 0" stroke="{{ $ink }}" stroke-width="3" stroke-linecap="round"/>
    @endswitch
</svg>
