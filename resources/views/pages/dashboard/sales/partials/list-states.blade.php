{{--
    Skeleton / error / empty / "Muat lagi" states for an `infiniteList` scope.
    @var string $emptyTitle
    @var string $emptyText
    @var string $illustration
--}}
<div x-show="initialLoading" class="grid grid-cols-1 gap-4 lg:grid-cols-2" aria-busy="true">
    <x-ui.skeleton variant="list-item" :count="4" />
</div>

<template x-if="error && !initialLoading">
    <x-ui.card>
        <x-ui.empty-state title="Data gagal dimuat" illustration="broken-fence" compact>
            <span x-text="error"></span>
            <x-slot:actions><x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
    </x-ui.card>
</template>

<template x-if="isEmpty">
    <x-ui.card tone="cream">
        <x-ui.empty-state :title="$emptyTitle" :illustration="$illustration ?? 'empty-box'" compact>
            {{ $emptyText }}
        </x-ui.empty-state>
    </x-ui.card>
</template>
