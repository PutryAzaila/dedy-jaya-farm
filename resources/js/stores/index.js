import { api } from '../lib/api';
import { closeLayer, openLayer } from '../lib/layers';

/**
 * Global Alpine stores:
 *  $store.toast    – push({message, title?, tone, timeout?, action?:{label, handler}, details?: string[]}), success(), error(), warn(), info(), dismiss(id), pin(id)
 *  $store.confirm  – await ask(options) → boolean · await askReason(options) → string|null (see <x-ui.confirm-dialog> for the API)
 *  $store.auth     – user, permissions, can(slug), canAny([...]), load() (GET /api/v1/me), set(user)
 */
export function registerStores(Alpine) {
    Alpine.store('toast', {
        items: [],
        nextId: 1,

        init() {
            window.addEventListener('app:toast', (event) => this.push(event.detail));
        },

        timers: {},

        /** `details` (e.g. reasons of skipped bulk items) render as an expandable list; opening it keeps the toast. */
        push({ message, title = null, tone = 'info', timeout = null, action = null, details = [] }) {
            const id = this.nextId++;
            const hasDetails = Array.isArray(details) && details.length > 0;
            const duration = timeout ?? (hasDetails ? 15000 : action ? 8000 : tone === 'error' ? 7000 : 4500);
            this.items.push({ id, message, title, tone, action, details: hasDetails ? details : [] });

            if (this.items.length > 4) {
                this.items.shift();
            }

            if (duration > 0) {
                this.timers[id] = setTimeout(() => this.dismiss(id), duration);
            }

            return id;
        },

        /** Stop the auto-dismiss (the user is reading the details). */
        pin(id) {
            clearTimeout(this.timers[id]);
            delete this.timers[id];
        },

        success(message, options = {}) {
            return this.push({ ...options, message, tone: 'success' });
        },
        error(message, options = {}) {
            return this.push({ ...options, message, tone: 'error' });
        },
        warn(message, options = {}) {
            return this.push({ ...options, message, tone: 'warn' });
        },
        info(message, options = {}) {
            return this.push({ ...options, message, tone: 'info' });
        },

        async runAction(item) {
            this.dismiss(item.id);
            await item.action?.handler?.();
        },

        dismiss(id) {
            this.pin(id);
            this.items = this.items.filter((item) => item.id !== id);
        },
    });

    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        confirmText: 'Ya, lanjutkan',
        cancelText: 'Batal',
        tone: 'primary',
        details: [],
        reason: { ...NO_REASON },
        reasonValue: '',
        reasonError: null,
        busy: false,
        error: null,
        action: null,
        mode: 'boolean',
        resolver: null,

        /**
         * Ask a yes/no question. Resolves true (confirmed, and `action` finished) or false.
         *
         * @param {ConfirmOptions} options
         * @returns {Promise<boolean>}
         */
        ask(options) {
            return this.show(options, 'boolean');
        },

        /**
         * Ask for confirmation plus a reason (textarea). Resolves the trimmed reason ('' when optional and empty)
         * or null when cancelled. `reason` defaults to { required: true }.
         *
         * @param {ConfirmOptions} options
         * @returns {Promise<string|null>}
         */
        askReason(options) {
            return this.show({ ...options, reason: options.reason ?? true }, 'reason');
        },

        show(options, mode) {
            const {
                title,
                message = '',
                confirmText = 'Ya, lanjutkan',
                cancelText = 'Batal',
                tone = 'primary',
                details = [],
                reason = null,
                action = null,
            } = options ?? {};

            this.finish(mode === 'reason' ? null : false);

            // A modal that is already open made every sibling of its dialog inert, including this one.
            document.getElementById('confirm-dialog')?.removeAttribute('inert');

            Object.assign(this, {
                title,
                message,
                confirmText,
                cancelText,
                tone: tone === 'danger' ? 'danger' : 'primary',
                details,
                reason: normalizeReason(reason),
                reasonValue: '',
                reasonError: null,
                busy: false,
                error: null,
                action,
                mode,
                open: true,
            });
            openLayer('confirm', () => this.cancel());

            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },

        /** Validate the reason, run the optional async action (dialog stays open with a spinner), then resolve. */
        async confirm() {
            if (this.busy) {
                return;
            }

            const reason = this.reasonValue.trim();

            if (this.reason.enabled) {
                if (this.reason.required && reason === '') {
                    this.reasonError = `${this.reason.label} wajib diisi.`;

                    return;
                }

                if (reason !== '' && reason.length < this.reason.minLength) {
                    this.reasonError = `${this.reason.label} minimal ${this.reason.minLength} huruf.`;

                    return;
                }
            }

            this.reasonError = null;
            this.error = null;

            if (typeof this.action === 'function') {
                this.busy = true;

                try {
                    await this.action(this.reason.enabled ? reason : undefined);
                } catch (error) {
                    this.busy = false;
                    this.error = error?.data?.message ?? error?.message ?? 'Belum berhasil. Coba lagi.';

                    return;
                }

                this.busy = false;
            }

            this.finish(this.mode === 'reason' ? reason : true);
        },

        cancel() {
            if (this.busy) {
                return;
            }

            this.finish(this.mode === 'reason' ? null : false);
        },

        finish(value) {
            closeLayer('confirm');
            this.open = false;
            const resolve = this.resolver;
            this.resolver = null;
            resolve?.(value);
        },
    });

    const bootUser = readJsonScript('app-user');

    Alpine.store('auth', {
        user: bootUser?.user ?? bootUser ?? null,
        permissions: bootUser?.permissions ?? bootUser?.user?.permissions ?? [],
        loading: false,

        get isLoggedIn() {
            return this.user !== null;
        },

        can(permission) {
            return this.user?.is_owner === true || this.permissions.includes(permission);
        },

        canAny(permissions) {
            return permissions.some((permission) => this.can(permission));
        },

        set(user) {
            this.user = user;
            this.permissions = user?.permissions ?? [];
        },

        async load() {
            this.loading = true;

            try {
                const response = await api.get('me', null, { silent: true });
                this.set(response?.data ?? response);
            } finally {
                this.loading = false;
            }

            return this.user;
        },
    });
}

const NO_REASON = { enabled: false, label: 'Alasan', placeholder: '', hint: '', required: false, minLength: 0, maxLength: 500 };

/**
 * @typedef {object} ConfirmOptions
 * @property {string} title                      question, e.g. "Hapus catatan timbang?"
 * @property {string} [message]                  what will happen, in plain words
 * @property {string} [confirmText]              confirm button label (default "Ya, lanjutkan")
 * @property {string} [cancelText]               cancel button label (default "Batal")
 * @property {'danger'|'primary'} [tone]         danger = red button + warning icon
 * @property {{label: string, value: string}[]} [details]  summary rows
 * @property {boolean|{label?: string, placeholder?: string, hint?: string, required?: boolean, minLength?: number, maxLength?: number}} [reason]
 * @property {(reason?: string) => Promise<any>} [action]  async work to run on confirm; errors keep the dialog open
 */

function normalizeReason(reason) {
    if (!reason) {
        return { ...NO_REASON };
    }

    const options = reason === true ? {} : reason;

    return { ...NO_REASON, required: true, ...options, enabled: true };
}

/** Read <script type="application/json" id="..."> injected by a layout. */
export function readJsonScript(id) {
    const element = document.getElementById(id);

    if (!element) {
        return null;
    }

    try {
        return JSON.parse(element.textContent);
    } catch {
        return null;
    }
}
