import { api } from '../lib/api';
import { SEARCH_DELAY, createSearch } from '../lib/debounce';
import { closeLayer, openLayer } from '../lib/layers';

/**
 * Smart search typeahead (SEARCH module).
 *
 * Progressive enhancement of a plain GET form to /cari containing an <input name="q">:
 * the form keeps working without JS; with JS it shows completions ("Sapi Limousin"),
 * a few matching animals, "Maksud Anda" typo help, recent searches and example chips.
 *
 * Usage from a page module (runs before Alpine.start()):
 *   import { registerSearchBox, mountSearchBox } from '../../components/search-box';
 *   registerSearchBox(Alpine);
 *   mountSearchBox(document.getElementById('hero-search'));
 *
 * Forms rendered by <x-search.box> carry data-search-box and can be mounted with mountAllSearchBoxes().
 * With data-species-routing (home hero) a search opens /sapi?q= or /kambing?q= for the species found
 * in the words, or asks "Cari di Sapi / Cari di Kambing" (markup in <x-search.box species-routing>).
 */

const RECENT_KEY = 'djf-recent-searches';
const RECENT_LIMIT = 5;
const MIN_LENGTH = 2;
const DEFAULT_EXAMPLES = ['kambing PE jantan', 'sapi qurban di bawah 25jt', 'sapi limousin', 'kambing 3 jutaan'];

let registered = false;
let counter = 0;

function readRecent() {
    try {
        const stored = JSON.parse(window.localStorage.getItem(RECENT_KEY) ?? '[]');

        return Array.isArray(stored) ? stored.filter((item) => typeof item === 'string') : [];
    } catch {
        return [];
    }
}

function writeRecent(list) {
    try {
        window.localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, RECENT_LIMIT)));
    } catch {
        // Private mode / storage full: recent searches are a nicety only.
    }
}

/** Remember a search the visitor actually ran (newest first, no duplicates). */
export function rememberSearch(query) {
    const value = String(query ?? '').trim().slice(0, 100);

    if (value.length < MIN_LENGTH) {
        return;
    }

    writeRecent([value, ...readRecent().filter((item) => item.toLowerCase() !== value.toLowerCase())]);
}

export function searchUrl(query) {
    const url = new URL('/cari', window.location.origin);

    if (query) {
        url.searchParams.set('q', query);
    }

    return url.toString();
}

const SPECIES_PATHS = { cow: '/sapi', goat: '/kambing' };

/** /sapi?q=… or /kambing?q=… for a species value ("cow" | "goat"). */
export function speciesUrl(species, query) {
    const url = new URL(SPECIES_PATHS[species] ?? '/sapi', window.location.origin);

    if (query) {
        url.searchParams.set('q', query);
    }

    return url.toString();
}

