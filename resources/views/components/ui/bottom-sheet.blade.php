{{--
    Bottom sheet: a <x-ui.modal> that always slides up from the bottom on mobile (and is a centered dialog on desktop).
    Same props/slots/events as <x-ui.modal> (name, title, description, size, show, dismissible; slots footer, icon).

    Usage: <x-ui.bottom-sheet name="aksi-catat" title="Mau mencatat apa?"> … </x-ui.bottom-sheet>
--}}
@props(['name', 'title' => null, 'description' => null, 'size' => 'md', 'show' => false, 'dismissible' => true])

<x-ui.modal :name="$name" :title="$title" :description="$description" :size="$size" :show="$show" :dismissible="$dismissible" :sheet="true" {{ $attributes }}>
    @isset($icon)
        <x-slot:icon>{{ $icon }}</x-slot:icon>
    @endisset
    {{ $slot }}
    @isset($footer)
        <x-slot:footer :attributes="$footer->attributes">{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.modal>
