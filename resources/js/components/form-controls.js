import { api } from '../lib/api';
import { SEARCH_DELAY, createSearch, debounce, normalizeTerm } from '../lib/debounce';
import { closeLayer, openLayer } from '../lib/layers';
import * as fmt from '../lib/format';

/**
 * Custom, accessible form controls (WAI-ARIA APG patterns) used by <x-form.*> Blade components.
 * Loaded lazily by core.js only when the page markup contains [data-form-control].
 *
 *  uiSelect        select-only combobox + listbox           <x-form.select>
 *  uiCombobox      editable combobox, local/remote, create  <x-form.combobox>
 *  uiMultiSelect   multi-select listbox with chips          <x-form.multi-select>
 *  uiDatePicker    date picker dialog with calendar grid    <x-form.date>
 *  uiNumberStepper spinbutton with −/+ and decimal comma    <x-form.number-stepper>
 *  uiSearch        search field with clear + suggestions    <x-form.search>
 *  uiFilePicker    file / photo picker with previews        <x-form.file>
 *
 * Every value-holding component supports x-model on its root (x-modelable) and dispatches a bubbling
 * `change` CustomEvent with detail { value, … } after a user change, once the parent's x-model holds the new value.
 */

const MOBILE_QUERY = '(max-width: 639.98px)';
const PANEL_MAX_HEIGHT = 352;
const isMobile = () => window.matchMedia?.(MOBILE_QUERY).matches ?? false;
const same = (a, b) => a !== null && a !== undefined && b !== null && b !== undefined && String(a) === String(b);
const searchText = (option) => fold([option.label, option.description, option.slug, ...(Array.isArray(option.aliases) ? option.aliases : [])].filter(Boolean).join(' '));
const fold = (text) =>
    String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim();

/**
 * Return focus to a trigger. On phones a text input is focused read-only for a moment, so the
 * on-screen keyboard does not pop up again right after the sheet closed.
 */
function focusQuietly(element, fromSheet = false) {
    if (!element) {
        return;
    }

    const isTextInput = fromSheet && element.tagName === 'INPUT' && !element.readOnly;

    if (isTextInput) {
        element.readOnly = true;
    }

    element.focus({ preventScroll: true });

    if (isTextInput) {
        setTimeout(() => (element.readOnly = false), 50);
    }
}

/**
 * Dispatch the public `change` event once Alpine has synced x-modelable to the parent's x-model
 * (Alpine's nextTick), so a parent `@change="apply()"` reads the new value from its own state.
 */
function emitChange(component, detail) {
    component.$nextTick(() => component.$dispatch('change', detail));
}

let uid = 0;
const nextId = (prefix) => `${prefix}-${++uid}`;

/**
 * Normalise options: [{value,label}] | {value: label} | {value: {label, description, icon, disabled}} | ['a','b'].
 *
 * @returns {{value: any, label: string, description?: string, icon?: string, disabled?: boolean}[]}
 */
export function normalizeOptions(options) {
    if (!options) {
        return [];
    }

    if (Array.isArray(options)) {
        return options.map((option) =>
            option !== null && typeof option === 'object' ? { ...option, label: String(option.label ?? option.value) } : { value: option, label: String(option) },
        );
    }

    return Object.entries(options).map(([value, option]) =>
        option !== null && typeof option === 'object' ? { value, ...option, label: String(option.label ?? value) } : { value, label: String(option) },
    );
}

/** Bottom of the usable viewport: above fixed bottom bars (sticky save bar, bottom menu) marked [data-bottom-bar]. */
function visibleBottom() {
    let bottom = window.innerHeight;

    document.querySelectorAll('[data-bottom-bar]').forEach((bar) => {
        const rect = bar.getBoundingClientRect();

        if (rect.height > 0 && rect.top > window.innerHeight / 2) {
            bottom = Math.min(bottom, rect.top);
        }
    });

    return bottom;
}

/** Full content height of a panel, even while its max-height makes the inner area scroll. */
function naturalHeight(panel) {
    return [...panel.children].reduce((total, child) => total + (child.offsetParent ? child.scrollHeight : 0), 0);
}

/**
 * Floating panel behaviour shared by select / combobox / multi-select / date picker.
 * Desktop: position:fixed next to the trigger (never clipped by scrolling sheets), flips up when needed.
 * Phones (< 640px): the panel becomes a bottom sheet (CSS in <x-form.popover>).
 */