export function registerSearchBox(Alpine) {
    if (registered) {
        return;
    }

    registered = true;

    Alpine.data('searchBox', ({ initial = '', examples = DEFAULT_EXAMPLES, panelId = 'saran-pencarian', speciesRouting = false } = {}) => {
        let component = null;
        const suggestions = createSearch({
            delay: SEARCH_DELAY,
            minLength: MIN_LENGTH,
            request: (term, signal) => api.get('search/suggest', { q: term }, { signal, silent: true }),
            onPendingChange: (busy) => component && (component.loading = busy),
        });

        return {
            q: initial,
            panelId,
            examples,
            open: false,
            loading: false,
            failed: false,
            active: -1,
            completions: [],
            animals: [],
            suggestion: null,
            recent: readRecent(),
            speciesRouting,
            /** Species detected for the last suggested term: { term, species, counts, url }. */
            detected: null,
            choosing: false,

            init() {
                component = this;
                this.$watch('panelVisible', (visible) => (visible ? openLayer(this.panelId, () => this.close()) : closeLayer(this.panelId)));
            },

            destroy() {
                suggestions.cancel();
                closeLayer(this.panelId);
            },

            get trimmed() {
                return this.q.trim();
            },

            get isShort() {
                return this.trimmed.length < MIN_LENGTH;
            },

            /** Keyboard-navigable options, in on-screen order. */
            get options() {
                if (this.isShort) {
                    return this.recent.map((query) => ({ label: query, url: searchUrl(query) }));
                }

                return [
                    ...(this.suggestion ? [{ label: this.suggestion, url: searchUrl(this.suggestion) }] : []),
                    ...this.completions.map((item) => ({ label: item.label, url: item.url })),
                    ...this.animals.map((animal) => ({ label: animal.display_name, url: animal.url })),
                    { label: this.trimmed, url: this.detectedFor(this.trimmed)?.url ?? searchUrl(this.trimmed) },
                ];
            },

            /** Detection result for exactly this text, if the typeahead already asked the server. */
            detectedFor(term) {
                return this.detected && this.detected.term.toLowerCase() === term.replace(/\s+/g, ' ').trim().toLowerCase() ? this.detected : null;
            },

            countLabel(species) {
                const count = this.detected?.counts?.[species];

                return typeof count === 'number' ? `${count} cocok` : '';
            },

            goSpecies(species) {
                this.choosing = false;
                this.go(speciesUrl(species, this.trimmed), this.trimmed);
            },

            /**
             * Hero search: open /sapi?q= or /kambing?q= for the species found in the words (or the only species
             * with matches), or ask "Cari di Sapi / Cari di Kambing" when the words name none. Falls back to /cari (the
             * server picks) when the detection request fails.
             */
            async routeBySpecies() {
                let detected = this.detectedFor(this.trimmed);

                if (!detected) {
                    try {
                        const result = await suggestions.run(this.q, { immediate: true });

                        if (result && !result.short) {
                            this.applySuggestions(result);
                        }
                    } catch {
                        // handled below: let the server decide
                    }

                    detected = this.detectedFor(this.trimmed);
                }

                if (!detected) {
                    this.go(searchUrl(this.trimmed));

                    return;
                }

                // The words name a species, or only one species has matches (e.g. a tag number): nothing to choose.
                const withMatches = Object.keys(SPECIES_PATHS).filter((species) => (detected.counts?.[species] ?? 0) > 0);
                const target = detected.species ?? (withMatches.length === 1 ? withMatches[0] : null);

                if (target) {
                    this.go(speciesUrl(target, this.trimmed));

                    return;
                }

                this.open = false;
                this.choosing = true;
                this.$nextTick(() => this.$root.querySelector('[data-species-choice] button')?.focus());
            },

            get panelVisible() {
                if (!this.open) {
                    return false;
                }

                return this.isShort ? this.recent.length > 0 || this.examples.length > 0 : true;
            },

            get hasResults() {
                return this.completions.length > 0 || this.animals.length > 0 || Boolean(this.suggestion);
            },

            optionId(index) {
                return `${this.panelId}-opsi-${index}`;
            },

            indexOf(kind, position) {
                const offsets = {
                    suggestion: 0,
                    completion: this.suggestion ? 1 : 0,
                    animal: (this.suggestion ? 1 : 0) + this.completions.length,
                    all: (this.suggestion ? 1 : 0) + this.completions.length + this.animals.length,
                    recent: 0,
                };

                return offsets[kind] + position;
            },

            onFocus() {
                this.recent = readRecent();
                this.open = true;
            },

            onInput() {
                this.open = true;
                this.active = -1;
                this.choosing = false;

                if (this.isShort) {
                    suggestions.cancel();
                    this.completions = [];
                    this.animals = [];
                    this.suggestion = null;

                    return;
                }

                this.fetchSuggestions();
            },

            async fetchSuggestions() {
                this.failed = false;

                try {
                    const result = await suggestions.run(this.q);

                    if (!result || result.short || result.duplicate) {
                        return;
                    }

                    this.applySuggestions(result);
                } catch (error) {
                    if (!error?.isAbort) {
                        this.failed = true;
                    }
                }
            },

            applySuggestions(result) {
                const data = result.data?.data ?? {};
                this.completions = data.completions ?? [];
                this.animals = data.animals ?? [];
                this.suggestion = data.suggestion && data.suggestion !== result.term.toLowerCase() ? data.suggestion : null;
                this.detected = { term: result.term, species: data.species ?? null, counts: data.species_counts ?? {}, url: data.search_url ?? searchUrl(result.term) };
            },

            move(step) {
                if (!this.panelVisible) {
                    this.open = true;

                    return;
                }

                const total = this.options.length;

                if (total === 0) {
                    return;
                }

                this.active = (this.active + step + total) % total;
                this.$nextTick(() => document.getElementById(this.optionId(this.active))?.scrollIntoView({ block: 'nearest' }));
            },

            go(url, query = null) {
                rememberSearch(query ?? this.trimmed);
                this.open = false;
                window.location.assign(url);
            },

            useQuery(query) {
                this.q = query;

                if (this.speciesRouting) {
                    this.routeBySpecies();

                    return;
                }

                this.go(searchUrl(query), query);
            },

            onSubmit(event) {
                const option = this.active >= 0 ? this.options[this.active] : null;

                if (option) {
                    event.preventDefault();
                    this.go(option.url, this.isShort ? option.label : this.trimmed);

                    return;
                }

                if (this.trimmed === '') {
                    event.preventDefault();
                    this.$refs.input?.focus();

                    return;
                }

                if (this.speciesRouting) {
                    event.preventDefault();
                    this.routeBySpecies();

                    return;
                }

                rememberSearch(this.trimmed);
            },

            clearRecent() {
                writeRecent([]);
                this.recent = [];
                this.$refs.input?.focus();
            },

            close() {
                this.open = false;
                this.active = -1;
                this.choosing = false;
            },
        };
    });
}

