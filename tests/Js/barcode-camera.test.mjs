import test from 'node:test';
import assert from 'node:assert/strict';
import JsBarcode from 'jsbarcode';
import { barcodeCamera } from '../../resources/js/barcode-camera.js';
import { createBarcodeDecoder } from '../../resources/js/barcode-decoder.js';

const labels = { unavailable: 'unavailable', denied: 'denied', notFound: 'not found', busy: 'busy', failed: 'failed' };
const flush = () => new Promise(resolve => setImmediate(resolve));
const deferred = () => { let resolve; const promise = new Promise(r => { resolve = r; }); return { promise, resolve }; };
const makeStream = () => {
    const track = Object.assign(new EventTarget(), { stopped: false, stop() { this.stopped = true; } });
    return { track, getTracks: () => [track] };
};

function fixture(t, loader = async () => () => null) {
    const originals = Object.fromEntries(['navigator', 'document', 'window'].map(key => [key, Object.getOwnPropertyDescriptor(globalThis, key)]));
    const stream = makeStream();
    const media = { getUserMedia: async () => stream };
    const doc = Object.assign(new EventTarget(), { body: { style: { overflow: '' } }, activeElement: { isConnected: true, focus() {} }, hidden: false });
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { mediaDevices: media } });
    globalThis.document = doc;
    globalThis.window = new EventTarget();
    const state = barcodeCamera(labels, loader);
    const video = { readyState: 2, videoWidth: 1280, videoHeight: 720, srcObject: null, play: async () => {}, pause() {} };
    const calls = [];
    state.$refs = { video, close: { focus() {} } };
    state.$nextTick = async () => {};
    state.$wire = { $set: (...args) => calls.push(args), scan: async () => calls.push('scan') };
    state.init();
    t.after(() => {
        state.destroy();
        for (const [key, descriptor] of Object.entries(originals)) {
            if (descriptor) Object.defineProperty(globalThis, key, descriptor);
            else delete globalThis[key];
        }
    });
    return { state, stream, media, video, calls, doc };
}

test('camera scanning works without BarcodeDetector and submits exactly once', async t => {
    const f = fixture(t, async () => () => '8850001112223');
    await f.state.start(); await flush();
    assert.deepEqual(f.calls, [['scanCode', '8850001112223', false], 'scan']);
    assert.equal(f.state.open, false);
    assert.equal(f.stream.track.stopped, true);
    assert.equal(f.video.srcObject, null);
    assert.equal(f.doc.body.style.overflow, '');
});

test('camera denial leaves a retry action and succeeds once permission is granted', async t => {
    const f = fixture(t, async () => () => 'PJ-1');
    f.media.getUserMedia = async () => { throw Object.assign(new Error(), { name: 'NotAllowedError' }); };
    await f.state.start();
    assert.equal(f.state.open, true); assert.equal(f.state.loading, false); assert.equal(f.state.error, 'denied');
    f.media.getUserMedia = async () => makeStream();
    await f.state.retry(); await flush();
    assert.equal(f.state.error, ''); assert.equal(f.calls.at(-1), 'scan');
});

test('a camera-less browser shows a useful message instead of hiding the control', async t => {
    const f = fixture(t);
    delete navigator.mediaDevices;
    await f.state.start();
    assert.equal(f.state.open, false); assert.equal(f.state.error, 'unavailable');
});

test('a desktop camera can fall back from rear-camera constraints', async t => {
    const f = fixture(t);
    const constraints = [];
    f.media.getUserMedia = async options => {
        constraints.push(options);
        if (constraints.length === 1) throw Object.assign(new Error(), { name: 'OverconstrainedError' });
        return f.stream;
    };
    await f.state.start();
    assert.equal(constraints[0].video.facingMode.ideal, 'environment');
    assert.equal(constraints[1].video, true);
    assert.equal(f.video.srcObject, f.stream);
});

test('closing and reopening while permission is pending stops the old stream only', async t => {
    const f = fixture(t);
    const old = makeStream(); const pending = deferred();
    f.media.getUserMedia = () => pending.promise;
    const first = f.state.start(); await flush();
    f.state.stop();
    f.media.getUserMedia = async () => f.stream;
    await f.state.start();
    pending.resolve(old); await first;
    assert.equal(old.track.stopped, true); assert.equal(f.stream.track.stopped, false);
    assert.equal(f.video.srcObject, f.stream); assert.equal(f.state.open, true);
});

test('a late decode after closing cannot add an item or affect a reopened camera', async t => {
    const pending = deferred(); let reads = 0;
    const f = fixture(t, async () => () => { reads++; return pending.promise; });
    await f.state.start();
    assert.equal(reads, 1);
    f.state.stop();
    pending.resolve('STALE'); await flush();
    assert.deepEqual(f.calls, []); assert.equal(f.state.open, false);
});

