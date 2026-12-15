{{-- Strength hint under a new-password field. @param field  Alpine expression of the password (default form.password) --}}
@php $field ??= 'form.password'; @endphp
<div class="-mt-3 flex flex-col gap-1.5" x-show="{{ $field }}" x-cloak role="status">
    <div class="grid grid-cols-3 gap-1.5" aria-hidden="true">
        <template x-for="bar in [1, 2, 3]" :key="bar">
            <span class="h-1.5 rounded-full transition-colors"
                :class="passwordStrength({{ $field }}).level >= bar ? (passwordStrength({{ $field }}).level === 1 ? 'bg-danger-600' : (passwordStrength({{ $field }}).level === 2 ? 'bg-warn-600' : 'bg-success-600')) : 'bg-cream-300'"></span>
        </template>
    </div>
    <p class="text-sm font-semibold" :class="passwordStrength({{ $field }}).tone" x-text="passwordStrength({{ $field }}).label"></p>
</div>