/** Suggestion panel markup (Alpine directives, evaluated inside the searchBox scope). */
function panelMarkup(panelId) {
    const item = 'focus-ring flex min-h-12 w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-ink transition hover:bg-brand-50 aria-selected:bg-brand-50 aria-selected:ring-2 aria-selected:ring-brand-300';
    const heading = 'px-3 pt-3 pb-1 text-xs font-bold tracking-wide text-ink-soft uppercase';
    const searchIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5 shrink-0 text-ink-soft"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
    const clockIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5 shrink-0 text-ink-soft"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

    return `
<div id="${panelId}" x-show="panelVisible" x-cloak role="listbox" aria-label="Saran pencarian"
    x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="absolute inset-x-0 top-full z-50 mt-2 max-h-[min(70vh,32rem)] overflow-y-auto overscroll-contain rounded-2xl bg-white p-2 text-left text-base text-ink shadow-lift ring-1 ring-brand-900/10">

    <template x-if="isShort">
        <div>
            <template x-if="recent.length">
                <div>
                    <div class="flex items-center justify-between">
                        <p class="${heading}">Pencarian terakhir</p>
                        <button type="button" @click="clearRecent()" class="focus-ring min-h-10 rounded-lg px-3 text-sm font-semibold text-ink-muted underline underline-offset-4 hover:text-brand-900">Hapus</button>
                    </div>
                    <template x-for="(query, index) in recent" :key="query">
                        <button type="button" role="option" :id="optionId(indexOf('recent', index))" :aria-selected="(active === indexOf('recent', index)).toString()"
                            @click="useQuery(query)" class="${item}">${clockIcon}<span class="truncate" x-text="query"></span></button>
                    </template>
                </div>
            </template>
            <template x-if="examples.length">
                <div>
                    <p class="${heading}">Contoh pencarian</p>
                    <div class="flex flex-wrap gap-2 px-3 pb-3 pt-1">
                        <template x-for="example in examples" :key="example">
                            <button type="button" @click="useQuery(example)"
                                class="focus-ring min-h-11 rounded-full bg-cream-100 px-4 text-sm font-semibold text-brand-900 ring-1 ring-brand-900/10 transition hover:bg-brand-50" x-text="example"></button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <template x-if="!isShort">
        <div>
            <p class="sr-only" role="status" aria-live="polite"
                x-text="loading ? 'Mencari saran…' : (failed ? 'Saran tidak bisa dimuat.' : (hasResults ? (completions.length + animals.length + (suggestion ? 1 : 0)) + ' saran tersedia. Pakai panah atas dan bawah untuk memilih.' : 'Belum ada saran.'))"></p>
            <div x-show="loading && !hasResults" class="flex flex-col gap-2 p-2" aria-busy="true">
                <div class="skeleton h-10 w-full"></div>
                <div class="skeleton h-10 w-4/5"></div>
                <div class="skeleton h-14 w-full"></div>
            </div>

            <template x-if="suggestion">
                <button type="button" role="option" :id="optionId(indexOf('suggestion', 0))" :aria-selected="(active === indexOf('suggestion', 0)).toString()"
                    @click="useQuery(suggestion)" class="${item} bg-accent-50">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5 shrink-0 text-accent-700"><path d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.4-6.4-2.1 2.1M7.7 16.3l-2.1 2.1m12.8 0-2.1-2.1M7.7 7.7 5.6 5.6"/></svg>
                    <span>Maksud Anda: <strong class="font-bold text-brand-900" x-text="suggestion"></strong>?</span>
                </button>
            </template>

            <template x-if="completions.length">
                <div>
                    <p class="${heading}">Cari jenis</p>
                    <template x-for="(completion, index) in completions" :key="completion.label">
                        <a :href="completion.url" role="option" :id="optionId(indexOf('completion', index))" :aria-selected="(active === indexOf('completion', index)).toString()"
                            @click.prevent="go(completion.url, completion.query)" class="${item}">${searchIcon}<span class="font-semibold" x-text="completion.label"></span></a>
                    </template>
                </div>
            </template>

            <template x-if="animals.length">
                <div>
                    <p class="${heading}">Ternak yang cocok</p>
                    <template x-for="(animal, index) in animals" :key="animal.id">
                        <a :href="animal.url" role="option" :id="optionId(indexOf('animal', index))" :aria-selected="(active === indexOf('animal', index)).toString()"
                            @click="go(animal.url)" class="${item}">
                            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-cream-200">
                                <template x-if="animal.photo"><img :src="animal.photo.src || animal.photo.url" alt="" loading="lazy" class="size-full object-cover"></template>
                                <template x-if="!animal.photo"><span class="text-xs font-bold text-ink-soft" x-text="animal.species_label"></span></template>
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="truncate font-bold text-brand-900" x-text="animal.display_name"></span>
                                <span class="truncate text-sm text-ink-muted" x-text="[animal.species_label, animal.breed?.name, animal.gender_label].filter(Boolean).join(' · ')"></span>
                            </span>
                            <span class="nums hidden shrink-0 text-sm font-bold text-brand-800 sm:block" x-text="animal.price_range_label"></span>
                        </a>
                    </template>
                </div>
            </template>

            <p x-show="!loading && !failed && !hasResults" class="px-3 py-3 text-ink-muted">Belum ada saran. Tekan <strong>Cari</strong> untuk melihat semua hasil.</p>
            <p x-show="failed" class="px-3 py-3 text-ink-muted">Saran tidak bisa dimuat. Tekan <strong>Cari</strong> untuk tetap mencari.</p>

            <a :href="options[options.length - 1].url" role="option" :id="optionId(indexOf('all', 0))" :aria-selected="(active === indexOf('all', 0)).toString()"
                @click.prevent="go(options[options.length - 1].url)"
                class="${item} mt-1 border-t border-brand-900/8 font-semibold text-brand-800">
                ${searchIcon}<span class="truncate">Lihat semua hasil untuk “<span x-text="trimmed"></span>”</span>
            </a>
        </div>
    </template>
</div>`;
}

