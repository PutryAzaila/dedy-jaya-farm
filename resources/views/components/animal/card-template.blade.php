{{--
    Alpine twin of <x-animal.card> for JS-rendered lists. Must be placed INSIDE a <template x-for>,
    with the loop variable named `animal` (same keys as <x-animal.card>).

    Usage:
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <template x-for="animal in items" :key="animal.id"><x-animal.card-template /></template>
      </div>
--}}
@php
    $statusMap = [
        'available' => ['Tersedia', 'bg-success-50 text-success-700 ring-success-100'],
        'booked' => ['Sudah dipesan', 'bg-warn-50 text-warn-700 ring-warn-100'],
        'sold' => ['Sudah terjual', 'bg-info-50 text-info-700 ring-info-100'],
        'archived' => ['Tidak tersedia', 'bg-cream-200 text-ink-muted ring-cream-300'],
    ];
    $chip = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset';
@endphp

<article {{ $attributes->class(['group relative flex flex-col overflow-hidden rounded-card border border-brand-900/6 bg-white shadow-card hover-lift motion-safe:animate-fade-up']) }}
    x-data="{ statuses: @js($statusMap) }">
    <div class="relative aspect-[4/3] overflow-hidden bg-cream-200">
        <template x-if="animal.photo">
            <img :src="animal.photo.src" :srcset="animal.photo.srcset || null"
                :sizes="animal.photo.srcset ? (animal.photo.sizes || '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw') : null"
                :alt="animal.photo.alt || animal.display_name || animal.name" :width="animal.photo.width || 800" :height="animal.photo.height || 600"
                loading="lazy" decoding="async" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105">
        </template>
        <template x-if="!animal.photo">
            <div class="grid size-full place-items-center bg-gradient-to-br from-cream-100 to-cream-300">
                <span x-show="(animal.species?.value ?? animal.species) === 'goat'"><x-ui.illustration name="goat" class="w-28 opacity-80" /></span>
                <span x-show="(animal.species?.value ?? animal.species) !== 'goat'"><x-ui.illustration name="cow" class="w-28 opacity-80" /></span>
            </div>
        </template>
        <div class="absolute top-3 left-3">
            <span class="{{ $chip }} bg-white/95 shadow-sm" :class="(statuses[(animal.status?.value ?? animal.status)] || statuses.archived)[1]"
                x-text="(statuses[(animal.status?.value ?? animal.status)] || statuses.archived)[0]"></span>
        </div>
        <span x-show="animal.is_qurban_eligible" class="{{ $chip }} absolute top-3 right-3 bg-accent-100 text-accent-800 ring-accent-200 shadow-sm">
            <x-ui.icon name="star" class="size-4" /> Siap qurban
        </span>
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <div class="flex flex-wrap gap-1.5">
            <span class="{{ $chip }}" :class="(animal.species?.value ?? animal.species) === 'goat' ? 'bg-accent-50 text-accent-800 ring-accent-200' : 'bg-brand-50 text-brand-800 ring-brand-200'"
                x-text="animal.species_label || ((animal.species?.value ?? animal.species) === 'goat' ? 'Kambing' : 'Sapi')"></span>
            <template x-if="animal.breed">
                <span class="{{ $chip }} bg-cream-200 text-ink-muted ring-cream-300" x-text="animal.breed.name || animal.breed"></span>
            </template>
            <template x-if="animal.gender_label">
                <span class="{{ $chip }} bg-cream-200 text-ink-muted ring-cream-300" x-text="animal.gender_label"></span>
            </template>
        </div>
        <h3 class="text-lg leading-snug font-bold text-brand-900">
            <a :href="animal.url" class="focus-ring rounded after:absolute after:inset-0 after:content-['']" x-text="animal.display_name || animal.name"></a>
        </h3>
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted">
            <span x-show="animal.weight_kg" class="nums flex items-center gap-1.5"><x-ui.icon name="scale" class="size-4" /><span x-text="$fmt.kg(animal.weight_kg)"></span></span>
            <span x-show="animal.age_label" class="flex items-center gap-1.5"><x-ui.icon name="calendar" class="size-4" /><span x-text="animal.age_label"></span></span>
            <span x-show="animal.tag_number" class="flex items-center gap-1.5"><x-ui.icon name="tag" class="size-4" /><span class="font-mono" x-text="animal.tag_number"></span></span>
        </div>
        <p class="nums mt-auto pt-1 text-lg font-extrabold text-brand-800"
            x-text="animal.price_label || $fmt.rupiahRange(animal.price_min, animal.price_max) || 'Harga via WhatsApp'"></p>
    </div>
</article>
