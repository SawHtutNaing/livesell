import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { openReceiptWindow, printReceiptCanvas, waitForInvoiceData } from '../../resources/js/browser-receipt.js';

const labels = {
    title: 'Receipt', print: 'Print', loading: 'Loading...', blocked: 'Allow pop-ups',
    imageFailed: 'Image failed', instructions: 'Select USB printer and 80mm paper',
    fixedPaper: 'Custom paper size: 80 × :height mm',
};

function popupFixture() {
    const elements = Object.fromEntries(['p', 'button', 'main'].map(tag => [tag, {
        children: [], disabled: true, textContent: '',
        appendChild(child) { this.children.push(child); },
        addEventListener(_type, callback) { this.click = callback; },
    }]));
    const styles = [];
    const popup = {
        closed: false, prints: 0, focused: false,
        document: {
            write(html) { this.html = html; }, close() {},
            querySelector: tag => elements[tag],
            createElement: tag => ({ tag }), head: { appendChild: style => styles.push(style) },
        },
        focus() { this.focused = true; }, print() { this.prints++; },
    };
    return { popup, elements, styles };
}

test('a blocked print window reports how to allow pop-ups', () => {
    globalThis.window = { open: () => null };
    try { assert.throws(() => openReceiptWindow(labels), /Allow pop-ups/); }
    finally { delete globalThis.window; }
});

