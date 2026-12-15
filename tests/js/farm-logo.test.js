import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { refreshFarmLogo } from '../../resources/js/lib/farm-logo.js';

/**
 * QA (revision 3 follow-up): after uploading a logo on Pengaturan, the sidebar / top-bar logo and the tab icon only
 * changed after a reload. The page swaps every rendered farm logo in place.
 */
function element(tag, attributes = {}) {
    return {
        tagName: tag.toUpperCase(),
        attributes: { ...attributes },
        replacedWith: null,
        setAttribute(name, value) {
            this.attributes[name] = String(value);
        },
        getAttribute(name) {
            return this.attributes[name] ?? null;
        },
        replaceWith(node) {
            this.replacedWith = node;
        },
    };
}

function fakeDocument({ images = [], marks = [], links = [] }) {
    return {
        createElement: (tag) => element(tag),
        querySelectorAll(selector) {
            return { 'img[data-farm-logo]': images, '[data-farm-logo-mark]': marks, 'link[rel="icon"], link[rel="apple-touch-icon"]': links }[selector] ?? [];
        },
    };
}

describe('refreshFarmLogo', () => {
    it('points every rendered logo and the tab icons at the new file', () => {
        const sidebar = element('img', { src: '/storage/settings/old.webp', 'data-farm-logo': '' });
        const icon = element('link', { rel: 'icon', href: '/storage/settings/old.webp' });
        const touch = element('link', { rel: 'apple-touch-icon', href: '/storage/settings/old.webp' });

        refreshFarmLogo('/storage/settings/new.webp', fakeDocument({ images: [sidebar], links: [icon, touch] }));

        assert.equal(sidebar.getAttribute('src'), '/storage/settings/new.webp');
        assert.equal(icon.getAttribute('href'), '/storage/settings/new.webp');
        assert.equal(touch.getAttribute('href'), '/storage/settings/new.webp');
    });

    it('replaces the built-in mark with the uploaded logo', () => {
        const mark = element('svg', { 'data-farm-logo-mark': '', class: 'size-10 shrink-0' });

        refreshFarmLogo('/storage/settings/new.webp', fakeDocument({ marks: [mark] }));

        assert.equal(mark.replacedWith?.tagName, 'IMG');
        assert.equal(mark.replacedWith.getAttribute('src'), '/storage/settings/new.webp');
        assert.equal(mark.replacedWith.getAttribute('data-farm-logo'), '');
    });

    it('falls back to the built-in icon after the logo is removed', () => {
        const sidebar = element('img', { src: '/storage/settings/old.webp', 'data-farm-logo': '' });
        const icon = element('link', { rel: 'icon', href: '/storage/settings/old.webp' });

        refreshFarmLogo(null, fakeDocument({ images: [sidebar], links: [icon] }));

        assert.equal(sidebar.getAttribute('src'), '/icons/icon.svg');
        assert.equal(icon.getAttribute('href'), '/icons/icon.svg');
    });
});
