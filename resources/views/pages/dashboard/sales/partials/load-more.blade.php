<div class="flex justify-center" x-show="hasMore && !initialLoading" x-cloak>
    <x-ui.button variant="secondary" size="lg" icon="chevron-down" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
</div>
