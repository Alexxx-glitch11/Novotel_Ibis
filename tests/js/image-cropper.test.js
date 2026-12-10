import test from 'node:test';
import assert from 'node:assert/strict';
import { calculateCropRect } from '../../public/js/image-cropper.js';

test('calculates the centered source crop for a wide image in a 3:2 frame', () => {
    assert.deepEqual(calculateCropRect(1600, 900, 600, 400), {
        x: 125,
        y: 0,
        width: 1350,
        height: 900,
    });
});

test('keeps a zoomed crop inside the image while applying the requested pan', () => {
    assert.deepEqual(calculateCropRect(1600, 900, 600, 400, 2, 1000, -1000), {
        x: 0,
        y: 450,
        width: 675,
        height: 450,
    });
});
