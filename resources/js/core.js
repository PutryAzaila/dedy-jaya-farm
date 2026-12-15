import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import intersect from '@alpinejs/intersect';
import persist from '@alpinejs/persist';
import { registerStores } from './alpine/stores';
import { registerComponents } from './alpine/components';
import { loadPage } from './lib/page-loader';

/**
 * Boots Alpine with shared plugins/stores/components, runs optional extra registrations,
 * loads the page module named by <body data-page>, then starts Alpine.
 *
 * @param {(Alpine: import('alpinejs').Alpine) => void} [extend]
 */
export async function startApp(extend = null) {
    window.Alpine = Alpine;

    Alpine.plugin([collapse, focus, intersect, persist]);
    registerStores(Alpine);
    registerComponents(Alpine);
    extend?.(Alpine);

    await loadPage(Alpine);

    Alpine.start();
}
