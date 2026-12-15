{{--
    Public animal card (server-rendered). JS-rendered twin: <x-animal.card-template /> (same markup, Alpine bindings).

    @props
      animal    array|object|null  data_get() keys (matches the public animal API resource):
                  name, tag_number, url, species ('cow'|'goat'), species_label, breed (string|{name}), gender_label,
                  photo {src, srcset, sizes?, alt?, width?, height?} | null,
                  weight_kg, age_label, price_label | price_min/price_max, status, is_qurban_eligible
      skeleton  bool  render the loading placeholder instead
      priority  bool  first/LCP card: eager image + fetchpriority=high
      headingLevel  int  heading tag level for the name (default 3)
    Usage: <x-animal.card :animal="$animalResource->resolve()" />  /  <x-animal.card skeleton />
--}}
@props(['animal' => null, 'skeleton' => false, 'priority' => false, 'headingLevel' => 3])

@if ($skeleton || ! $animal)
    <x-ui.skeleton variant="animal-card" :label="false" {{ $attributes }} />
@else
    @php
        $species = data_get($animal, 'species');
        $species = $species instanceof \BackedEnum ? $species->value : (is_array($species) ? ($species["value"] ?? null) : $species);
        $speciesLabel = data_get($animal, 'species_label') ?? ($species === 'goat' ? 'Kambing' : 'Sapi');
        $breed = data_get($animal, 'breed.name') ?? (is_string(data_get($animal, 'breed')) ? data_get($animal, 'breed') : null);
        $photo = data_get($animal, 'photo');
        $name = data_get($animal, 'name') ?: $speciesLabel.' '.data_get($animal, 'tag_number');
        $status = data_get($animal, 'status', 'available');
        $status = $status instanceof \BackedEnum ? $status->value : (is_array($status) ? ($status["value"] ?? null) : $status);
        $priceMin = data_get($animal, 'price_min');
        $priceMax = data_get($animal, 'price_max');
        $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
        $priceLabel = data_get($animal, 'price_label')
            ?? ($priceMin && $priceMax && (int) $priceMin !== (int) $priceMax
                ? $rupiah($priceMin).' – '.$rupiah($priceMax)
                : (($priceMin ?: $priceMax) ? $rupiah($priceMin ?: $priceMax) : 'Harga via WhatsApp'));
        $weight = data_get($animal, 'weight_kg');
        $heading = 'h'.max(2, min(6, (int) $headingLevel));
    @endphp

    <article {{ $attributes->class(['group relative flex flex-col overflow-hidden rounded-card border border-brand-900/6 bg-white shadow-card hover-lift']) }}>
        <div class="relative aspect-[4/3] overflow-hidden bg-cream-200">
            @if ($photo)
                <img src="{{ data_get($photo, 'src') }}"
                    @if (data_get($photo, 'srcset')) srcset="{{ data_get($photo, 'srcset') }}" sizes="{{ data_get($photo, 'sizes', '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw') }}" @endif
                    alt="{{ data_get($photo, 'alt', $name) }}" width="{{ data_get($photo, 'width', 800) }}" height="{{ data_get($photo, 'height', 600) }}"
                    loading="{{ $priority ? 'eager' : 'lazy' }}" decoding="async" @if ($priority) fetchpriority="high" @endif
                    class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105">
            @else
                <div class="grid size-full place-items-center bg-gradient-to-br from-cream-100 to-cream-300">
                    <x-ui.illustration :name="$species === 'goat' ? 'goat' : 'cow'" class="w-28 opacity-80" />
                </div>
            @endif
            <div class="absolute top-3 left-3 flex flex-wrap gap-2">
                <x-animal.status-badge :status="$status" public size="sm" class="bg-white/95 shadow-sm" />
            </div>
            @if (data_get($animal, 'is_qurban_eligible'))
                <x-ui.badge tone="accent" icon="star" size="sm" class="absolute top-3 right-3 bg-accent-100 shadow-sm">Siap qurban</x-ui.badge>
            @endif
        </div>
        <div class="flex flex-1 flex-col gap-2 p-4">
            <div class="flex flex-wrap gap-1.5">
                <x-ui.badge :tone="$species === 'goat' ? 'accent' : 'brand'" :icon="$species === 'goat' ? 'goat' : 'cow'" size="sm">{{ $speciesLabel }}</x-ui.badge>
                @if ($breed)
                    <x-ui.badge size="sm">{{ $breed }}</x-ui.badge>
                @endif
                @if (data_get($animal, 'gender_label'))
                    <x-ui.badge size="sm">{{ data_get($animal, 'gender_label') }}</x-ui.badge>
                @endif
            </div>
            <{{ $heading }} class="text-lg leading-snug font-bold text-brand-900">
                <a href="{{ data_get($animal, 'url', '#') }}" class="focus-ring rounded after:absolute after:inset-0 after:content-['']">{{ $name }}</a>
            </{{ $heading }}>
            <dl class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted">
                @if ($weight)
                    <div class="flex items-center gap-1.5"><dt><x-ui.icon name="scale" class="size-4" /><span class="sr-only">Bobot</span></dt><dd class="nums">{{ number_format((float) $weight, 1, ',', '.') }} kg</dd></div>
                @endif
                @if (data_get($animal, 'age_label'))
                    <div class="flex items-center gap-1.5"><dt><x-ui.icon name="calendar" class="size-4" /><span class="sr-only">Umur</span></dt><dd>{{ data_get($animal, 'age_label') }}</dd></div>
                @endif
                @if (data_get($animal, 'tag_number'))
                    <div class="flex items-center gap-1.5"><dt><x-ui.icon name="tag" class="size-4" /><span class="sr-only">Nomor</span></dt><dd class="font-mono">{{ data_get($animal, 'tag_number') }}</dd></div>
                @endif
            </dl>
            <p class="nums mt-auto pt-1 text-lg font-extrabold text-brand-800">{{ $priceLabel }}</p>
        </div>
    </article>
@endif
