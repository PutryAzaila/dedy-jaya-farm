import { api, latest } from '../lib/api';
import { notify } from '../lib/notify';
import * as fmt from '../lib/format';
import { SEARCH_DELAY, createSearch, normalizeTerm } from '../lib/debounce';
import { closeLayer, closeLayersAbove, closeTopLayer, hasLayerAbove, openLayer } from '../lib/layers';

const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/**
 * Shared Alpine components / directives / magics used by public site and dashboard.
 */
export function registerComponents(Alpine) {
    /** $fmt.rupiah(…), $fmt.formatDate(…), $fmt.terbilang(…) etc. inside templates. */
    Alpine.magic('fmt', () => fmt);
    Alpine.magic('api', () => api);
    Alpine.magic('notify', () => notify);
    /** $clipboard('text', 'Tautan disalin') → Promise<boolean> */
    Alpine.magic('clipboard', () => copyText);

    /**
     * x-reveal="delayMs" — fade/slide in when scrolled into view (motion-safe, no-JS safe).
     * x-reveal.stagger on a parent reveals direct children with 70ms stagger.
     */
    Alpine.directive('reveal', (el, { expression, modifiers }, { evaluate, cleanup }) => {
        if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
            return;
        }

        const targets = modifiers.includes('stagger') ? [...el.children] : [el];
        const baseDelay = expression ? Number(evaluate(expression)) || 0 : 0;

        targets.forEach((target, index) => {
            target.dataset.reveal = 'hidden';
            target.style.setProperty('--reveal-delay', `${baseDelay + (modifiers.includes('stagger') ? index * 70 : 0)}ms`);
        });

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.dataset.reveal = 'shown';
                        observer.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
        );

        targets.forEach((target) => observer.observe(target));
        cleanup(() => observer.disconnect());
    });

    /**
     * x-confirm="{ title, message, confirmText, tone, details, reason }" — ask before the element's action runs.
     * <form>: intercepts submit, then re-submits (keeps the submitter). <a>/<button>: intercepts the click
     * (capture phase, before any @click on the element), then clicks again so every handler runs as usual.
     * With `reason`, dispatches a bubbling `confirmed` event { reason } first and adds a hidden input to forms.
     * A plain string is used as the title. API reference: <x-ui.confirm-dialog>.
     */
    Alpine.directive('confirm', (el, { expression }, { evaluateLater, cleanup }) => {
        const readOptions = evaluateLater(expression || '{}');
        const isForm = el.tagName === 'FORM';
        let bypass = false;

        const options = () =>
            new Promise((resolve) => {
                readOptions((value) => resolve(typeof value === 'string' ? { title: value } : { ...(value ?? {}) }));
            });

        const addReasonInput = (form, name, reason) => {
            if (!form) {
                return;
            }

            let input = form.querySelector(`input[type="hidden"][name="${CSS.escape(name)}"][data-confirm-reason]`);

            if (!input) {
                input = Object.assign(document.createElement('input'), { type: 'hidden', name });
                input.dataset.confirmReason = '';
                form.appendChild(input);
            }

            input.value = reason;
        };

        const handler = async (event) => {
            if (bypass) {
                bypass = false;

                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            const config = await options();
            const store = Alpine.store('confirm');
            let reason = null;

            if (config.reason) {
                reason = await store.askReason(config);

                if (reason === null) {
                    return;
                }
            } else if (!(await store.ask(config))) {
                return;
            }

            el.dispatchEvent(new CustomEvent('confirmed', { bubbles: true, detail: { reason } }));

            if (reason !== null) {
                addReasonInput(isForm ? el : el.form, config.reason?.name ?? 'reason', reason);
            }

            bypass = true;

            if (isForm) {
                el.requestSubmit(event.submitter && el.contains(event.submitter) ? event.submitter : undefined);
            } else {
                el.click();
            }

            bypass = false;
        };

        const type = isForm ? 'submit' : 'click';
        el.addEventListener(type, handler, { capture: true });
        cleanup(() => el.removeEventListener(type, handler, { capture: true }));
    });

    /**
     * x-scroll-row — pair with the `scroll-row` utility. Toggles data-fade-start / data-fade-end so the edge fade
     * only shows where more chips are hidden, and scrolls the active child (aria-current / aria-selected / aria-checked) into view.
     */
    Alpine.directive('scroll-row', (el, _directive, { cleanup }) => {
        const update = () => {
            const max = el.scrollWidth - el.clientWidth;
            el.toggleAttribute('data-fade-start', el.scrollLeft > 4);
            el.toggleAttribute('data-fade-end', max - el.scrollLeft > 4);
        };
        const revealActive = () => {
            const active = el.querySelector('[aria-current="page"], [aria-current="true"], [aria-selected="true"], [aria-checked="true"]');

            if (active && el.scrollWidth > el.clientWidth) {
                el.scrollLeft = Math.max(0, active.offsetLeft - el.offsetLeft - 16);
            }
        };
        const observer = 'ResizeObserver' in window ? new ResizeObserver(update) : null;

        el.addEventListener('scroll', update, { passive: true });
        observer?.observe(el);
        requestAnimationFrame(() => {
            revealActive();
            update();
        });

        cleanup(() => {
            el.removeEventListener('scroll', update);
            observer?.disconnect();
        });
    });

    /**
     * Rupiah input mask with terbilang.
     * <div x-data="rupiahInput({ value: 25000000 })"> <input x-bind="field" …> <input type="hidden" name="price" :value="raw"> <p x-text="words"></p>
     */
    Alpine.data('rupiahInput', ({ value = null, max = 999999999999 } = {}) => ({
        raw: fmt.parseRupiah(value),
        get display() {
            return this.raw === null ? '' : fmt.number(this.raw);
        },
        get words() {
            return this.raw ? fmt.terbilangRupiah(this.raw) : '';
        },
        get formatted() {
            return fmt.rupiah(this.raw);
        },
        field: {
            inputmode: 'numeric',
            autocomplete: 'off',
            [':value']() {
                return this.display;
            },
            ['@input'](event) {
                const input = event.target;
                const digitsBeforeCaret = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D/g, '').length;
                let parsed = fmt.parseRupiah(input.value);

                if (parsed !== null && parsed > max) {
                    parsed = max;
                }

                this.raw = parsed;
                input.value = this.display;

                let caret = 0;
                let seen = 0;

                while (caret < input.value.length && seen < digitsBeforeCaret) {
                    if (/\d/.test(input.value[caret])) {
                        seen++;
                    }

                    caret++;
                }

                input.setSelectionRange?.(caret, caret);
                this.$dispatch('rupiah-change', { value: this.raw });
            },
        },
        set(amount) {
            this.raw = fmt.parseRupiah(amount);
        },
    }));

    /**
     * Debounced live search against the API (shared helper: 300 ms pause, aborts stale requests, min length,
     * repeated queries are not re-sent).
     * x-data="debouncedSearch({ url: 'search/suggest', param: 'q', minLength: 2, syncUrl: true })"
     * <input x-model="q" @input="onInput()"> → results, meta, loading, error, hasSearched
     * Also dispatches 'search-results' with {q, response}.
     */
    Alpine.data('debouncedSearch', ({ url, param = 'q', delay = SEARCH_DELAY, minLength = 1, params = {}, syncUrl = false, initial = '' } = {}) => {
        let component = null;
        const search = createSearch({
            delay,
            minLength,
            request: (term, signal) => api.get(url, { ...params, [param]: term }, { signal, silent: true }),
            onPendingChange: (busy) => component && (component.loading = busy),
        });

        return {
            q: initial || (syncUrl ? new URL(window.location.href).searchParams.get(param) ?? '' : ''),
            results: [],
            meta: null,
            loading: false,
            error: null,
            hasSearched: false,

            init() {
                component = this;

                if (normalizeTerm(this.q).length >= minLength) {
                    this.run({ immediate: true });
                }
            },

            destroy() {
                search.cancel();
            },

            onInput() {
                this.run();
            },

            clear() {
                search.cancel();
                this.q = '';
                this.results = [];
                this.meta = null;
                this.hasSearched = false;
                this.syncToUrl();
            },

            syncToUrl() {
                if (!syncUrl) {
                    return;
                }

                const current = new URL(window.location.href);
                this.q ? current.searchParams.set(param, this.q) : current.searchParams.delete(param);
                window.history.replaceState({}, '', current);
            },

            async run({ immediate = false } = {}) {
                this.syncToUrl();
                this.error = null;

                try {
                    const result = await search.run(this.q, { immediate });

                    if (!result || result.duplicate) {
                        return;
                    }

                    if (result.short) {
                        this.results = [];
                        this.meta = null;
                        this.hasSearched = false;

                        return;
                    }

                    const response = result.data;
                    this.results = response?.data ?? response ?? [];
                    this.meta = response?.meta ?? null;
                    this.hasSearched = true;
                    this.$dispatch('search-results', { q: result.term, response });
                } catch (error) {
                    if (!error?.isAbort) {
                        this.error = 'Pencarian gagal. Periksa koneksi lalu coba lagi.';
                    }
                }
            },
        };
    });

    /**
     * Paginated list with skeleton / empty / error states and "Muat lagi".
     * Works with Laravel resource pagination (links.next / meta.next_cursor).
     *
     * x-data="infiniteList({ url: 'animals', params: { status: 'active' }, auto: false })"
     * State: items, initialLoading, loadingMore, error, hasMore, isEmpty, total.
     * Methods: reload(), more(), retry(), setParams({...}), remove(id), prepend(item), replace(item).
     * Sentinel for auto-loading: <div x-intersect.margin.400px="auto && more()"></div>
     */
    Alpine.data('infiniteList', ({ url, params = {}, auto = false, immediate = true, key = 'id' } = {}) => ({
        items: [],
        params: { ...params },
        auto,
        nextUrl: null,
        total: null,
        initialLoading: immediate,
        loadingMore: false,
        error: null,
        fetcher: latest(),

        init() {
            if (immediate) {
                this.reload();
            }
        },

        get hasMore() {
            return this.nextUrl !== null;
        },
        get isEmpty() {
            return !this.initialLoading && !this.error && this.items.length === 0;
        },
        get busy() {
            return this.initialLoading || this.loadingMore;
        },

        setParams(next) {
            this.params = { ...this.params, ...next };
            this.reload();
        },

        async reload() {
            this.initialLoading = true;
            this.items = [];
            this.nextUrl = null;
            await this.fetchPage(url, this.params, true);
        },

        async more() {
            if (!this.hasMore || this.busy) {
                return;
            }

            this.loadingMore = true;
            await this.fetchPage(this.nextUrl, null, false);
        },

        retry() {
            return this.items.length ? this.more() : this.reload();
        },

        async fetchPage(target, query, replace) {
            this.error = null;

            try {
                const response = await this.fetcher(target, query, { silent: true });
                const rows = response?.data ?? [];
                this.items = replace ? rows : [...this.items, ...rows];
                this.total = response?.meta?.total ?? this.total;
                this.nextUrl = response?.links?.next ?? null;
                this.$dispatch('list-loaded', { response, items: this.items });
            } catch (error) {
                if (error.isAbort) {
                    return;
                }

                this.error = error.isNetwork || error.isTimeout ? 'Koneksi bermasalah. Periksa sinyal lalu coba lagi.' : 'Data gagal dimuat.';
            } finally {
                this.initialLoading = false;
                this.loadingMore = false;
            }
        },

        remove(id) {
            this.items = this.items.filter((item) => item[key] !== id);
        },
        prepend(item) {
            this.items = [item, ...this.items];
        },
        replace(item) {
            this.items = this.items.map((existing) => (existing[key] === item[key] ? item : existing));
        },
    }));

    /**
     * Named modal / bottom sheet. Open from anywhere: $dispatch('open-modal', 'name') / window event.
     * x-data="overlay({ name: 'catat-timbang' })"; template uses x-trap.noscroll.inert="open".
     * Registers in the overlay layer stack, so backdrop clicks and Esc are ignored while an inner layer
     * (listbox popover, search suggestions, confirm dialog) is open on top of it.
     */
    Alpine.data('overlay', ({ name, open = false } = {}) => ({
        name,
        open,
        payload: null,
        backdropPressed: false,

        get layerId() {
            return `modal:${this.name}`;
        },

        init() {
            if (this.open) {
                openLayer(this.layerId, () => this.close());
            }
        },

        destroy() {
            closeLayer(this.layerId);
        },

        show(payload = null) {
            this.payload = payload;
            // Another open modal made its siblings inert, including this one's teleported root.
            document.querySelector(`[data-overlay-root="${CSS.escape(this.name)}"]`)?.removeAttribute('inert');
            this.open = true;
            openLayer(this.layerId, () => this.close());
        },
        close() {
            closeLayersAbove(this.layerId);
            closeLayer(this.layerId);

            if (!this.open) {
                return;
            }

            this.open = false;
            this.$dispatch('overlay-closed', { name: this.name });
        },
        /**
         * Decide at pointerdown: focus moves (and an inner listbox closes on focusout) before the click arrives,
         * so the layer check must happen now, not on click.
         */
        onBackdropPress() {
            this.backdropPressed = !hasLayerAbove(this.layerId);
        },
        onBackdropClick() {
            const pressed = this.backdropPressed;
            this.backdropPressed = false;

            if (pressed && !hasLayerAbove(this.layerId)) {
                this.close();
            }
        },
        onEscape() {
            if (hasLayerAbove(this.layerId)) {
                closeTopLayer();

                return;
            }

            this.close();
        },
        onOpenEvent(event) {
            const detail = event.detail;
            const target = typeof detail === 'string' ? detail : detail?.name;

            if (target === this.name) {
                this.show(typeof detail === 'object' ? (detail.payload ?? null) : null);
            }
        },
        onCloseEvent(event) {
            const target = typeof event.detail === 'string' ? event.detail : event.detail?.name;

            if (!target || target === this.name) {
                this.close();
            }
        },
    }));

    /**
     * Animated number (motion-safe). x-data="countUp({ to: 128, format: 'number'|'rupiah'|'rupiahShort'|'kg' })"
     * x-intersect.once="start()" x-text="text"
     */
    Alpine.data('countUp', ({ to = 0, duration = 1200, format = 'number', decimals = 0 } = {}) => ({
        current: prefersReducedMotion() ? Number(to) : 0,
        target: Number(to),
        started: false,
        get text() {
            const value = decimals ? Number(this.current.toFixed(decimals)) : Math.round(this.current);

            return { rupiah: fmt.rupiah, rupiahShort: fmt.rupiahShort, kg: fmt.kg }[format]?.(value) ?? fmt.number(value);
        },
        start() {
            if (this.started || prefersReducedMotion()) {
                this.current = this.target;

                return;
            }

            this.started = true;
            const begin = performance.now();
            const step = (now) => {
                const progress = Math.min(1, (now - begin) / duration);
                this.current = this.target * (1 - Math.pow(1 - progress, 3));

                if (progress < 1) {
                    requestAnimationFrame(step);
                }
            };
            requestAnimationFrame(step);
        },
        update(next) {
            this.target = Number(next);
            this.started = false;
            this.start();
        },
    }));

    /**
     * Accessible tabs synced with location.hash.
     * x-data="tabs({ tabs: ['ringkasan','timbang'], active: 'ringkasan', hash: true })"
     * Tab button: x-bind="tab('timbang')"; panel: x-bind="panel('timbang')".
     */
    Alpine.data('tabs', ({ tabs = [], active = null, hash = true, id = 'tabs' } = {}) => ({
        tabs,
        active: active ?? tabs[0] ?? null,

        init() {
            const fromHash = window.location.hash.replace('#', '');

            if (hash && this.tabs.includes(fromHash)) {
                this.active = fromHash;
            }

            if (hash) {
                window.addEventListener('hashchange', () => {
                    const next = window.location.hash.replace('#', '');

                    if (this.tabs.includes(next)) {
                        this.active = next;
                    }
                });
            }
        },

        select(name, focus = false) {
            this.active = name;

            if (hash) {
                window.history.replaceState({}, '', `#${name}`);
            }

            this.$dispatch('tab-changed', { name });

            if (focus) {
                this.$nextTick(() => document.getElementById(`${id}-tab-${name}`)?.focus());
            }
        },

        isActive(name) {
            return this.active === name;
        },

        tab(name) {
            return {
                id: `${id}-tab-${name}`,
                role: 'tab',
                type: 'button',
                [':aria-selected']: () => String(this.active === name),
                [':tabindex']: () => (this.active === name ? 0 : -1),
                ['aria-controls']: `${id}-panel-${name}`,
                ['@click']: () => this.select(name),
                ['@keydown.right.prevent']: () => this.select(this.tabs[(this.tabs.indexOf(name) + 1) % this.tabs.length], true),
                ['@keydown.left.prevent']: () =>
                    this.select(this.tabs[(this.tabs.indexOf(name) - 1 + this.tabs.length) % this.tabs.length], true),
                ['@keydown.home.prevent']: () => this.select(this.tabs[0], true),
                ['@keydown.end.prevent']: () => this.select(this.tabs[this.tabs.length - 1], true),
            };
        },

        panel(name) {
            return {
                id: `${id}-panel-${name}`,
                role: 'tabpanel',
                tabindex: 0,
                ['aria-labelledby']: `${id}-tab-${name}`,
                ['x-show']: () => this.active === name,
            };
        },
    }));

    /** x-data="copyButton({ text: 'https://…', message: 'Tautan disalin' })" @click="copy()" — `copied` flag for 2s. */
    Alpine.data('copyButton', ({ text = '', message = 'Berhasil disalin' } = {}) => ({
        copied: false,
        async copy(value = null) {
            if (await copyText(value ?? text, message)) {
                this.copied = true;
                setTimeout(() => (this.copied = false), 2000);
            }
        },
    }));

    /** x-data="shareButton({ title, text, url })" @click="share()" — Web Share API, falls back to copying the link. */
    Alpine.data('shareButton', ({ title = document.title, text = '', url = window.location.href } = {}) => ({
        canNativeShare: typeof navigator.share === 'function',
        async share() {
            if (this.canNativeShare) {
                try {
                    await navigator.share({ title, text, url });

                    return;
                } catch (error) {
                    if (error?.name === 'AbortError') {
                        return;
                    }
                }
            }

            await copyText(url, 'Tautan disalin. Tempel di WhatsApp untuk dibagikan.');
        },
    }));
}

/** Copy text to clipboard with toast feedback. Falls back to execCommand for old WebViews. */
export async function copyText(text, message = 'Berhasil disalin') {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
        } else {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            area.remove();
        }

        notify.success(message);

        return true;
    } catch {
        notify.error('Gagal menyalin. Tekan lama pada teks untuk menyalin manual.');

        return false;
    }
}
