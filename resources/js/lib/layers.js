/**
 * Stack of open overlays (modals, sheets, confirm dialog, listbox popovers, suggestion panels).
 * Dependency-free so it can be unit-tested with `node --test`.
 *
 * Only the top-most layer reacts to "outside" clicks and Esc. A modal therefore never closes
 * while a combobox / search suggestion panel inside it is open (revision 3, G6).
 *
 *   openLayer('modal:sales-book', () => this.close());
 *   if (!hasLayerAbove('modal:sales-book')) this.close();   // backdrop click
 *   closeLayer('modal:sales-book');
 */

/** @type {{ id: string, close: (() => void) | null }[]} */
let stack = [];

export function openLayer(id, close = null) {
    stack = stack.filter((layer) => layer.id !== id);
    stack.push({ id, close });
}

export function closeLayer(id) {
    stack = stack.filter((layer) => layer.id !== id);
}

export function topLayer() {
    return stack.at(-1)?.id ?? null;
}

export function isTopLayer(id) {
    return topLayer() === id;
}

/** True when another overlay was opened on top of `id` (e.g. a listbox inside a modal). */
export function hasLayerAbove(id) {
    const index = stack.findIndex((layer) => layer.id === id);

    return index >= 0 && index < stack.length - 1;
}

/** Close (through their handlers) every layer opened on top of `id`, e.g. when a modal closes. */
export function closeLayersAbove(id) {
    const index = stack.findIndex((layer) => layer.id === id);

    if (index < 0) {
        return;
    }

    const above = stack.slice(index + 1).reverse();
    stack = stack.slice(0, index + 1);
    above.forEach((layer) => layer.close?.());
}

/** Close the top-most layer through its handler. Returns false when nothing is open. */
export function closeTopLayer() {
    const top = stack.at(-1);

    if (!top) {
        return false;
    }

    closeLayer(top.id);
    top.close?.();

    return true;
}

export function resetLayers() {
    stack = [];
}
