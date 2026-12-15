{{--
    File / photo picker: a big drop zone button (camera or gallery on phones) with previews, file size and remove.
    The real <input type="file"> stays in the form (visually hidden), so normal and FormData submits both work.

    @props
      name, label, id, hint, error, alpineError, required, optional
      accept    string  (default "image/*")
      multiple  bool
      capture   string|null  "environment" to open the rear camera directly on phones
      maxMb     int     client-side size limit per file (default 15)
      existing  string|null  URL of the current image (e.g. saved logo) shown until replaced/removed
      removeName string|null  hidden input set to 1 when the existing file is removed (e.g. "remove_logo")
      shape     square|wide  preview shape (default square)
      cta       string  drop zone title (default "Pilih foto")
    Events: files-change {files: File[], removedExisting?: bool}
    Usage: <x-form.file name="logo" label="Logo" existing="{{ $logoUrl }}" remove-name="remove_logo" hint="PNG atau JPG, maks. 5 MB." :max-mb="5" />
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'accept' => 'image/*',
    'multiple' => false,
    'capture' => null,
    'maxMb' => 15,
    'existing' => null,
    'removeName' => null,
    'shape' => 'square',
    'cta' => null,
    'hint' => null,
    'error' => null,
    'alpineError' => null,
    'required' => false,
    'optional' => false,
])

@php
    $id ??= str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error ??= isset($errors) ? ($errors->first($name) ?: $errors->first($name.'.*')) : null;
    $isImage = str_starts_with($accept, 'image');
    $cta ??= $isImage ? 'Pilih foto' : 'Pilih file';
    $preview = $shape === 'wide' ? 'aspect-video' : 'aspect-square';
@endphp

@php
    // Listeners and class/style go on a wrapper outside the control's Alpine scope (see App\Support\FormControlAttributes).
    [$controlScope, $attributes] = \App\Support\FormControlAttributes::split($attributes);
@endphp
<div {{ $controlScope->class(['min-w-0']) }}>
<div data-form-control="file" x-data="uiFilePicker({ multiple: @js((bool) $multiple), maxMb: @js((int) $maxMb), existing: @js($existing) })" {{ $attributes->class(['min-w-0']) }}>
    <x-form.field :label="$label" :for="$id" :hint="$hint" :error="$error ?: null" :alpine-error="$alpineError" :required="$required" :optional="$optional">
        <input id="{{ $id }}" x-ref="input" type="file" name="{{ $multiple ? rtrim($name, '[]').'[]' : $name }}" accept="{{ $accept }}" class="sr-only"
            @if ($multiple) multiple @endif @if ($capture) capture="{{ $capture }}" @endif @if ($required) required @endif
            @if ($hint) aria-describedby="{{ $id }}-hint" @endif @change="onChange($event)">

        <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,8.5rem),1fr))] gap-3">
            <template x-if="existing && !hasFiles">
                <div class="relative overflow-hidden rounded-control bg-cream-100 ring-1 ring-cream-300 {{ $preview }}">
                    <img :src="existing" alt="File tersimpan" class="size-full object-cover">
                    <button type="button" @click="removeExisting()" class="absolute top-1.5 right-1.5 grid size-11 place-items-center rounded-full bg-white/95 text-danger-700 shadow-card hover:bg-white">
                        <x-ui.icon name="trash" class="size-5" /><span class="sr-only">Hapus file tersimpan</span>
                    </button>
                </div>
            </template>
            <template x-for="(item, index) in files" :key="item.name + index">
                <div class="relative flex flex-col overflow-hidden rounded-control bg-white ring-1 ring-cream-300">
                    <template x-if="item.isImage">
                        <img :src="item.url" :alt="item.name" class="w-full object-cover {{ $preview }}">
                    </template>
                    <template x-if="!item.isImage">
                        <div class="grid place-items-center bg-cream-100 text-brand-700 {{ $preview }}"><x-ui.icon name="image" class="size-10" /></div>
                    </template>
                    <div class="flex min-w-0 flex-col px-3 py-2">
                        <span class="truncate text-sm font-semibold text-ink" x-text="item.name"></span>
                        <span class="text-xs text-ink-muted" x-text="sizeLabel(item.size)"></span>
                    </div>
                    <button type="button" @click="remove(index)" class="absolute top-1.5 right-1.5 grid size-11 place-items-center rounded-full bg-white/95 text-danger-700 shadow-card hover:bg-white">
                        <x-ui.icon name="x" class="size-5" /><span class="sr-only" x-text="`Hapus ${item.name}`"></span>
                    </button>
                </div>
            </template>
            <button type="button" x-show="{{ $multiple ? 'true' : '!hasFiles && !existing' }}" @click="browse()"
                @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onDrop($event)"
                :class="dragging && 'bg-brand-50 border-brand-500'"
                class="flex min-h-36 flex-col items-center justify-center gap-2 rounded-control border-2 border-dashed border-cream-400 bg-cream-50 p-4 text-center transition hover:border-brand-400 hover:bg-brand-50 {{ $multiple ? '' : 'col-span-full sm:col-span-1' }} {{ $preview }}">
                <span class="grid size-12 place-items-center rounded-full bg-brand-100 text-brand-800"><x-ui.icon :name="$isImage ? 'camera' : 'image'" class="size-6" /></span>
                <span class="font-bold text-brand-900">{{ $cta }}</span>
                <span class="text-sm text-ink-muted">{{ $isImage ? 'Kamera atau galeri' : 'Ketuk untuk memilih' }}</span>
            </button>
            <button type="button" x-show="{{ $multiple ? 'false' : 'hasFiles || existing' }}" x-cloak @click="browse()"
                class="flex min-h-12 items-center justify-center gap-2 self-end rounded-control bg-white px-4 font-semibold text-brand-800 ring-1 ring-inset ring-brand-200 hover:bg-brand-50">
                <x-ui.icon name="camera" class="size-5" /> Ganti
            </button>
        </div>
        @if ($removeName)
            <input type="hidden" name="{{ $removeName }}" :value="{{ $existing ? '!existing ? 1 : 0' : '0' }}" value="0">
        @endif
        <p x-show="error" x-cloak class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert"><x-ui.icon name="alert" class="mt-0.5 size-4" /><span x-text="error"></span></p>
    </x-form.field>
</div>
</div>