function popover() {
    return {
        open: false,
        sheet: false,
        panelStyle: '',
        _reposition: null,
        _layerId: null,

        openPanel() {
            if (this.open || this.disabled) {
                return;
            }

            this.sheet = isMobile();
            this.panelStyle = this.sheet ? '' : 'position:fixed;visibility:hidden;top:0;left:0';
            this.open = true;
            this._layerId ??= nextId('popover');
            openLayer(this._layerId, () => this.closePanel());
            this._reposition = () => this.position();
            window.addEventListener('resize', this._reposition);
            window.addEventListener('scroll', this._reposition, true);
            this.$nextTick(() => {
                this.position();
                this.afterOpen?.();
            });
        },

        closePanel(focusTrigger = false) {
            if (!this.open) {
                return;
            }

            this.open = false;
            closeLayer(this._layerId);
            window.removeEventListener('resize', this._reposition);
            window.removeEventListener('scroll', this._reposition, true);

            if (focusTrigger) {
                this.$nextTick(() => focusQuietly(this.$refs.trigger, this.sheet));
            }
        },

        position() {
            const trigger = this.$refs.anchor ?? this.$refs.trigger;
            const panel = this.$refs.panel;

            if (!this.open || !trigger || !panel) {
                return;
            }

            if (isMobile()) {
                this.sheet = true;
                this.panelStyle = '';

                return;
            }

            this.sheet = false;
            const rect = trigger.getBoundingClientRect();
            const gap = 6;
            const margin = 8;
            const below = visibleBottom() - rect.bottom - gap - margin;
            const above = rect.top - gap - margin;
            const limit = Number(panel.dataset.maxHeight || PANEL_MAX_HEIGHT);
            const wanted = Math.min(naturalHeight(panel) || limit, limit);
            const flip = below < wanted && above > below;
            const maxHeight = Math.max(160, Math.min(limit, flip ? above : below));
            const minWidth = Number(panel.dataset.minWidth || 0);
            const width = Math.min(Math.max(rect.width, minWidth), window.innerWidth - margin * 2);
            const left = Math.min(Math.max(rect.left, margin), window.innerWidth - width - margin);
            const vertical = flip ? `bottom:${window.innerHeight - rect.top + gap}px` : `top:${rect.bottom + gap}px`;

            this.panelStyle = `position:fixed;left:${left}px;width:${width}px;max-height:${maxHeight}px;${vertical}`;
        },

        /** Leave the layer stack and drop listeners when the control is removed (e.g. x-if in a closing modal). */
        destroyPopover() {
            closeLayer(this._layerId);
            window.removeEventListener('resize', this._reposition);
            window.removeEventListener('scroll', this._reposition, true);
        },

        destroy() {
            this.destroyPopover();
        },

        /** Close when focus leaves both the trigger area and the panel. */
        onFocusOut(event) {
            const next = event.relatedTarget;

            if (next && (this.$root.contains(next) || this.$refs.panel?.contains(next))) {
                return;
            }

            if (this.sheet && !next) {
                return;
            }

            this.closePanel();
            this.onCommitBlur?.();
        },

        /** Esc closes the panel only (and stops the event so a surrounding modal stays open). */
        onEscape(event) {
            if (this.open) {
                event.preventDefault();
                event.stopPropagation();
                this.closePanel(true);
            }
        },

        scrollActiveIntoView() {
            this.$nextTick(() => {
                this.$refs.panel?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' });
            });
        },
    };
}

/** Keyboard index helpers over a list with disabled items. */
function step(list, from, delta) {
    if (!list.length) {
        return -1;
    }

    let index = from;

    for (let tries = 0; tries < list.length; tries++) {
        index = Math.min(list.length - 1, Math.max(0, index + delta));

        if (!list[index]?.disabled) {
            return index;
        }

        if (index === 0 || index === list.length - 1) {
            break;
        }
    }

    return from;
}

function firstEnabled(list, fromEnd = false) {
    const indexes = [...list.keys()];
    const found = (fromEnd ? indexes.reverse() : indexes).find((index) => !list[index].disabled);

    return found ?? -1;
}

