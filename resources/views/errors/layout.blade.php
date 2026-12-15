{{--
    Shared error page layout. Safe without DB/session: every dynamic lookup is wrapped in rescue().
    Tailwind CSS via @vite when the manifest (or dev "hot" file) exists; otherwise an inline fallback stylesheet
    targets the err-* hook classes so the page still looks right. No JavaScript bundle is loaded.

    Variables:
      $code           int|string  HTTP status shown big
      $title          string      short heading
      $illustration   string      <x-ui.illustration> name
      $selfContained  bool        5xx: skip SettingsService/session lookups entirely
    Sections: message (plain explanation), actions (buttons), extra (e.g. search box).
--}}
@php
    $selfContained = $selfContained ?? false;
    $hasVite = file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json'));
    $viteTags = null;
    if ($hasVite) {
        try {
            $vite = app(\Illuminate\Foundation\Vite::class);
            $viteTags = rescue(fn () => (string) $vite->fonts(), '', false).(string) $vite('resources/css/app.css');
        } catch (\Throwable) {
            $hasVite = false;
        }
    }
    $settings = $selfContained ? [] : (array) rescue(fn () => app(\App\Services\SettingsService::class)->all(), [], false);
    $farmName = $settings['farm_name'] ?? rescue(fn () => config('app.name'), 'Dedy Jaya Farm', false) ?? 'Dedy Jaya Farm';
    $whatsapp = rescue(fn () => config('farm.whatsapp') ?: ($settings['whatsapp'] ?? null), null, false);
    $waDigits = preg_replace('/\D+/', '', (string) $whatsapp);
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62'.substr($waDigits, 1);
    }
    $waUrl = $waDigits ? 'https://wa.me/'.$waDigits.'?text='.rawurlencode('Halo '.$farmName.', saya mengalami kendala di website (kode '.($code ?? '').').') : null;
    $homeUrl = rescue(fn () => url('/'), '/', false);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#21462f">
    <title>{{ $code ?? 'Error' }} · {{ $title ?? 'Terjadi kesalahan' }} - {{ $farmName }}</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    @if ($hasVite && $viteTags)
        {!! $viteTags !!}
    @else
        <style>
            *,*::before,*::after{box-sizing:border-box}
            html{font-size:106.25%}
            body{margin:0;min-height:100vh;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f7f6f1;color:#1c2620;line-height:1.6;-webkit-font-smoothing:antialiased}
            .err-main{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2.5rem 1rem}
            .err-card{width:100%;max-width:34rem;background:#fff;border-radius:1.75rem;padding:2rem 1.5rem;text-align:center;box-shadow:0 2px 4px rgb(33 70 47/.08),0 16px 32px -12px rgb(33 70 47/.25)}
            .err-art{width:11rem;height:auto;margin:0 auto}
            .err-code{margin:.5rem 0 0;font-size:3.25rem;font-weight:800;line-height:1;color:#a1511d;letter-spacing:-.02em}
            .err-title{margin:.75rem 0 0;font-size:1.6rem;line-height:1.3;color:#1b3a28}
            .err-text{margin:.75rem auto 0;max-width:28rem;color:#4b5a50}
            .err-actions{margin-top:1.75rem;display:flex;flex-wrap:wrap;gap:.75rem;justify-content:center}
            .err-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:3rem;padding:0 1.25rem;border-radius:.875rem;font-weight:600;font-size:1rem;text-decoration:none;border:0;cursor:pointer;font-family:inherit}
            .err-btn svg{width:1.25rem;height:1.25rem}
            .err-btn-primary{background:#21462f;color:#fff}.err-btn-primary:hover{background:#28523b}
            .err-btn-secondary{background:#fff;color:#21462f;box-shadow:inset 0 0 0 1px #bbd7c5}
            .err-btn-wa{background:#177a41;color:#fff}
            .err-search{margin-top:1.5rem;display:flex;flex-direction:column;gap:.5rem}@media(min-width:640px){.err-search{flex-direction:row}}.err-actions{flex-direction:column}@media(min-width:640px){.err-actions{flex-direction:row}}.err-actions .err-btn{width:100%}@media(min-width:640px){.err-actions .err-btn{width:auto}}
            .err-input{flex:1;min-width:0;min-height:3rem;border-radius:.875rem;border:1px solid #e0dac7;padding:0 1rem;font:inherit}
            .err-foot{margin-top:1.5rem;font-size:.9rem;color:#56635a}
            .err-foot a{color:#28523b}
            a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid #dc8a2a;outline-offset:2px}
        </style>
    @endif
</head>
<body class="bg-cream-100">
    <main class="err-main flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="err-card w-full max-w-xl rounded-sheet bg-white px-6 py-8 text-center shadow-lift sm:px-10 sm:py-10 motion-safe:animate-pop">
            <x-ui.illustration :name="$illustration ?? 'cow'" class="err-art mx-auto w-44" />
            <p class="err-code nums mt-2 text-5xl font-extrabold tracking-tight text-accent-700">{{ $code ?? '' }}</p>
            <h1 class="err-title mt-3 text-2xl text-brand-900 sm:text-3xl">{{ $title ?? 'Terjadi kesalahan' }}</h1>
            <div class="err-text mx-auto mt-3 max-w-md text-ink-muted">
                @yield('message')
            </div>
            @yield('extra')
            <div class="err-actions mt-7 flex flex-col justify-center gap-3 sm:flex-row sm:flex-wrap">
                @yield('actions')
                @if ($waUrl && ! ($hideWhatsapp ?? false))
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="err-btn err-btn-wa inline-flex min-h-12 w-full items-center justify-center gap-2 sm:w-auto rounded-control bg-whatsapp px-5 font-semibold text-white hover:bg-whatsapp-dark focus-ring">
                        <x-ui.icon name="whatsapp" class="size-5" /> Hubungi via WhatsApp
                    </a>
                @endif
            </div>
            <p class="err-foot mt-6 text-sm text-ink-muted">
                <a href="{{ $homeUrl }}" class="font-semibold text-brand-700 underline-offset-4 hover:underline">{{ $farmName }}</a>
            </p>
        </div>
    </main>
</body>
</html>
