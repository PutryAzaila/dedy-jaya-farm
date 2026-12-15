/**
 * Smooth open/close for every native <details> accordion (FAQ, health history, help panels…).
 *
 * One delegated click listener on the document, so <details> rendered later by Alpine work too.
 * The element keeps its native semantics (keyboard, `open` attribute, `toggle` event); only the height
 * change is animated with the Web Animations API. Skipped when the visitor prefers reduced motion,
 * or for an element marked <details data-no-animate>.
 */

const DURATION_OPEN = 260;
const DURATION_CLOSE = 200;
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

/** @type {WeakMap<HTMLDetailsElement, Animation>} */
const running = new WeakMap();

const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

/** Height of the element when only its <summary> shows (border-box, as Tailwind's preflight sets). */
function closedHeight(details, summary) {
    const style = window.getComputedStyle(details);
    const edges = ['paddingTop', 'paddingBottom', 'borderTopWidth', 'borderBottomWidth'].reduce((total, key) => total + (parseFloat(style[key]) || 0), 0);

    return summary.offsetHeight + edges;
}

function animate(details, from, to, duration, onFinish) {
    running.get(details)?.cancel();

    details.style.overflow = 'hidden';

    const animation = details.animate({ height: [`${from}px`, `${to}px`] }, { duration, easing: EASING });
    running.set(details, animation);

    const cleanUp = () => {
        if (running.get(details) !== animation) {
            return;
        }

        running.delete(details);
        details.style.overflow = '';
    };

    animation.onfinish = () => {
        onFinish?.();
        cleanUp();
    };
    animation.oncancel = cleanUp;
}

function toggle(details, summary) {
    const current = details.getBoundingClientRect().height;
    const isClosing = details.open && details.dataset.closing !== 'true';

    if (isClosing) {
        details.dataset.closing = 'true';
        animate(details, current, closedHeight(details, summary), DURATION_CLOSE, () => {
            details.open = false;
            delete details.dataset.closing;
        });

        return;
    }

    delete details.dataset.closing;
    details.open = true;

    const target = details.scrollHeight;

    // Fade the body in while the box grows, so text does not appear clipped mid-way.
    [...details.children]
        .filter((child) => child !== summary)
        .forEach((child) => child.animate({ opacity: [0, 1], transform: ['translateY(-4px)', 'none'] }, { duration: DURATION_OPEN, easing: EASING }));

    animate(details, current, target, DURATION_OPEN);
}

export function setupDetailsAnimation(root = document) {
    root.addEventListener('click', (event) => {
        const summary = event.target instanceof Element ? event.target.closest('summary') : null;
        const details = summary?.parentElement;

        if (!(details instanceof HTMLDetailsElement) || summary !== details.querySelector(':scope > summary')) {
            return;
        }

        if (details.hasAttribute('data-no-animate') || prefersReducedMotion() || typeof details.animate !== 'function') {
            return;
        }

        // Links/buttons placed inside the summary keep their own behaviour.
        const interactive = event.target.closest('a, button, input, select, textarea, label');

        if (interactive && interactive !== summary && summary.contains(interactive)) {
            return;
        }

        event.preventDefault();
        toggle(details, summary);
    });
}