export function registerFormControls(Alpine) {
    /**
     * Select-only combobox (APG). Focus stays on the trigger; options are referenced via aria-activedescendant.
     * x-data="uiSelect({ value, options, placeholder, disabled })" x-modelable="value"
     */
    Alpine.data('uiSelect', ({ value = null, options = [], placeholder = 'Pilih…', disabled = false } = {}) => ({
        ...popover(),
        value,
        options: normalizeOptions(options),
        placeholder,
        disabled,
        active: -1,
        listId: nextId('listbox'),
        typed: '',
        typedTimer: null,

        get selected() {
            return this.options.find((option) => same(option.value, this.value)) ?? null;
        },
        get display() {
            return this.selected?.label ?? '';
        },
        get activeId() {
            return this.open && this.active >= 0 ? `${this.listId}-${this.active}` : null;
        },

        setOptions(next) {
            this.options = normalizeOptions(next);
        },

        toggle() {
            this.open ? this.closePanel(true) : this.show();
        },

        show(fromEnd = false) {
            const index = this.options.findIndex((option) => same(option.value, this.value));
            this.active = index >= 0 ? index : firstEnabled(this.options, fromEnd);
            this.openPanel();
            this.scrollActiveIntoView();
        },

        isSelected(option) {
            return same(option.value, this.value);
        },

        choose(option) {
            if (!option || option.disabled) {
                return;
            }

            const changed = !same(option.value, this.value);
            this.value = option.value;
            this.closePanel(true);

            if (changed) {
                emitChange(this, { value: this.value, option });
            }
        },

        move(delta) {
            this.active = step(this.options, this.active, delta);
            this.scrollActiveIntoView();
        },

        onKeydown(event) {
            const key = event.key;

            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' ', 'Home', 'End'].includes(key)) {
                    event.preventDefault();
                    this.show(key === 'ArrowUp' || key === 'End');
                } else if (key.length === 1 && /\S/.test(key)) {
                    this.typeahead(key, true);
                }

                return;
            }

            switch (key) {
                case 'ArrowDown':
                    event.preventDefault();
                    this.move(1);
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    event.altKey ? this.choose(this.options[this.active]) : this.move(-1);
                    break;
                case 'Home':
                    event.preventDefault();
                    this.active = firstEnabled(this.options);
                    this.scrollActiveIntoView();
                    break;
                case 'End':
                    event.preventDefault();
                    this.active = firstEnabled(this.options, true);
                    this.scrollActiveIntoView();
                    break;
                case 'PageDown':
                    event.preventDefault();
                    this.move(10);
                    break;
                case 'PageUp':
                    event.preventDefault();
                    this.move(-10);
                    break;
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    this.choose(this.options[this.active]);
                    break;
                case 'Tab':
                    this.choose(this.options[this.active]);
                    break;
                default:
                    if (key.length === 1 && /\S/.test(key)) {
                        this.typeahead(key, false);
                    }
            }
        },

        /** Type a few letters to jump to the matching option (selects directly when closed, like a native select). */
        typeahead(char, selectDirectly) {
            clearTimeout(this.typedTimer);
            this.typed += fold(char);
            this.typedTimer = setTimeout(() => (this.typed = ''), 600);

            const start = Math.max(this.active, 0);
            const ordered = [...this.options.slice(start + (this.typed.length === 1 ? 1 : 0)), ...this.options.slice(0, start + 1)];
            const match = ordered.find((option) => !option.disabled && fold(option.label).startsWith(this.typed));

            if (!match) {
                return;
            }

            if (selectDirectly) {
                this.choose(match);
            } else {
                this.active = this.options.indexOf(match);
                this.scrollActiveIntoView();
            }
        },
    }));

    /**
     * Editable combobox with list autocomplete (APG). Local `options` or remote `url` (api.js, debounced, abortable).
     * creatable: offers “Tambah "…"” and dispatches `create` {query}. freeText: the typed text is the value.
     * x-data="uiCombobox({ value, label, options, url, params, valueKey, labelKey, descriptionKey, creatable, freeText })" x-modelable="value"
     */
    Alpine.data(
        'uiCombobox',
        ({
            value = null,
            label = '',
            options = [],
            url = null,
            param = 'q',
            params = {},
            valueKey = 'id',
            labelKey = 'name',
            descriptionKey = null,
            minLength = 1,
            limit = 50,
            creatable = false,
            createText = 'Tambah',
            freeText = false,
            disabled = false,
        } = {}) => {
            let component = null;
            const search = url
                ? createSearch({
                      minLength,
                      request: (term, signal) => api.get(url, { ...params, [param]: term, per_page: limit }, { signal, silent: true }),
                      onPendingChange: (busy) => component && (component.loading = busy),
                  })
                : null;

            return {
                ...popover(),
                value,
                disabled,
                options: normalizeOptions(options),
                remote: [],
                query: label || '',
                selectedLabel: label || '',
                created: null,
                loading: false,
                error: null,
                active: -1,
                listId: nextId('combo'),

                init() {
                    component = this;

                    if (!this.query && this.value !== null && this.value !== '') {
                        const match = this.options.find((option) => same(option.value, this.value));
                        this.query = this.selectedLabel = match?.label ?? (freeText ? String(this.value) : '');
                    }

                    this.$watch('value', (next) => {
                        if (freeText) {
                            if (next !== this.query) {
                                this.query = next ?? '';
                            }

                            return;
                        }

                        const match = this.allItems.find((option) => same(option.value, next));

                        if (match) {
                            this.query = this.selectedLabel = match.label;
                        } else if (next === null || next === '') {
                            if (!this.open) {
                                this.query = this.selectedLabel = this.created ?? '';
                            }
                        }
                    });
                },

                get allItems() {
                    return url ? this.remote : this.options;
                },

                get items() {
                    const source = url ? this.remote : this.options;
                    const term = fold(this.query);

                    if (!term || term === fold(this.selectedLabel)) {
                        return source.slice(0, limit);
                    }

                    return source.filter((option) => searchText(option).includes(term)).slice(0, limit);
                },

                /** True while a typed remote search has not come back yet (debounce or request in flight). */
                get pending() {
                    return Boolean(url) && this.loading;
                },

                get showCreate() {
                    const term = fold(this.query);

                    return creatable && term.length > 0 && !this.pending && !this.allItems.some((option) => fold(option.label) === term);
                },

                /** Index of the row to highlight after typing: an exact name match, else the first row. */
                bestRow() {
                    const term = fold(this.query);
                    const exact = this.items.findIndex((option) => fold(option.label) === term);

                    return exact >= 0 ? exact : this.rows.length ? 0 : -1;
                },

                /** Options + the virtual “create” row, for keyboard navigation. */
                get rows() {
                    return this.showCreate ? [...this.items, { create: true, label: this.query.trim() }] : this.items;
                },

                get activeId() {
                    return this.open && this.active >= 0 ? `${this.listId}-${this.active}` : null;
                },

                get createLabel() {
                    return `${createText} “${this.query.trim()}”`;
                },

                mapRemote(row) {
                    return {
                        ...row,
                        value: row[valueKey] ?? row.value,
                        label: String(row[labelKey] ?? row.label ?? ''),
                        description: descriptionKey ? (row[descriptionKey] ?? null) : (row.description ?? null),
                    };
                },

                /** Remote search through the shared helper (300 ms pause, abort, min length, no repeated queries). */
                async fetchRemote({ immediate = false, force = false } = {}) {
                    this.error = null;

                    try {
                        this.applyRemote(await search.run(this.query, { immediate, force }));
                    } catch (error) {
                        if (!error?.isAbort) {
                            this.error = 'Gagal memuat pilihan. Coba lagi.';
                        }
                    }
                },

                applyRemote(result) {
                    if (!result) {
                        return;
                    }

                    if (result.short) {
                        this.remote = [];

                        return;
                    }

                    const rows = result.data?.data ?? result.data ?? [];
                    this.remote = (Array.isArray(rows) ? rows : []).map((row) => this.mapRemote(row));
                    this.active = this.bestRow();
                },

                destroy() {
                    search?.cancel();
                    this.destroyPopover();
                },

                afterOpen() {
                    if (this.sheet) {
                        this.$refs.sheetInput?.focus({ preventScroll: true });
                    }
                },

                /**
                 * Fire `change` / `create` from the component root. `this.$dispatch` would fire from the element whose
                 * handler is running: for keyboard picks (Enter) and typing that is the inner input, whose
                 * `@change.stop` (meant for its native change event) would swallow the event before parent listeners.
                 */
                emit(name, detail) {
                    this.$root.dispatchEvent(new CustomEvent(name, { detail, bubbles: true, composed: true }));
                },

                onFocus() {
                    if (url && !this.remote.length && minLength === 0) {
                        this.fetchRemote({ immediate: true });
                    }
                },

                onInput() {
                    this.created = null;

                    if (freeText) {
                        this.value = this.query;
                        this.emit('change', { value: this.value, option: null });
                    } else if (this.value !== null && this.value !== '' && this.query !== this.selectedLabel) {
                        this.value = null;
                        this.emit('change', { value: null, option: null });
                    }

                    this.openPanel();
                    this.active = this.bestRow();

                    if (url) {
                        this.fetchRemote();
                    }
                },

                /** Run a waiting remote search now (Enter pressed before the debounce fired). */
                async flushSearch() {
                    try {
                        this.applyRemote(await search?.flush());
                    } catch (error) {
                        if (!error?.isAbort) {
                            this.error = 'Gagal memuat pilihan. Coba lagi.';
                        }
                    }
                },

                toggle() {
                    if (this.open) {
                        this.closePanel();

                        return;
                    }

                    this.$refs.trigger?.focus();
                    this.show();
                },

                show() {
                    this.openPanel();
                    const index = this.items.findIndex((option) => same(option.value, this.value));
                    this.active = index >= 0 ? index : this.rows.length ? 0 : -1;
                    this.scrollActiveIntoView();

                    if (url && !this.remote.length) {
                        this.fetchRemote({ immediate: true });
                    }
                },

                isSelected(option) {
                    return same(option.value, this.value);
                },

                choose(row) {
                    if (!row || row.disabled) {
                        return;
                    }

                    if (row.create) {
                        this.create();

                        return;
                    }

                    this.value = row.value;
                    this.query = this.selectedLabel = row.label;
                    this.created = null;
                    this.closePanel(true);
                    this.emit('change', { value: this.value, option: row });
                },

                create() {
                    const term = this.query.trim();

                    if (!term) {
                        return;
                    }

                    this.created = term;
                    this.selectedLabel = term;
                    this.value = freeText ? term : null;
                    this.closePanel(true);
                    this.emit('create', { query: term });
                    this.emit('change', { value: this.value, option: null, created: term });
                },

                clear() {
                    this.query = this.selectedLabel = '';
                    this.created = null;
                    this.value = freeText ? '' : null;
                    this.emit('change', { value: this.value, option: null });
                    this.$refs.trigger?.focus();
                },

                /** Leaving the field without picking restores the last valid label (unless free text / created). */
                onCommitBlur() {
                    if (freeText || this.created) {
                        return;
                    }

                    if (this.value === null || this.value === '') {
                        if (this.query.trim() === '') {
                            this.selectedLabel = '';
                        } else {
                            this.query = this.selectedLabel;
                        }
                    } else {
                        this.query = this.selectedLabel;
                    }
                },

                onKeydown(event) {
                    const rows = this.rows;

                    switch (event.key) {
                        case 'ArrowDown':
                            event.preventDefault();

                            if (!this.open) {
                                this.show();

                                return;
                            }

                            this.active = step(rows, this.active, 1);
                            this.scrollActiveIntoView();
                            break;
                        case 'ArrowUp':
                            event.preventDefault();

                            if (this.open) {
                                this.active = step(rows, this.active, -1);
                                this.scrollActiveIntoView();
                            }

                            break;
                        case 'Enter':
                            if (this.open && this.pending) {
                                event.preventDefault();
                                this.flushSearch().then(() => {
                                    this.active = this.bestRow();
                                    this.rows[this.active] ? this.choose(this.rows[this.active]) : this.showCreate && this.create();
                                });
                            } else if (this.open && this.active >= 0) {
                                event.preventDefault();
                                this.choose(rows[this.active]);
                            } else if (this.open && this.showCreate) {
                                event.preventDefault();
                                this.create();
                            }

                            break;
                        case 'Escape':
                            if (this.open) {
                                this.onEscape(event);
                            } else if (this.query) {
                                event.preventDefault();
                                event.stopPropagation();
                                this.clear();
                            }

                            break;
                        case 'Tab':
                            if (this.open) {
                                this.closePanel();
                                this.onCommitBlur();
                            }

                            break;
                    }
                },
            };
        },
    );

    /**
     * Multi-select listbox (aria-multiselectable) with removable chips and optional filter.
     * x-data="uiMultiSelect({ value: [], options, searchable, max })" x-modelable="value"
     */
    Alpine.data('uiMultiSelect', ({ value = [], options = [], searchable = false, max = null, disabled = false } = {}) => ({
        ...popover(),
        value: Array.isArray(value) ? [...value] : [],
        options: normalizeOptions(options),
        searchable,
        disabled,
        query: '',
        active: -1,
        listId: nextId('multi'),

        get items() {
            const term = fold(this.query);

            return term ? this.options.filter((option) => fold(option.label).includes(term)) : this.options;
        },
        get selectedOptions() {
            return this.value.map((item) => this.options.find((option) => same(option.value, item))).filter(Boolean);
        },
        get activeId() {
            return this.open && this.active >= 0 ? `${this.listId}-${this.active}` : null;
        },
        get atMax() {
            return max !== null && this.value.length >= max;
        },
        get summary() {
            const count = this.value.length;

            return count === 0 ? '' : count === 1 ? this.selectedOptions[0]?.label ?? '1 dipilih' : `${count} dipilih`;
        },

        isSelected(option) {
            return this.value.some((item) => same(item, option.value));
        },

        toggle() {
            this.open ? this.closePanel(true) : this.show();
        },

        show() {
            this.active = firstEnabled(this.items);
            this.openPanel();
        },

        afterOpen() {
            if (this.searchable && !this.sheet) {
                this.$refs.filter?.focus();
            }
        },

        toggleOption(option) {
            if (!option || option.disabled) {
                return;
            }

            if (this.isSelected(option)) {
                this.value = this.value.filter((item) => !same(item, option.value));
            } else if (!this.atMax) {
                this.value = [...this.value, option.value];
            }

            emitChange(this, { value: [...this.value] });
        },

        remove(item) {
            this.value = this.value.filter((existing) => !same(existing, item));
            emitChange(this, { value: [...this.value] });
        },

        selectAll() {
            this.value = this.options.filter((option) => !option.disabled).map((option) => option.value).slice(0, max ?? undefined);
            emitChange(this, { value: [...this.value] });
        },

        clearAll() {
            this.value = [];
            emitChange(this, { value: [] });
        },

        onKeydown(event) {
            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
                    event.preventDefault();
                    this.show();
                }

                return;
            }

            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    this.active = step(this.items, this.active, 1);
                    this.scrollActiveIntoView();
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    this.active = step(this.items, this.active, -1);
                    this.scrollActiveIntoView();
                    break;
                case 'Home':
                    event.preventDefault();
                    this.active = firstEnabled(this.items);
                    this.scrollActiveIntoView();
                    break;
                case 'End':
                    event.preventDefault();
                    this.active = firstEnabled(this.items, true);
                    this.scrollActiveIntoView();
                    break;
                case 'Enter':
                    event.preventDefault();
                    this.toggleOption(this.items[this.active]);
                    break;
                case ' ':
                    if (event.target === this.$refs.filter) {
                        return;
                    }

                    event.preventDefault();
                    this.toggleOption(this.items[this.active]);
                    break;
                case 'Tab':
                    this.closePanel();
                    break;
            }
        },
    }));

    /**
     * Date picker dialog (APG date picker dialog): calendar grid with roving focus, Indonesian names, Monday first.
     * Value is 'YYYY-MM-DD' (local). min/max accept 'today' or ISO dates.
     * x-data="uiDatePicker({ value, min, max, defaultToday, clearable })" x-modelable="value"
     */
    Alpine.data('uiDatePicker', ({ value = null, min = null, max = null, defaultToday = true, clearable = false, disabled = false } = {}) => ({
        ...popover(),
        value: value || (defaultToday ? fmt.todayIso() : null),
        disabled,
        clearable,
        /** Base date for the quick picks (set by the `quick-from` prop), e.g. the deadline a booking extends. */
        quickFrom: null,
        cursor: null,
        view: 'days',
        gridId: nextId('calendar'),
        dayNames: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        dayNamesLong: ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Minggu'],
        months: fmt.MONTHS_LONG,

        init() {
            // x-model may hand us an empty value after x-modelable entangles; a "default today" field fills it in.
            setTimeout(() => {
                if (!this.value && defaultToday) {
                    this.value = this.clamp(fmt.todayIso());
                }
            }, 0);
        },

        get minIso() {
            return min === 'today' ? fmt.todayIso() : min;
        },
        get maxIso() {
            return max === 'today' ? fmt.todayIso() : max;
        },
        get label() {
            return this.value ? fmt.formatDateLong(this.value, { withDay: true }) : '';
        },
        get relative() {
            const days = fmt.daysFromToday(this.value);

            if (days === null) {
                return '';
            }

            if (days === 0) {
                return 'Hari ini';
            }

            if (days === -1) {
                return 'Kemarin';
            }

            if (days === 1) {
                return 'Besok';
            }

            return days < 0 ? `${-days} hari lalu` : `${days} hari lagi`;
        },
        get cursorDate() {
            return fmt.toDate(this.cursor) ?? new Date();
        },
        get monthLabel() {
            return `${this.months[this.cursorDate.getMonth()]} ${this.cursorDate.getFullYear()}`;
        },
        get year() {
            return this.cursorDate.getFullYear();
        },
        get canPrevMonth() {
            const first = new Date(this.cursorDate.getFullYear(), this.cursorDate.getMonth(), 0);

            return !this.minIso || fmt.isoDate(first) >= this.minIso;
        },
        get canNextMonth() {
            const next = new Date(this.cursorDate.getFullYear(), this.cursorDate.getMonth() + 1, 1);

            return !this.maxIso || fmt.isoDate(next) <= this.maxIso;
        },
        /** 6 weeks × 7 days of {iso, day, inMonth, disabled, isToday, isSelected}. */
        get weeks() {
            const base = this.cursorDate;
            const first = new Date(base.getFullYear(), base.getMonth(), 1);
            const offset = (first.getDay() + 6) % 7;
            const start = new Date(first.getFullYear(), first.getMonth(), 1 - offset);
            const today = fmt.todayIso();
            const weeks = [];

            for (let week = 0; week < 6; week++) {
                const days = [];

                for (let day = 0; day < 7; day++) {
                    const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + week * 7 + day);
                    const iso = fmt.isoDate(date);
                    days.push({
                        iso,
                        day: date.getDate(),
                        inMonth: date.getMonth() === base.getMonth(),
                        disabled: this.isDisabled(iso),
                        isToday: iso === today,
                        isSelected: iso === this.value,
                        label: fmt.formatDateLong(iso, { withDay: true }),
                    });
                }

                weeks.push(days);
            }

            return weeks;
        },

        isDisabled(iso) {
            return Boolean((this.minIso && iso < this.minIso) || (this.maxIso && iso > this.maxIso));
        },

        clamp(iso) {
            if (this.minIso && iso < this.minIso) {
                return this.minIso;
            }

            if (this.maxIso && iso > this.maxIso) {
                return this.maxIso;
            }

            return iso;
        },

        toggle() {
            this.open ? this.closePanel(true) : this.show();
        },

        show() {
            this.cursor = this.clamp(this.value || fmt.todayIso());
            this.view = 'days';
            this.openPanel();
        },

        afterOpen() {
            this.focusCursor();
        },

        /**
         * Move focus to the cursor day. The panel may still be hidden for a frame while it is measured and
         * positioned, so retry on the next frames until the day button really has focus.
         */
        focusCursor() {
            let tries = 0;
            const attempt = () => {
                const day = this.$refs.panel?.querySelector(`[data-iso="${this.cursor}"]`);
                day?.focus({ preventScroll: true });

                if (this.open && document.activeElement !== day && tries++ < 10) {
                    requestAnimationFrame(attempt);
                }
            };

            this.$nextTick(attempt);
        },

        set(iso, close = true) {
            if (!iso || this.isDisabled(iso)) {
                return;
            }

            const changed = iso !== this.value;
            this.value = iso;

            if (close) {
                this.closePanel(true);
            }

            if (changed) {
                emitChange(this, { value: iso });
            }
        },

        /** Date of a quick pick: days or 'Nm' months from today, or from `quickFrom` when that is later. */
        quickIso(offset) {
            return fmt.quickDateIso(offset, this.quickFrom);
        },

        quick(offset) {
            this.set(this.quickIso(offset), this.open);
        },

        clear() {
            this.value = null;
            this.closePanel(true);
            emitChange(this, { value: null });
        },

        shiftDays(days) {
            const date = this.cursorDate;
            date.setDate(date.getDate() + days);
            this.cursor = this.clamp(fmt.isoDate(date));
            this.focusCursor();
        },

        shiftMonths(months, focus = true) {
            const date = this.cursorDate;
            const day = date.getDate();
            const target = new Date(date.getFullYear(), date.getMonth() + months, 1);
            const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
            target.setDate(Math.min(day, lastDay));
            this.cursor = this.clamp(fmt.isoDate(target));

            if (focus) {
                this.focusCursor();
            }
        },

        pickMonth(monthIndex) {
            const date = this.cursorDate;
            const target = new Date(date.getFullYear(), monthIndex, 1);
            const lastDay = new Date(target.getFullYear(), monthIndex + 1, 0).getDate();
            target.setDate(Math.min(date.getDate(), lastDay));
            this.cursor = this.clamp(fmt.isoDate(target));
            this.view = 'days';
            this.focusCursor();
        },

        shiftYear(delta) {
            this.shiftMonths(delta * 12, false);
        },

        monthDisabled(monthIndex) {
            const year = this.cursorDate.getFullYear();
            const firstIso = fmt.isoDate(new Date(year, monthIndex, 1));
            const lastIso = fmt.isoDate(new Date(year, monthIndex + 1, 0));

            return Boolean((this.minIso && lastIso < this.minIso) || (this.maxIso && firstIso > this.maxIso));
        },

        onGridKeydown(event) {
            const moves = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

            if (moves[event.key] !== undefined) {
                event.preventDefault();
                this.shiftDays(moves[event.key]);

                return;
            }

            const date = this.cursorDate;

            switch (event.key) {
                case 'Home':
                    event.preventDefault();
                    this.shiftDays(-((date.getDay() + 6) % 7));
                    break;
                case 'End':
                    event.preventDefault();
                    this.shiftDays(6 - ((date.getDay() + 6) % 7));
                    break;
                case 'PageUp':
                    event.preventDefault();
                    this.shiftMonths(event.shiftKey ? -12 : -1);
                    break;
                case 'PageDown':
                    event.preventDefault();
                    this.shiftMonths(event.shiftKey ? 12 : 1);
                    break;
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    this.set(this.cursor);
                    break;
            }
        },
    }));

    /**
     * Number spinbutton with −/+ buttons, Indonesian decimal comma and optional comparison with a previous value.
     * x-data="uiNumberStepper({ value, step, min, max, decimals, compare, unit })" x-modelable="value"
     */
    Alpine.data(
        'uiNumberStepper',
        ({ value = null, step: stepSize = 1, min = 0, max = null, decimals = 1, compare = null, unit = '', warnPercent = null, disabled = false } = {}) => ({
            disabled,
            value: value === '' || value === null || value === undefined ? null : Number(value),
            text: '',
            stepSize: Number(stepSize),
            min: min === null ? null : Number(min),
            max: max === null ? null : Number(max),
            compare: compare === null || compare === '' ? null : Number(compare),
            unit,

            init() {
                this.text = this.format(this.value);
                this.$watch('value', (next) => {
                    if (this.parse(this.text) !== next) {
                        this.text = this.format(next);
                    }
                });
            },

            format(number) {
                // An optional field's x-model is often '' (empty), which Number() would turn into 0.
                if (number === null || number === undefined || number === '' || Number.isNaN(Number(number))) {
                    return '';
                }

                return Number(number)
                    .toFixed(decimals)
                    .replace(/\.?0+$/, '')
                    .replace('.', ',');
            },

            parse(text) {
                const cleaned = String(text ?? '')
                    .replace(/\s/g, '')
                    .replace(/\.(?=\d{3}(\D|$))/g, '')
                    .replace(',', '.');

                if (cleaned === '' || cleaned === '.') {
                    return null;
                }

                const number = Number(cleaned);

                return Number.isFinite(number) ? number : null;
            },

            round(number) {
                const factor = 10 ** decimals;

                return Math.round(number * factor) / factor;
            },

            clamp(number) {
                let result = number;

                if (this.min !== null) {
                    result = Math.max(this.min, result);
                }

                if (this.max !== null) {
                    result = Math.min(this.max, result);
                }

                return this.round(result);
            },

            get canDecrease() {
                return this.value === null ? false : this.min === null || this.value > this.min;
            },
            get canIncrease() {
                return this.value === null || this.max === null || this.value < this.max;
            },
            get diff() {
                return this.value === null || this.compare === null ? null : this.round(this.value - this.compare);
            },
            get diffLabel() {
                if (this.diff === null) {
                    return '';
                }

                if (this.diff === 0) {
                    return 'Sama dengan sebelumnya';
                }

                const amount = `${this.format(Math.abs(this.diff))}${this.unit ? ` ${this.unit}` : ''}`;

                return this.diff > 0 ? `Naik ${amount}` : `Turun ${amount}`;
            },
            get isBigChange() {
                return warnPercent !== null && this.diff !== null && this.compare > 0 && Math.abs(this.diff / this.compare) * 100 > warnPercent;
            },

            onInput(event) {
                const input = event.target;
                const sanitized = input.value.replace(/[^\d.,]/g, '');

                if (sanitized !== input.value) {
                    input.value = sanitized;
                }

                this.text = sanitized;
                this.value = this.parse(sanitized);
                emitChange(this, { value: this.value });
            },

            onBlur() {
                if (this.value !== null) {
                    this.value = this.clamp(this.value);
                }

                this.text = this.format(this.value);
            },

            bump(direction, multiplier = 1) {
                const start = this.value ?? this.compare ?? (direction > 0 ? (this.min ?? 0) : null);

                if (start === null) {
                    return;
                }

                const next = this.value === null && this.compare !== null ? start : start + direction * this.stepSize * multiplier;
                this.value = this.clamp(next);
                this.text = this.format(this.value);
                emitChange(this, { value: this.value });
            },

            set(number) {
                this.value = number === null ? null : this.clamp(Number(number));
                this.text = this.format(this.value);
                emitChange(this, { value: this.value });
            },

            onKeydown(event) {
                const keys = { ArrowUp: [1, 1], ArrowDown: [-1, 1], PageUp: [1, 10], PageDown: [-1, 10] };

                if (keys[event.key]) {
                    event.preventDefault();
                    this.bump(...keys[event.key]);
                } else if (event.key === 'Home' && this.min !== null) {
                    event.preventDefault();
                    this.set(this.min);
                } else if (event.key === 'End' && this.max !== null) {
                    event.preventDefault();
                    this.set(this.max);
                }
            },
        }),
    );

    /**
     * Search field: custom clear button, loading spinner, debounced `search` event, optional suggestion listbox.
     * Debounce (300 ms), aborting, min length and duplicate suppression come from lib/debounce.js:
     * the `search` event fires once per pause and never twice in a row for the same text (Enter and clear always fire).
     * x-data="uiSearch({ value, url, param, params, minLength, delay, labelKey, descriptionKey })" x-modelable="q"
     * Events: search {q, submit?} (debounced, also on clear), select {item} (suggestion picked; navigates to item.url when present).
     */
    Alpine.data(
        'uiSearch',
        ({ value = '', url = null, param = 'q', params = {}, minLength = 2, delay = SEARCH_DELAY, labelKey = 'name', descriptionKey = null, limit = 6 } = {}) => {
            let component = null;
            let lastEmitted = normalizeTerm(value);
            const emitLater = debounce(() => component?.emit(), delay);
            const suggestions = url
                ? createSearch({
                      delay,
                      minLength,
                      request: (term, signal) => api.get(url, { ...params, [param]: term, per_page: limit }, { signal, silent: true }),
                      onPendingChange: (busy) => component && (component.loading = busy),
                  })
                : null;

            return {
                q: value ?? '',
                results: [],
                loading: false,
                open: false,
                active: -1,
                listId: nextId('saran'),

                init() {
                    component = this;
                    // The suggestion list is a layer: a surrounding modal ignores outside clicks / Esc while it is open.
                    this.$watch('open', (isOpen) => (isOpen ? openLayer(this.listId, () => (this.open = false)) : closeLayer(this.listId)));
                },

                destroy() {
                    emitLater.cancel();
                    suggestions?.cancel();
                    closeLayer(this.listId);
                },

                get hasSuggestions() {
                    return Boolean(url);
                },
                get activeId() {
                    return this.open && this.active >= 0 ? `${this.listId}-${this.active}` : null;
                },

                labelOf(item) {
                    return item?.[labelKey] ?? item?.label ?? '';
                },
                descriptionOf(item) {
                    return descriptionKey ? (item?.[descriptionKey] ?? '') : (item?.description ?? '');
                },

                onInput() {
                    emitLater();
                    this.suggest();
                },

                /** Fire `search` unless the text did not change since the last one (submit/clear always fire). */
                emit({ submit = false, force = false } = {}) {
                    const term = normalizeTerm(this.q);

                    if (!submit && !force && term === lastEmitted) {
                        return;
                    }

                    lastEmitted = term;
                    this.$dispatch('search', submit ? { q: term, submit: true } : { q: term });
                },

                async suggest() {
                    if (!suggestions) {
                        return;
                    }

                    try {
                        const result = await suggestions.run(this.q);

                        if (!result) {
                            return;
                        }

                        if (result.short) {
                            this.results = [];
                            this.open = false;

                            return;
                        }

                        const rows = result.data?.data ?? result.data ?? [];
                        this.results = (Array.isArray(rows) ? rows : []).slice(0, limit);
                        this.open = document.activeElement === this.$refs.input;
                        this.active = -1;
                    } catch (error) {
                        if (!error?.isAbort) {
                            this.results = [];
                        }
                    }
                },

                clear() {
                    this.q = '';
                    this.results = [];
                    this.open = false;
                    emitLater.cancel();
                    suggestions?.cancel();
                    this.emit({ force: true });
                    this.$refs.input?.focus();
                },

                pick(item) {
                    this.open = false;
                    this.$dispatch('select', { item });

                    if (item?.url) {
                        window.location.assign(item.url);
                    }
                },

                onKeydown(event) {
                    switch (event.key) {
                        case 'ArrowDown':
                            if (this.results.length) {
                                event.preventDefault();
                                this.open = true;
                                this.active = Math.min(this.results.length - 1, this.active + 1);
                            }

                            break;
                        case 'ArrowUp':
                            if (this.open) {
                                event.preventDefault();
                                this.active = Math.max(-1, this.active - 1);
                            }

                            break;
                        case 'Enter':
                            if (this.open && this.active >= 0) {
                                event.preventDefault();
                                this.pick(this.results[this.active]);
                            } else {
                                emitLater.cancel();
                                this.open = false;
                                this.emit({ submit: true });
                            }

                            break;
                        case 'Escape':
                            if (this.open) {
                                event.preventDefault();
                                event.stopPropagation();
                                this.open = false;
                            } else if (this.q) {
                                event.preventDefault();
                                event.stopPropagation();
                                this.clear();
                            }

                            break;
                    }
                },
            };
        },
    );

    /**
     * File / photo picker with previews and remove. Keeps the real <input type="file"> (sr-only) in sync via DataTransfer.
     * x-data="uiFilePicker({ multiple, maxMb, existing })"
     * Event: files-change {files: File[]}
     */
    Alpine.data('uiFilePicker', ({ multiple = false, maxMb = 15, existing = null } = {}) => ({
        files: [],
        existing,
        dragging: false,
        error: null,

        get hasFiles() {
            return this.files.length > 0;
        },

        browse() {
            this.$refs.input?.click();
        },

        onChange(event) {
            this.add([...(event.target.files ?? [])], false);
        },

        onDrop(event) {
            this.dragging = false;
            this.add([...(event.dataTransfer?.files ?? [])], true);
        },

        add(list, appendToInput) {
            this.error = null;
            const accepted = list.filter((file) => {
                if (file.size > maxMb * 1024 * 1024) {
                    this.error = `Ukuran file maksimal ${maxMb} MB.`;

                    return false;
                }

                return true;
            });

            const mapped = accepted.map((file) => ({
                file,
                name: file.name,
                size: file.size,
                isImage: file.type.startsWith('image/'),
                url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
            }));

            this.release(multiple ? [] : this.files);
            this.files = multiple ? [...this.files, ...mapped] : mapped.slice(0, 1);
            this.sync(appendToInput || multiple);
        },

        remove(index) {
            this.release([this.files[index]]);
            this.files.splice(index, 1);
            this.sync(true);
        },

        async removeExisting() {
            const confirmed = await Alpine.store('confirm').ask({
                title: 'Hapus file yang tersimpan?',
                message: 'File lama dihapus saat Anda menekan Simpan. Sebelum disimpan, Anda masih bisa memilih file lagi.',
                confirmText: 'Ya, hapus',
                tone: 'danger',
            });

            if (!confirmed) {
                return;
            }

            this.existing = null;
            this.$dispatch('files-change', { files: this.files.map((item) => item.file), removedExisting: true });
        },

        release(items) {
            items.forEach((item) => item?.url && URL.revokeObjectURL(item.url));
        },

        sync(rebuild) {
            if (rebuild && typeof DataTransfer === 'function' && this.$refs.input) {
                const transfer = new DataTransfer();
                this.files.forEach((item) => transfer.items.add(item.file));
                this.$refs.input.files = transfer.files;
            }

            this.$dispatch('files-change', { files: this.files.map((item) => item.file) });
        },

        sizeLabel(bytes) {
            return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
        },

        destroy() {
            this.release(this.files);
        },
    }));
}

export default registerFormControls;
