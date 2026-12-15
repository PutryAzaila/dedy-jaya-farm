/**
 * "Kembali ke atas" button for public pages (rendered once by layouts/public.blade.php as [data-back-to-top]).
 *
 * Shown after the visitor has scrolled about 1.5 screens down; a click scrolls smoothly to the top
 * (instantly with reduced motion) and moves focus to the skip-link target so keyboard users land at the top too.
 */
export function setupBackToTop() {
    const button = document.querySelector('[data-back-to-top]');

    if (!button) {
        return;
    }

    let visible = false;
    let ticking = false;

    const update = () => {
        ticking = false;
        const shouldShow = window.scrollY > window.innerHeight * 1.5;

        if (shouldShow !== visible) {
            visible = shouldShow;
            button.dataset.visible = String(visible);
            button.toggleAttribute('inert', !visible);
            button.setAttribute('aria-hidden', String(!visible));
        }
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        },
        { passive: true },
    );

    button.addEventListener('click', () => {
        const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        document.getElementById('konten')?.focus({ preventScroll: true });
    });

    update();
}