/**
 * Enhance a plain search form (must contain <input name="q">). Call before Alpine.start().
 */
export function mountSearchBox(form) {
    if (!form || form.dataset.searchBoxMounted) {
        return;
    }

    const input = form.querySelector('input[name="q"]');

    if (!input) {
        return;
    }

    counter += 1;
    const panelId = `saran-pencarian-${counter}`;
    let examples = DEFAULT_EXAMPLES;

    try {
        examples = form.dataset.examples ? JSON.parse(form.dataset.examples) : DEFAULT_EXAMPLES;
    } catch {
        examples = DEFAULT_EXAMPLES;
    }

    form.dataset.searchBoxMounted = '1';
    const speciesRouting = form.hasAttribute('data-species-routing');
    form.setAttribute('x-data', `searchBox(${JSON.stringify({ initial: input.value, examples, panelId, speciesRouting })})`);
    form.setAttribute('x-on:submit', 'onSubmit($event)');
    form.setAttribute('x-on:keydown.escape', 'close()');
    form.setAttribute('x-on:click.outside', 'close()');
    form.setAttribute('x-on:focusout', '$event.relatedTarget && !$el.contains($event.relatedTarget) && close()');

    input.setAttribute('x-ref', 'input');
    input.setAttribute('x-model', 'q');
    input.setAttribute('x-on:input', 'onInput()');
    input.setAttribute('x-on:focus', 'onFocus()');
    input.setAttribute('x-on:keydown.arrow-down.prevent', 'move(1)');
    input.setAttribute('x-on:keydown.arrow-up.prevent', 'move(-1)');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', panelId);
    input.setAttribute('x-bind:aria-expanded', 'panelVisible.toString()');
    input.setAttribute('x-bind:aria-activedescendant', 'active >= 0 ? optionId(active) : null');
    input.setAttribute('autocomplete', 'off');

    const anchor = input.closest('[data-search-anchor]') ?? input.parentElement;
    anchor.classList.add('relative');
    anchor.insertAdjacentHTML('beforeend', panelMarkup(panelId));
}

/** Mount every <form data-search-box> on the page. */
export function mountAllSearchBoxes(root = document) {
    root.querySelectorAll('form[data-search-box]').forEach((form) => mountSearchBox(form));
}

export default registerSearchBox;
