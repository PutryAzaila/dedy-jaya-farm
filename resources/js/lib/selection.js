/**
 * Selection state for bulk actions (Ternak list, Sampah, Kesehatan & Jadwal, QR).
 * Dependency-free so it can be unit-tested with `node --test`.
 *
 * Usage in an Alpine component:  Alpine.data('x', () => ({ ...selectable(), … }))
 * (plain methods only, no getters, so spreading keeps working).
 */

/** Same limit as the API (BulkActionRequest::MAX_ITEMS). */
export const BULK_LIMIT = 100;

export function selectable() {
    return {
        selectedIds: [],
        /** true when "select all" stopped at BULK_LIMIT */
        selectionCapped: false,

        isSelected(id) {
            return this.selectedIds.includes(id);
        },

        toggleSelected(id) {
            if (this.isSelected(id)) {
                this.selectedIds = this.selectedIds.filter((selected) => selected !== id);
                this.selectionCapped = false;

                return;
            }

            if (this.selectedIds.length >= BULK_LIMIT) {
                this.selectionCapped = true;

                return;
            }

            this.selectedIds = [...this.selectedIds, id];
        },

        /** Every given item (e.g. the loaded page) is selected. */
        allSelected(items) {
            return items.length > 0 && items.every((item) => this.selectedIds.includes(item.id));
        },

        someSelected(items) {
            return !this.allSelected(items) && items.some((item) => this.selectedIds.includes(item.id));
        },

        /** "Pilih semua di halaman ini": select every given item, or clear them when all are selected already. */
        toggleAll(items) {
            const ids = items.map((item) => item.id);

            if (this.allSelected(items)) {
                this.selectedIds = this.selectedIds.filter((id) => !ids.includes(id));
                this.selectionCapped = false;

                return;
            }

            const merged = [...new Set([...this.selectedIds, ...ids])];
            this.selectionCapped = merged.length > BULK_LIMIT;
            this.selectedIds = merged.slice(0, BULK_LIMIT);
        },

        clearSelection() {
            this.selectedIds = [];
            this.selectionCapped = false;
        },

        /** Drop ids that are no longer on screen (after a reload or a filter change). */
        keepSelectionWithin(items) {
            const visible = new Set(items.map((item) => item.id));
            this.selectedIds = this.selectedIds.filter((id) => visible.has(id));
        },

        selectedItems(items) {
            return items.filter((item) => this.selectedIds.includes(item.id));
        },
    };
}

/**
 * Toast for a bulk action response {data: {processed, skipped, processed_count, skipped_count}, message}:
 * success when nothing was skipped, otherwise "5 berhasil, 2 dilewati" with the reasons as expandable details.
 *
 * @returns {{message: string, title: string|null, tone: 'success'|'warn'|'error', details: string[]}}
 */
export function bulkResultToast(response) {
    const data = response?.data ?? {};
    const skipped = Array.isArray(data.skipped) ? data.skipped : [];
    const processed = data.processed_count ?? (Array.isArray(data.processed) ? data.processed.length : 0);
    const summary = `${processed} berhasil, ${skipped.length} dilewati`;

    if (skipped.length === 0) {
        return { message: response?.message || `${processed} berhasil.`, title: null, tone: 'success', details: [] };
    }

    return {
        title: summary,
        message: processed === 0 ? 'Tidak ada yang diubah. Lihat alasannya di bawah.' : 'Sebagian dilewati. Lihat alasannya di bawah.',
        tone: processed === 0 ? 'error' : 'warn',
        details: skipped.map((item) => `${item.label}: ${item.reason}`),
    };
}
