/**
 * Page transitions fallback (revision 3 · G1).
 *
 * Browsers with cross-document View Transitions animate navigation from CSS alone (`@view-transition` in
 * app.css). Everything else gets `html.vt-fallback` from the inline <head> script: the content fades in on
 * load (CSS) and, set up here, fades out for at most LEAVE_DELAY_MS after a same-origin link click.
 *
 * Skipped for: reduced motion, modified clicks (new tab/window), non-left buttons, target≠_self, downloads,
 * same-page hash links, other origins / protocols, links with [data-no-transition], and clicks that another
 * handler already handled (defaultPrevented, e.g. x-confirm or @click.prevent).
 */
export const LEAVE_DELAY_MS = 120;

const LEAVING_CLASS = 'vt-leaving';

/** True when the link click should get the fade-out before navigating. */
export function shouldAnimateLink(event, link, location = window.location) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return false;
    }

    if (!link || link.hasAttribute('download') || link.closest('[data-no-transition]')) {
        return false;
    }

    const target = link.getAttribute('target');

    if (target && target !== '_self') {
        return false;
    }

    let url;

    try {
        url = new URL(link.href, location.href);
    } catch {
        return false;
    }

    if (!['http:', 'https:'].includes(url.protocol) || url.origin !== location.origin) {
        return false;
    }

    const samePage = url.pathname === location.pathname && url.search === location.search;

    return !(samePage && (url.hash !== '' || link.getAttribute('href')?.startsWith('#')));
}

export function setupPageTransitions() {
    const root = document.documentElement;

    if (!root.classList.contains('vt-fallback') || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let leaving = false;

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

        if (leaving || !shouldAnimateLink(event, link)) {
            return;
        }

        event.preventDefault();
        leaving = true;
        root.classList.add(LEAVING_CLASS);
        window.setTimeout(() => window.location.assign(link.href), LEAVE_DELAY_MS);
    });

    // Back/forward cache restores the faded-out page: show it again.
    window.addEventListener('pageshow', () => {
        leaving = false;
        root.classList.remove(LEAVING_CLASS);
    });
}