test('computer printing waits for the receipt image and supports printing again after cancel', async () => {
    const { popup, elements, styles } = popupFixture();
    globalThis.window = { open: () => popup };
    try {
        assert.equal(openReceiptWindow(labels), popup);
        const pending = printReceiptCanvas(popup, {
            width: 576, height: 4800, toDataURL: () => 'data:image/png;base64,receipt',
        }, '<script>alert(1)</script>', labels);
        assert.equal(popup.prints, 0);
        assert.equal(elements.button.disabled, true);
        const image = elements.main.children[0];
        assert.equal(image.src, 'data:image/png;base64,receipt');
        image.onload();
        await pending;
        assert.equal(popup.prints, 1);
        assert.equal(popup.focused, true);
        assert.equal(elements.button.disabled, false);
        assert.match(styles[0].textContent, /@page\s*\{\s*size: auto; margin: 0;/);
        assert.doesNotMatch(styles[0].textContent, /size: 80mm/);
        assert.match(styles[0].textContent, /main \{ width: 72mm; max-width: 100%; margin: 0 auto; padding: 0;/);
        assert.match(elements.p.textContent, /80 × 601 mm/);
        assert.match(styles[0].textContent, /aside \{ display: none/);
        assert.equal(popup.document.title, 'Receipt <script>alert(1)</script>');
        assert.ok(!popup.document.html.includes('alert(1)'));
        elements.button.click();
        assert.equal(popup.prints, 2);
    } finally { delete globalThis.window; }
});

test('short receipts show their own paper length without imposing a fixed page on the roll', async () => {
    const { popup, elements, styles } = popupFixture();
    const pending = printReceiptCanvas(popup, {
        width: 576, height: 765, toDataURL: () => 'data:image/png;base64,receipt',
    }, 'SHORT-1', labels);
    elements.main.children[0].onload();
    await pending;
    assert.equal(elements.p.textContent, labels.instructions + '\nCustom paper size: 80 × 97 mm');
    assert.doesNotMatch(styles[0].textContent, /97mm/);
    assert.equal(popup.prints, 1);
});

test('a failed receipt image never opens the print dialog', async () => {
    const { popup, elements } = popupFixture();
    const pending = printReceiptCanvas(popup, { width: 576, height: 1000, toDataURL: () => 'data:image/png;base64,bad' }, 'INV-1', labels);
    elements.main.children[0].onerror();
    await assert.rejects(pending, /Image failed/);
    assert.equal(popup.prints, 0);
});

test('closing the print window skips the print dialog', async () => {
    const { popup, elements } = popupFixture();
    const pending = printReceiptCanvas(popup, { width: 576, height: 1000, toDataURL: () => 'data:image/png;base64,receipt' }, 'INV-1', labels);
    popup.closed = true;
    elements.main.children[0].onload();
    await pending;
    assert.equal(popup.prints, 0);
});

test('printing ignores another invoice response and removes the data listener once ready', async () => {
    const target = new EventTarget();
    let listeners = 0;
    const originalAdd = target.addEventListener.bind(target);
    const originalRemove = target.removeEventListener.bind(target);
    target.addEventListener = (...args) => { listeners++; originalAdd(...args); };
    target.removeEventListener = (...args) => { listeners--; originalRemove(...args); };
    const pending = waitForInvoiceData(42, () => {
        target.dispatchEvent(new CustomEvent('invoice-data-ready', { detail: [{ invoice_id: 41 }] }));
        assert.equal(listeners, 1);
        target.dispatchEvent(new CustomEvent('invoice-data-ready', { detail: [{ invoice_id: 42, total: 730000 }] }));
    }, target);
    assert.equal((await pending).total, 730000);
    assert.equal(listeners, 0);
});

test('an invoice timeout cleans up so a later print can succeed', async () => {
    const target = new EventTarget();
    await assert.rejects(waitForInvoiceData(1, () => {}, target, 1), /Timed out/);
    const pending = waitForInvoiceData(2, () => {
        target.dispatchEvent(new CustomEvent('invoice-data-ready', { detail: [{ invoice_id: 2 }] }));
    }, target);
    assert.equal((await pending).invoice_id, 2);
    await assert.rejects(waitForInvoiceData(3, () => { throw new Error('Request failed'); }, target), /Request failed/);
});

function receiptContext() {
    const view = readFileSync(new URL('../../resources/views/livewire/invoice-list.blade.php', import.meta.url), 'utf8');
    const source = view.split('<script>')[1].split('</script>')[0]
        .replace(/@js\(__\('([^']*)'\)\)/g, (_match, text) => JSON.stringify(text));
    function makeCanvas() {
        const canvas = {
            width: 0, drawn: [],
            set height(value) { this.rows = value; this.drawn = []; },
            get height() { return this.rows; },
        };
        const ctx = {
            measureText: text => ({ width: String(text).length * 15 }),
            fillRect() {}, beginPath() {}, moveTo() {}, lineTo() {}, stroke() {},
            fillText(text, _x, y) { if (y <= canvas.height) canvas.drawn.push(text); },
            drawImage(other) { canvas.drawn = [...other.drawn]; },
        };
        canvas.getContext = () => ctx;
        return canvas;
    }
    const canvas = makeCanvas();
    const context = vm.createContext({
        window: { addEventListener() {} },
        document: {
            getElementById: id => id === 'invoiceCanvas' ? canvas : { addEventListener() {} },
            createElement: makeCanvas,
        },
        Intl,
    });
    vm.runInContext(source, context);
    return context;
}

test('the shop address checkbox controls only the shop lines in preview and print', () => {
    const context = receiptContext();
    for (const computerPrint of [false, true]) {
        context.invoiceData = {
            items: [], total: 0, subtotal: 0, shop_address: '၈၂ လမ်း\r\nမန္တလေး',
            buyer_address: 'Customer address', shop_phone: '09-222333444', show: { shop_address: true },
        };
        const render = () => vm.runInContext(`generateInvoiceCanvas({ computerPrint: ${computerPrint} })`, context);
        const shown = render();
        assert.ok(shown.drawn.includes('၈၂ လမ်း'));
        assert.ok(shown.drawn.includes('မန္တလေး'));

        context.invoiceData.show.shop_address = false;
        const hidden = render();
        assert.ok(!hidden.drawn.includes('၈၂ လမ်း'));
        assert.ok(!hidden.drawn.includes('မန္တလေး'));
        assert.ok(hidden.drawn.includes('Customer address'));
        assert.ok(hidden.drawn.includes('09-222333444'));
        assert.ok(hidden.height < shown.height);

        context.invoiceData.show.shop_address = true;
        context.invoiceData.shop_address = null;
        assert.equal(render().height, hidden.height);
    }
});

test('long receipts redraw beyond the old canvas limit without losing the total and footer', () => {
    const context = receiptContext();
    context.invoiceData = {
        invoice_number: 'LONG-1', items: Array.from({ length: 70 }, (_,i) => ({ name: `Item ${i}`, qty: 1, price: 100, total: 100 })),
        show: { shop_name: false }, total: 7000, subtotal: 7000,
    };
    const receipt = vm.runInContext('generateInvoiceCanvas()', context);
    assert.ok(receipt.height > 3500);
    assert.ok(receipt.drawn.includes('Item 69'));
    assert.ok(receipt.drawn.includes('Total:'));
    assert.ok(receipt.drawn.includes('ကျေးဇူးတင်ပါတယ်'));
    const computer = vm.runInContext('generateInvoiceCanvas({ computerPrint: true })', context);
    assert.equal(computer.height, receipt.height - 40);
    assert.deepEqual(computer.drawn, receipt.drawn);
    context.invoiceData.show.thank_you = false;
    const noFooter = vm.runInContext('generateInvoiceCanvas({ computerPrint: true })', context);
    assert.ok(noFooter.drawn.includes('Total:'));
    assert.equal(noFooter.height, computer.height - 80);
});
