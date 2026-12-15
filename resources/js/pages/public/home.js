/**
 * Home page. The hero search is a plain GET form to /cari (works without JS). When the
 * SEARCH module ships resources/js/components/search-box.js exporting mountSearchBox(form),
 * it is loaded lazily and enhances the form with live suggestions.
 */
const searchBoxModules = import.meta.glob('../../components/search-box.js');

export default async function init(Alpine) {
    const loader = Object.values(searchBoxModules)[0];
    const form = document.getElementById('hero-search');

    if (!loader || !form) {
        return;
    }

    try {
        const module = await loader();
        const register = module.registerSearchBox ?? module.default;

        if (typeof register === 'function') {
            register(Alpine);
        }

        module.mountSearchBox?.(form, Alpine);
    } catch (error) {
        console.error('[home] search box gagal dimuat', error);
    }
}
