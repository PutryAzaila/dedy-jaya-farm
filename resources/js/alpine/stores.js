import { api } from '../lib/api';

const TEXT_SIZES = ['small', 'normal', 'large'];

/**
 * Global Alpine stores:
 *  $store.toast    – push({message, title?, tone, timeout?, action?:{label, handler}}), success(), error(), warn(), info(), dismiss(id)
 *  $store.textSize – value ('small'|'normal'|'large', persisted), increase(), decrease(), set(v), canIncrease, canDecrease
 *  $store.confirm  – await ask({title, message, confirmText, cancelText, tone:'danger'|'primary', details:[{label,value}]}) → boolean
 *  $store.auth     – user, permissions, can(slug), canAny([...]), load() (GET /api/v1/me), set(user)
 */
export function registerStores(Alpine) {
    Alpine.store('toast', {
        items: [],
        nextId: 1,

        init() {
            window.addEventListener('app:toast', (event) => this.push(event.detail));
        },

        push({ message, title = null, tone = 'info', timeout = null, action = null }) {
            const id = this.nextId++;
            const duration = timeout ?? (action ? 8000 : tone === 'error' ? 7000 : 4500);
            this.items.push({ id, message, title, tone, action });

            if (this.items.length > 4) {
                this.items.shift();
            }

            if (duration > 0) {
                setTimeout(() => this.dismiss(id), duration);
            }

            return id;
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
            this.items = this.items.filter((item) => item.id !== id);
        },
    });

    Alpine.store('textSize', {
        value: Alpine.$persist('normal').as('dj-text-size'),

        init() {
            this.apply();
        },

        get index() {
            return Math.max(0, TEXT_SIZES.indexOf(this.value));
        },
        get canIncrease() {
            return this.index < TEXT_SIZES.length - 1;
        },
        get canDecrease() {
            return this.index > 0;
        },
        get label() {
            return { small: 'Kecil', normal: 'Normal', large: 'Besar' }[this.value] ?? 'Normal';
        },

        set(value) {
            this.value = TEXT_SIZES.includes(value) ? value : 'normal';
            this.apply();
        },
        increase() {
            this.set(TEXT_SIZES[Math.min(this.index + 1, TEXT_SIZES.length - 1)]);
        },
        decrease() {
            this.set(TEXT_SIZES[Math.max(this.index - 1, 0)]);
        },
        apply() {
            document.documentElement.dataset.textSize = this.value;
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
        resolver: null,

        ask({ title, message = '', confirmText = 'Ya, lanjutkan', cancelText = 'Batal', tone = 'primary', details = [] }) {
            this.resolver?.(false);
            Object.assign(this, { title, message, confirmText, cancelText, tone, details, open: true });

            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },

        answer(value) {
            this.open = false;
            this.resolver?.(value);
            this.resolver = null;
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
