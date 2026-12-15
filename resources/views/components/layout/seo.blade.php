{{--
    Full SEO head tags: <title>, description, canonical, robots, Open Graph, Twitter, extra og/product tags, JSON-LD.
    Accepts a plain array or any object with toArray() (e.g. App\Data\SeoData). Keys (snake_case; camelCase also accepted):

      title        string   full document title, used as-is (falls back to site_name)
      description  string|null  (trimmed to 160 chars)
      canonical    string|null  absolute URL; default url()->current() (query string stripped)
      robots       string|null  e.g. 'index, follow' | 'noindex, follow' | 'noindex, nofollow'
      image        string|array|null  URL or ['url', 'width', 'height', 'alt', 'type'] (1200×630 recommended)
      images       array|null  extra og:image URLs/arrays (e.g. JPEG variant for WhatsApp)
      type         string  og:type (website | product | article), default website
      site_name    string|null
      locale       string  default id_ID
      twitter_card string  default summary_large_image (summary when no image)
      og           array   extra meta property tags, e.g. ['product:price:amount' => '25000000', 'product:price:currency' => 'IDR']
      meta         array   extra meta name tags, e.g. ['author' => '…']
      json_ld      array   list of JSON-LD objects (each rendered in its own <script type="application/ld+json">)
      prev / next  string|null  pagination links

    @props seo  array|object
    Usage: <x-layout.seo :seo="['title' => 'Sapi Bima - Dedy Jaya Farm', 'description' => '…', 'json_ld' => [$product, $breadcrumbs]]" />
--}}
@props(['seo' => []])

@php
    $data = is_object($seo) && method_exists($seo, 'toArray') ? $seo->toArray() : (array) $seo;
    $get = fn (string $key, $default = null) => $data[$key] ?? $data[\Illuminate\Support\Str::camel($key)] ?? $default;

    $siteName = $get('site_name') ?? config('app.name');
    $title = $get('title') ?: $siteName;
    $description = $get('description') ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $get('description')))), 160, '…') : null;
    $canonical = $get('canonical') ?? rescue(fn () => url()->current(), null, false);
    $robots = $get('robots');
    $type = $get('type', 'website');
    $locale = $get('locale', 'id_ID');

    $normalizeImage = fn ($image) => is_array($image) ? $image : ($image ? ['url' => $image] : null);
    $images = array_values(array_filter(array_merge([$normalizeImage($get('image'))], array_map($normalizeImage, (array) $get('images', [])))));
    $twitterCard = $get('twitter_card') ?? ($images ? 'summary_large_image' : 'summary');
    $jsonLd = array_values(array_filter((array) $get('json_ld', [])));
    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp

<title>{{ $title }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
@if ($robots)
    <meta name="robots" content="{{ $robots }}">
@endif
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
@endif
@if ($get('prev'))
    <link rel="prev" href="{{ $get('prev') }}">
@endif
@if ($get('next'))
    <link rel="next" href="{{ $get('next') }}">
@endif
@foreach ((array) $get('meta', []) as $name => $content)
    @if ($content !== null && $content !== '')
        <meta name="{{ $name }}" content="{{ $content }}">
    @endif
@endforeach

<meta property="og:locale" content="{{ $locale }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($canonical)
    <meta property="og:url" content="{{ $canonical }}">
@endif
@foreach ($images as $image)
    <meta property="og:image" content="{{ $image['url'] }}">
    @if (str_starts_with((string) $image['url'], 'https://'))
        <meta property="og:image:secure_url" content="{{ $image['url'] }}">
    @endif
    @isset($image['type'])<meta property="og:image:type" content="{{ $image['type'] }}">@endisset
    @isset($image['width'])<meta property="og:image:width" content="{{ $image['width'] }}">@endisset
    @isset($image['height'])<meta property="og:image:height" content="{{ $image['height'] }}">@endisset
    <meta property="og:image:alt" content="{{ $image['alt'] ?? $title }}">
@endforeach
@foreach ((array) $get('og', []) as $property => $content)
    @if ($content !== null && $content !== '')
        <meta property="{{ $property }}" content="{{ $content }}">
    @endif
@endforeach

<meta name="twitter:card" content="{{ $twitterCard }}">
<meta name="twitter:title" content="{{ $title }}">
@if ($description)
    <meta name="twitter:description" content="{{ $description }}">
@endif
@if ($images)
    <meta name="twitter:image" content="{{ $images[0]['url'] }}">
    <meta name="twitter:image:alt" content="{{ $images[0]['alt'] ?? $title }}">
@endif

@foreach ($jsonLd as $schema)
    <script type="application/ld+json">{!! json_encode($schema, $jsonFlags) !!}</script>
@endforeach