test('navigation and backgrounding release the camera and restore scrolling', async t => {
    const f = fixture(t);
    await f.state.start();
    assert.equal(f.doc.body.style.overflow, 'hidden');
    f.doc.dispatchEvent(new Event('livewire:navigating'));
    assert.equal(f.stream.track.stopped, true); assert.equal(f.state.open, false);
    const next = makeStream(); f.media.getUserMedia = async () => next;
    await f.state.start(); f.doc.hidden = true; f.doc.dispatchEvent(new Event('visibilitychange'));
    assert.equal(next.track.stopped, true); assert.equal(f.doc.body.style.overflow, '');
});

test('decoder loads after closing without restarting the camera', async t => {
    const pending = deferred(); const f = fixture(t, () => pending.promise);
    const start = f.state.start(); await flush();
    f.state.stop(); pending.resolve(() => 'LATE'); await start;
    assert.equal(f.stream.track.stopped, true); assert.deepEqual(f.calls, []);
});

test('an interrupted track offers retry, and a stale result cannot submit', async t => {
    const pending = deferred();
    const f = fixture(t, async () => () => pending.promise);
    await f.state.start();
    f.stream.track.dispatchEvent(new Event('ended'));
    assert.equal(f.state.error, 'failed');
    assert.equal(f.video.srcObject, null);
    const next = makeStream();
    f.media.getUserMedia = async () => next;
    await f.state.retry();
    assert.equal(f.video.srcObject, next);
    f.state.stop();
    pending.resolve('OLD'); await flush();
    assert.deepEqual(f.calls, []);
});

test('a stalled first preview reopens once and only submits the recovered scan', async t => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const f = fixture(t, async () => () => 'NEW');
    const next = makeStream(), oldPlay = deferred();
    f.video.readyState = 0;
    f.video.play = () => oldPlay.promise;
    const start = f.state.start(); await flush();
    f.media.getUserMedia = async options => {
        assert.equal(options.video.width, undefined);
        assert.equal(options.video.facingMode.ideal, 'environment');
        return next;
    };
    f.video.play = async () => { f.video.readyState = 2; };
    t.mock.timers.tick(3500); await flush();
    oldPlay.resolve(); await start;
    assert.equal(f.stream.track.stopped, true);
    assert.equal(next.track.stopped, true);
    assert.deepEqual(f.calls, [['scanCode', 'NEW', false], 'scan']);
});

test('a second stalled preview releases the camera and offers a manual retry', async t => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const f = fixture(t);
    f.video.readyState = 0;
    await f.state.start();
    assert.equal(f.state.loading, true);
    const next = makeStream();
    f.media.getUserMedia = async () => next;
    t.mock.timers.tick(3500); await flush();
    t.mock.timers.tick(10000);
    assert.equal(next.track.stopped, true);
    assert.equal(f.state.error, 'failed');
    assert.equal(f.state.loading, false);
    assert.equal(f.stream.track.stopped, true);
});

for (const [format, code] of [['CODE128', 'SPARE-00128'], ['EAN13', '5901234123457']]) {
    test(`decodes real ${format} pixels and ignores empty frames`, t => checkBarcode(t, format, code));
}

function checkBarcode(t, format, code) {
    const original = Object.getOwnPropertyDescriptor(globalThis, 'document');
    const video = {};
    const target = {}; JsBarcode(target, code, { format, displayValue: false, flat: true });
    const bits = '0'.repeat(12) + target.encodings[0].data + '0'.repeat(12);
    video.videoWidth = bits.length * 3; video.videoHeight = 120;
    let blank = true;
    globalThis.document = { createElement: () => ({
        width: video.videoWidth, height: video.videoHeight,
        getContext: () => ({ drawImage() {}, getImageData: () => {
            const data = new Uint8ClampedArray(video.videoWidth * video.videoHeight * 4);
            for (let y = 0; y < video.videoHeight; y++) for (let x = 0; x < video.videoWidth; x++) {
                const value = !blank && bits[Math.floor(x / 3)] === '1' ? 0 : 255;
                data.set([value, value, value, 255], (y * video.videoWidth + x) * 4);
            }
            return { data };
        } }),
    }) };
    t.after(() => {
        if (original) Object.defineProperty(globalThis, 'document', original); else delete globalThis.document;
    });
    const decode = createBarcodeDecoder();
    assert.equal(decode(video), null);
    blank = false;
    assert.equal(decode(video), code);
}
