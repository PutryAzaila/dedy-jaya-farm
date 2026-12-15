/**
 * Helpers shared by the dashboard "Ternak" page modules (list, form, detail, trash).
 */

/** Badge classes per semantic tone (mirrors <x-ui.badge>). */
export const TONE_CLASSES = {
    neutral: 'bg-cream-200 text-ink-muted ring-cream-300',
    brand: 'bg-brand-50 text-brand-800 ring-brand-200',
    accent: 'bg-accent-50 text-accent-800 ring-accent-200',
    success: 'bg-success-50 text-success-700 ring-success-100',
    warn: 'bg-warn-50 text-warn-700 ring-warn-100',
    warning: 'bg-warn-50 text-warn-700 ring-warn-100',
    danger: 'bg-danger-50 text-danger-700 ring-danger-100',
    info: 'bg-info-50 text-info-700 ring-info-100',
};

export function toneClass(tone) {
    return TONE_CLASSES[tone] ?? TONE_CLASSES.neutral;
}

export const dashboardUrl = (path = '') => `/dashboard/ternak${path}`;

const FLASH_KEY = 'dj-animals-flash';

/**
 * Message shown on the next page (after a redirect), e.g. "Sapi Bima berhasil ditambahkan."
 * `undoRestoreId` adds a "Batalkan" button that restores a trashed animal.
 */
export function setFlash(message, extra = {}) {
    try {
        sessionStorage.setItem(FLASH_KEY, JSON.stringify({ message, ...extra }));
    } catch {
        // storage unavailable (private mode): the toast is simply skipped
    }
}

export function takeFlash() {
    try {
        const raw = sessionStorage.getItem(FLASH_KEY);
        sessionStorage.removeItem(FLASH_KEY);

        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

/** Show a pending flash message through the toast store (optionally with undo). */
export function showFlash(Alpine, api, onRestored = null) {
    const flash = takeFlash();

    if (!flash?.message) {
        return;
    }

    const action = flash.undoRestoreId
        ? {
              label: 'Batalkan',
              handler: async () => {
                  const response = await api.post(`animals/${flash.undoRestoreId}/restore`);
                  Alpine.store('toast').success(response?.message ?? 'Ternak sudah dipulihkan.');
                  onRestored?.(response?.data);
              },
          }
        : null;

    Alpine.store('toast').push({ message: flash.message, tone: flash.tone ?? 'success', action });
}

/** "Bima · DJF-1001" style subtitle helpers. */
export function speciesBreed(animal) {
    return [animal?.species?.label, animal?.breed?.name].filter(Boolean).join(' · ');
}

/** Read a JSON <script type="application/json" id="…"> payload rendered by Blade. */
export function readJson(id, fallback = null) {
    const element = document.getElementById(id);

    if (!element) {
        return fallback;
    }

    try {
        return JSON.parse(element.textContent || 'null') ?? fallback;
    } catch {
        return fallback;
    }
}
