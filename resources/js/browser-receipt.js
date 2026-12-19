export function openReceiptWindow(labels) {
    const popup = window.open('', '_blank');
    if (!popup) throw new Error(labels.blocked);
    popup.opener = null;
    popup.document.write('<!doctype html><html><head><meta charset="utf-8"><title></title></head><body><aside><p></p><button type="button" disabled></button></aside><main></main></body></html>');
    popup.document.close();
    popup.document.title = labels.title;
    popup.document.querySelector('p').textContent = labels.loading;
    const button = popup.document.querySelector('button');
    button.textContent = labels.print;
    button.addEventListener('click', () => popup.print());
    return popup;
}

export async function printReceiptCanvas(popup, canvas, invoiceNumber, labels) {
    if (popup.closed) return;
    const doc = popup.document;
    const height = Math.ceil(canvas.height * 72 / canvas.width) + 4;
    const style = doc.createElement('style');
    style.textContent = `
        @page { size: 80mm ${height}mm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eee; color: #111; font: 14px sans-serif; }
        aside { padding: 16px; text-align: center; }
        button { padding: 10px 20px; cursor: pointer; }
        main { width: 80mm; margin: 0 auto; padding: 2mm 4mm; background: white; }
        img { display: block; width: 72mm; height: auto; }
        @media print {
            html, body { width: 80mm; margin: 0; padding: 0; background: white; }
            aside { display: none; }
            main { margin: 0; }
        }
    `;
    doc.head.appendChild(style);
    doc.title = `${labels.title} ${invoiceNumber}`;
    const image = doc.createElement('img');
    image.alt = `${labels.title} ${invoiceNumber}`;
    const dataUrl = canvas.toDataURL('image/png');
    const ready = new Promise((resolve, reject) => {
        const timeout = setTimeout(() => reject(new Error(labels.imageFailed)), 10000);
        image.onload = () => { clearTimeout(timeout); resolve(); };
        image.onerror = () => { clearTimeout(timeout); reject(new Error(labels.imageFailed)); };
    });
    image.src = dataUrl;
    doc.querySelector('main').appendChild(image);
    await ready;
    if (popup.closed) return;
    doc.querySelector('p').textContent = labels.instructions;
    doc.querySelector('button').disabled = false;
    popup.focus();
    popup.print();
}

export function waitForInvoiceData(invoiceId, dispatch, target = window, timeoutMs = 10000) {
    return new Promise((resolve, reject) => {
        const cleanup = () => {
            clearTimeout(timeout);
            target.removeEventListener('invoice-data-ready', handler);
        };
        const handler = event => {
            const data = event.detail?.[0];
            if (!data || Number(data.invoice_id) !== Number(invoiceId)) return;
            cleanup();
            resolve(data);
        };
        const timeout = setTimeout(() => {
            cleanup();
            reject(new Error('Timed out waiting for invoice data'));
        }, timeoutMs);
        target.addEventListener('invoice-data-ready', handler);
        try {
            dispatch();
        } catch (error) {
            cleanup();
            reject(error);
        }
    });
}
