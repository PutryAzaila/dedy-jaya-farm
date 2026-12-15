import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { BULK_LIMIT, bulkResultToast, selectable } from '../../resources/js/lib/selection.js';

const rows = (from, to) => Array.from({ length: to - from + 1 }, (_, index) => ({ id: from + index }));

describe('selectable', () => {
    it('toggles single items', () => {
        const state = selectable();

        state.toggleSelected(3);
        state.toggleSelected(5);
        state.toggleSelected(3);

        assert.deepEqual(state.selectedIds, [5]);
        assert.equal(state.isSelected(5), true);
    });

    it('selects every item on the page, then clears them on the second press', () => {
        const state = selectable();
        const items = rows(1, 4);

        state.toggleSelected(9);
        state.toggleAll(items);
        assert.deepEqual(state.selectedIds, [9, 1, 2, 3, 4]);
        assert.equal(state.allSelected(items), true);

        state.toggleAll(items);
        assert.deepEqual(state.selectedIds, [9]);
    });

    it('reports the partly selected state for the select-all box', () => {
        const state = selectable();
        const items = rows(1, 3);

        assert.equal(state.someSelected(items), false);
        state.toggleSelected(2);
        assert.equal(state.someSelected(items), true);
        state.toggleAll(items);
        assert.equal(state.someSelected(items), false);
        assert.equal(state.allSelected([]), false);
    });

    it('never selects more than the API limit', () => {
        const state = selectable();

        state.toggleAll(rows(1, BULK_LIMIT + 20));
        assert.equal(state.selectedIds.length, BULK_LIMIT);
        assert.equal(state.selectionCapped, true);

        state.toggleSelected(9999);
        assert.equal(state.isSelected(9999), false);

        state.clearSelection();
        assert.equal(state.selectionCapped, false);
    });

    it('drops ids that are no longer on screen', () => {
        const state = selectable();
        state.toggleAll(rows(1, 3));

        state.keepSelectionWithin(rows(2, 5));

        assert.deepEqual(state.selectedIds, [2, 3]);
        assert.deepEqual(state.selectedItems(rows(1, 5)).map((item) => item.id), [2, 3]);
    });
});

describe('bulkResultToast', () => {
    it('uses the server message when nothing was skipped', () => {
        const toast = bulkResultToast({ message: '3 ternak dipindahkan ke Sampah.', data: { processed: [{}, {}, {}], skipped: [], processed_count: 3 } });

        assert.deepEqual(toast, { message: '3 ternak dipindahkan ke Sampah.', title: null, tone: 'success', details: [] });
    });

    it('summarises partial success with the reasons as details', () => {
        const toast = bulkResultToast({
            message: '5 berhasil, 2 dilewati.',
            data: {
                processed_count: 5,
                skipped: [
                    { id: 1, label: 'Bima (DJF-1)', reason: 'Ternak yang sudah dipesan tidak bisa dihapus.' },
                    { id: 2, label: 'Sapi DJF-2', reason: 'Sudah tampil di website.' },
                ],
            },
        });

        assert.equal(toast.title, '5 berhasil, 2 dilewati');
        assert.equal(toast.tone, 'warn');
        assert.deepEqual(toast.details, ['Bima (DJF-1): Ternak yang sudah dipesan tidak bisa dihapus.', 'Sapi DJF-2: Sudah tampil di website.']);
    });

    it('is an error toast when every item was skipped', () => {
        const toast = bulkResultToast({ data: { processed_count: 0, skipped: [{ id: 1, label: 'QR Q001', reason: 'Sudah pernah dipasang.' }] } });

        assert.equal(toast.title, '0 berhasil, 1 dilewati');
        assert.equal(toast.tone, 'error');
    });
});
