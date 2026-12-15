/**
 * Per-page modules keyed by <body data-page="name">.
 *
 * data-page="public/animal"            → resources/js/pages/public/animal.js
 * data-page="dashboard/animals/index" → resources/js/pages/dashboard/animals/index.js
 *
 * A page module exports `default function init(Alpine)`; it runs BEFORE Alpine.start(),
 * so it may register Alpine.data()/stores used by the page markup.
 */
const pages = import.meta.glob('../pages/**/*.js');

export async function loadPage(Alpine, name = document.body?.dataset.page) {
    if (!name) {
        return null;
    }

    const loader = pages[`../pages/${name}.js`];

    if (!loader) {
        if (import.meta.env.DEV) {
            console.warn(`[page-loader] Tidak ada modul untuk data-page="${name}"`);
        }

        return null;
    }

    try {
        const module = await loader();

        if (typeof module.default === 'function') {
            await module.default(Alpine);
        }

        return module;
    } catch (error) {
        console.error(`[page-loader] Gagal memuat halaman "${name}"`, error);

        return null;
    }
}
