{{-- Sticky save bar for one settings form. @param group  SettingsGroup slug --}}
<div class="sticky bottom-[calc(var(--tab-bar-height,4.5rem)+env(safe-area-inset-bottom)+0.5rem)] z-10 -mx-1 flex flex-col gap-2 rounded-2xl bg-cream-100/95 p-1 backdrop-blur sm:flex-row sm:items-center sm:justify-end lg:bottom-4">
    <p class="text-sm font-semibold text-warn-700 sm:mr-auto" x-show="isDirty('{{ $group }}')" x-cloak>Ada perubahan yang belum disimpan.</p>
    <x-button type="submit" icon="check" size="lg" loading-when="saving['{{ $group }}']" class="w-full sm:w-auto">Simpan</x-button>
</div>
