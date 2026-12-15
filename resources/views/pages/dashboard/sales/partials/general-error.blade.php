<template x-if="generalError">
    <div class="flex gap-3 rounded-2xl bg-danger-50 p-4 text-danger-700 ring-1 ring-inset ring-danger-100" role="alert">
        <x-ui.icon name="alert" class="mt-0.5 size-6 shrink-0" />
        <p class="font-semibold" x-text="generalError"></p>
    </div>
</template>
