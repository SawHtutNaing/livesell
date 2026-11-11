{{--
    Barcode stickers: drawn as HTML + SVG barcodes (JsBarcode) at real size in millimetres.
    Printing uses its own hidden frame, so nothing else on the page (receipts, invoices) is affected.
--}}
<script>
window.ShopLabels = window.ShopLabels || (() => {
    const FONT = 'Padauk, "Myanmar Text", "Noto Sans Myanmar", Arial, sans-serif';

    // Base font size (pt) for each sticker size
    const FS = { thermal_40x30: 6.6, thermal_50x30: 7.2, a4_24: 8.6, a4_40: 6.6 };

    function css(s) {
        const fs = FS[s.format] || 7;
        return `
        .slbl { width:${s.width}mm; height:${s.height}mm; box-sizing:border-box; padding:1.1mm 1.6mm 0.9mm;
                display:flex; flex-direction:column; overflow:hidden; background:#fff; color:#000;
                font-family:${FONT}; font-size:${fs}pt; }
        .slbl-shop { font-size:${(fs * 0.86).toFixed(2)}pt; font-weight:700; text-align:center; letter-spacing:.03em;
                     text-transform:uppercase; line-height:1.15; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .slbl-name { text-align:center; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .slbl-bc { flex:1 1 auto; min-height:0; display:flex; align-items:center; justify-content:center; padding:.3mm 0; }
        .slbl-bc svg { width:100%; height:100%; display:block; }
        .slbl-foot { display:flex; justify-content:space-between; align-items:baseline; gap:1mm; line-height:1.1; }
        .slbl-code { font-size:${(fs * 0.84).toFixed(2)}pt; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .slbl-var { font-size:${(fs * 1.1).toFixed(2)}pt; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .slbl-price { font-size:${(fs * 1.5).toFixed(2)}pt; font-weight:700; white-space:nowrap; margin-left:auto; }
        .slbl-cur { font-size:${(fs * 0.8).toFixed(2)}pt; font-weight:700; }
        .slbl-empty { width:${s.width}mm; height:${s.height}mm; }
        `;
    }

    function eanValid(code, len) {
        if (!new RegExp(`^\\d{${len}}$`).test(code)) return false;
        const d = code.split('').map(Number);
        const check = d.pop();
        let sum = 0;
        d.reverse().forEach((n, i) => { sum += n * (i % 2 === 0 ? 3 : 1); });
        return (10 - sum % 10) % 10 === check;
    }

    function barcodeSvg(code, showNumber) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const format = eanValid(code, 13) ? 'EAN13' : (eanValid(code, 8) ? 'EAN8' : 'CODE128');
        try {
            window.JsBarcode(svg, code, {
                format, width: 2, height: 64, margin: 0, displayValue: showNumber,
                fontSize: 17, textMargin: 1, font: 'Arial', fontOptions: 'bold',
                background: '#ffffff', lineColor: '#000000', flat: format !== 'EAN13',
            });
        } catch (e) {
            window.JsBarcode(svg, code, { format: 'CODE128', width: 2, height: 64, margin: 0, displayValue: showNumber, fontSize: 17, font: 'Arial' });
        }
        // Scale with the sticker instead of fixed pixels
        const w = parseFloat(svg.getAttribute('width')), h = parseFloat(svg.getAttribute('height'));
        svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        svg.removeAttribute('width');
        svg.removeAttribute('height');
        svg.removeAttribute('style');
        return svg;
    }

    function el(tag, cls, text) {
        const e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }

    function money(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }

    function label(l, s) {
        const box = el('div', 'slbl');
        if (s.fields.shop_name && s.shop) box.appendChild(el('div', 'slbl-shop', s.shop));
        if (s.fields.item_name) box.appendChild(el('div', 'slbl-name', l.name));
        const bc = el('div', 'slbl-bc');
        bc.appendChild(barcodeSvg(l.barcode, !!s.fields.barcode_number));
        box.appendChild(bc);
        const showVariant = !!l.variant;
        const showCode = !showVariant && s.fields.code && l.code && l.code !== l.barcode;
        const showPrice = s.fields.price && l.price !== null && l.price !== undefined;
        if (showVariant || showCode || showPrice) {
            const foot = el('div', 'slbl-foot');
            if (showVariant) foot.appendChild(el('span', 'slbl-var', l.variant));
            if (showCode) foot.appendChild(el('span', 'slbl-code', l.code));
            if (showPrice) {
                const p = el('span', 'slbl-price', money(l.price) + ' ');
                p.appendChild(el('span', 'slbl-cur', s.currency));
                foot.appendChild(p);
            }
            box.appendChild(foot);
        }
        return box;
    }

    /** Every sticker to print, in order (each line repeated qty times). */
    function expand(s) {
        const out = [];
        s.labels.forEach(l => { for (let i = 0; i < l.qty; i++) out.push(l); });
        return out;
    }

    function pageCount(s) {
        const n = expand(s).length;
        if (!n) return 0;
        if (!s.cols) return n;
        return Math.ceil((n + s.skip) / (s.cols * s.rows));
    }

    /** One sample sticker per item, for the screen. */
    function preview(container, s) {
        container.innerHTML = '';
        const style = el('style');
        style.textContent = css(s) + `.slbl{outline:1px dashed #9ca3af;}`;
        container.appendChild(style);
        s.labels.forEach(l => {
            const wrap = el('div', 'slbl-wrap');
            wrap.style.cssText = 'display:inline-flex;flex-direction:column;align-items:center;gap:4px;margin:0 14px 14px 0;vertical-align:top;';
            const zoom = el('div');
            zoom.style.cssText = 'zoom:2;box-shadow:0 1px 3px rgba(0,0,0,.15);';
            zoom.appendChild(label(l, s));
            wrap.appendChild(zoom);
            wrap.appendChild(el('div', '', '× ' + l.qty));
            wrap.lastChild.style.cssText = 'font:600 12px system-ui;color:#4b5563;';
            container.appendChild(wrap);
        });
    }

    function printDocument(s) {
        const all = expand(s);
        const body = el('div');
        let pageCss;

        if (!s.cols) {
            // Thermal roll: one sticker per page, page = sticker
            pageCss = `@page { size: ${s.width}mm ${s.height}mm; margin: 0; }
                       html, body { margin:0; padding:0; }
                       .slbl { page-break-after: always; break-after: page; }
                       .slbl:last-child { page-break-after: auto; break-after: auto; }`;
            all.forEach(l => body.appendChild(label(l, s)));
        } else {
            // A4 sheet: grid of stickers, starting after the ones already used
            const per = s.cols * s.rows;
            const cells = Array(s.skip).fill(null).concat(all);
            const top = ((297 - s.rows * s.height) / 2) + s.offset_top;
            const left = ((210 - s.cols * s.width) / 2) + s.offset_left;
            pageCss = `@page { size: A4; margin: 0; }
                       html, body { margin:0; padding:0; }
                       .sheet { width:210mm; height:297mm; box-sizing:border-box; padding:${top}mm 0 0 ${left}mm;
                                display:grid; grid-template-columns: repeat(${s.cols}, ${s.width}mm);
                                grid-auto-rows: ${s.height}mm; align-content:start; overflow:hidden;
                                page-break-after: always; break-after: page; }
                       .sheet:last-child { page-break-after: auto; break-after: auto; }`;
            for (let i = 0; i < cells.length; i += per) {
                const sheet = el('div', 'sheet');
                cells.slice(i, i + per).forEach(l => sheet.appendChild(l ? label(l, s) : el('div', 'slbl-empty')));
                body.appendChild(sheet);
            }
        }

        return { css: css(s) + pageCss + `* { -webkit-print-color-adjust: exact; print-color-adjust: exact; }`, body };
    }

    async function print(s) {
        if (!expand(s).length) return;
        const { css: style, body } = printDocument(s);
        const frame = document.createElement('iframe');
        frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';
        document.body.appendChild(frame);
        const doc = frame.contentDocument;
        doc.open();
        doc.write(`<!doctype html><html><head><meta charset="utf-8"><title>Stickers</title>
            <link href="https://fonts.googleapis.com/css2?family=Padauk:wght@400;700&display=swap" rel="stylesheet">
            <style>${style}</style></head><body></body></html>`);
        doc.close();
        while (body.firstChild) doc.body.appendChild(doc.adoptNode(body.firstChild));
        try {
            await Promise.race([doc.fonts.ready, new Promise(r => setTimeout(r, 2500))]);
        } catch (e) {}
        await new Promise(r => setTimeout(r, 150));
        frame.contentWindow.focus();
        frame.contentWindow.print();
        setTimeout(() => frame.remove(), 60000);
    }

    return { preview, print, pageCount, expand, printDocument };
})();
</script>
