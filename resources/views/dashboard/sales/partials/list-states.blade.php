{{--
    Skeleton / error / empty / "Muat lagi" states for an `infiniteList` scope.
    @var string $emptyTitle
    @var string $emptyText
    @var string $illustration
--}}
<div x-show="initialLoading" class="grid grid-cols-1 gap-4 lg:grid-cols-2" aria-busy="true">
    <x-skeleton variant="list-item" :count="4" />
</div>

<template x-if="error && !initialLoading">
    <x-card>
        <x-empty-state title="Data gagal dimuat" illustration="broken-fence" compact>
            <span x-text="error"></span>
            <x-slot:actions><x-button icon="refresh" @click="retry()">Coba lagi</x-button></x-slot:actions>
        </x-empty-state>
    </x-card>
</template>

<template x-if="isEmpty">
    <x-card tone="cream">
        <x-empty-state :title="$emptyTitle" :illustration="$illustration ?? 'empty-box'" compact>
            {{ $emptyText }}
        </x-empty-state>
    </x-card>
</template>
