import { beforeEach, describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { closeLayersAbove, closeTopLayer, hasLayerAbove, isTopLayer, openLayer, closeLayer, resetLayers, topLayer } from '../../resources/js/lib/layers.js';

describe('overlay layer stack', () => {
    beforeEach(() => resetLayers());

    it('tracks the top-most open overlay', () => {
        openLayer('modal:sales-book');
        openLayer('popover:combo-1');

        assert.equal(topLayer(), 'popover:combo-1');
        assert.equal(isTopLayer('popover:combo-1'), true);
        assert.equal(isTopLayer('modal:sales-book'), false);
        assert.equal(hasLayerAbove('modal:sales-book'), true);
    });

    it('lets the modal close again once its inner listbox closed', () => {
        openLayer('modal:sales-book');
        openLayer('popover:combo-1');
        closeLayer('popover:combo-1');

        assert.equal(hasLayerAbove('modal:sales-book'), false);
        assert.equal(isTopLayer('modal:sales-book'), true);
    });

    it('re-opening a layer moves it to the top without duplicates', () => {
        openLayer('a');
        openLayer('b');
        openLayer('a');

        assert.equal(topLayer(), 'a');
        closeLayer('a');
        assert.equal(topLayer(), 'b');
    });

    it('closeTopLayer calls the close handler of the top layer only', () => {
        const closed = [];
        openLayer('modal', () => closed.push('modal'));
        openLayer('popover', () => closed.push('popover'));

        assert.equal(closeTopLayer(), true);
        assert.deepEqual(closed, ['popover']);
        assert.equal(topLayer(), 'modal');
    });

    it('closeLayersAbove closes every inner layer of a closing modal, newest first', () => {
        const closed = [];
        openLayer('modal', () => closed.push('modal'));
        openLayer('popover', () => closed.push('popover'));
        openLayer('confirm', () => closed.push('confirm'));

        closeLayersAbove('modal');

        assert.deepEqual(closed, ['confirm', 'popover']);
        assert.equal(topLayer(), 'modal');
    });

    it('closing an unknown layer is a no-op', () => {
        openLayer('modal');
        closeLayer('nope');

        assert.equal(topLayer(), 'modal');
        assert.equal(hasLayerAbove('nope'), false);
    });
});
