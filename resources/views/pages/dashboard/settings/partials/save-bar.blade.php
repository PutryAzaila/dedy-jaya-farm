{{--
    Save bar for one settings form. Appears only while the form has unsaved changes (the dashboard tab bar is hidden
    on this page, so nothing covers it). @param group  SettingsGroup slug
--}}
<div x-show="isDirty('{{ $group }}')" x-cloak x-transition.opacity>
    <x-ui.sticky-actions align="between" class="!mt-2 items-stretch sm:items-center" role="region" aria-label="Simpan perubahan">
        <p class="flex items-center gap-2 text-base font-semibold text-warn-700 sm:mr-auto" role="status">
            <x-ui.icon name="alert" class="size-5 shrink-0" /> Perubahan belum disimpan
        </p>
        <x-ui.button type="button" variant="ghost" @click="resetForm('{{ $group }}')">Batalkan</x-ui.button>
        <x-ui.button type="submit" icon="check" size="lg" loading-when="saving['{{ $group }}']">Simpan</x-ui.button>
    </x-ui.sticky-actions>
</div>
