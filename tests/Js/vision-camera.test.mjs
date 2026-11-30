import test from 'node:test';
import assert from 'node:assert/strict';
import { assessFrame, itemVisionCamera } from '../../resources/js/vision-camera.js';

function frame(pixel, width = 64, height = 64) {
    const data = new Uint8ClampedArray(width * height * 4);
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const value = pixel(x, y);
            const offset = (y * width + x) * 4;
            data.set([value, value, value, 255], offset);
        }
    }
    return assessFrame(data, width, height);
}

test('a focused patterned frame passes the local quality check', () => {
    const quality = frame((x, y) => (x + y) % 2 ? 180 : 70);
    assert.equal(quality.blurry, false);
    assert.equal(quality.tooDark, false);
    assert.equal(quality.tooBright, false);
    assert.ok(quality.sharpness > 60);
});

test('an evenly colored frame is flagged as lacking sharp detail', () => {
    assert.equal(frame(() => 120).blurry, true);
});

test('darkness and glare are detected separately from focus', () => {
    assert.equal(frame(() => 15).tooDark, true);
    assert.equal(frame(() => 250).tooBright, true);
    assert.equal(frame((x, y) => (x + y) % 2 ? 50 : 5).tooDark, true);
});

test('incomplete frames are ignored', () => {
    assert.equal(assessFrame(new Uint8ClampedArray(4), 64, 64), null);
    assert.equal(assessFrame(new Uint8ClampedArray(16), 2, 2), null);
});

test('camera capture reports backend validation failure rather than a saved photo', async () => {
    const originalDocument = globalThis.document;
    globalThis.document = {
        createElement: () => ({
            getContext: () => ({ drawImage() {} }),
            toBlob: callback => callback(new Blob(['test'], { type: 'image/jpeg' })),
        }),
    };
    try {
        const camera = itemVisionCamera({ saved: 'saved', failed: 'failed' });
        camera.open = true;
        camera.$refs = { video: { readyState: 2, videoWidth: 800, videoHeight: 600 } };
        camera.$wire = { upload: (_key, _file, done) => done(), saveCaptured: () => Promise.resolve(null) };
        camera.capture();
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(camera.message, 'failed');
        assert.equal(camera.busy, false);
        camera.$wire.saveCaptured = () => Promise.resolve(12);
        camera.capture();
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(camera.message, 'saved');
    } finally {
        globalThis.document = originalDocument;
    }
});
