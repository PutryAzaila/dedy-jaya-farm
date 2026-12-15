/**
 * Swap the farm logo everywhere it is already rendered (sidebar, top bar, tab icon) after an upload or removal on
 * Pengaturan, so the farmer sees the new logo without reloading. Dependency-free for `node --test`.
 *
 * Markup contract (<x-layout.logo>): an uploaded logo is <img data-farm-logo>, the built-in mark is <svg data-farm-logo-mark>.
 */
export const BUILT_IN_ICON = '/icons/icon.svg';

/**
 * @param {string|null} url  new logo URL, or null when the logo was removed
 * @param {Document} [doc]
 */
export function refreshFarmLogo(url, doc = document) {
    const source = url || BUILT_IN_ICON;

    for (const image of doc.querySelectorAll('img[data-farm-logo]')) {
        image.setAttribute('src', source);
    }

    if (url) {
        for (const mark of doc.querySelectorAll('[data-farm-logo-mark]')) {
            const image = doc.createElement('img');
            image.setAttribute('src', url);
            image.setAttribute('alt', '');
            image.setAttribute('width', '40');
            image.setAttribute('height', '40');
            image.setAttribute('class', 'size-10 shrink-0 rounded-xl bg-white object-contain p-0.5 ring-1 ring-black/5');
            image.setAttribute('data-farm-logo', '');
            mark.replaceWith(image);
        }
    }

    for (const link of doc.querySelectorAll('link[rel="icon"], link[rel="apple-touch-icon"]')) {
        link.setAttribute('href', source);
    }
}
