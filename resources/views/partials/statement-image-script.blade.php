{{-- Customer statement (စာရင်းရှင်းတမ်း) drawn on a canvas and saved as a PNG image. --}}
<link href="https://fonts.googleapis.com/css2?family=Padauk:wght@400;700&display=swap" rel="stylesheet">
<script>
window.CustomerStatement = window.CustomerStatement || (() => {
    const W = 1240;            // image width (px); drawn at 2x for sharp text
    const PAD = 72;
    const FONT = 'Padauk, "Myanmar Text", "Noto Sans Myanmar", system-ui, sans-serif';
    const C = {
        navy: '#0f2a4a', navy2: '#1d3f6b', ink: '#111827', text: '#374151', muted: '#6b7280',
        line: '#e5e7eb', zebra: '#f8fafc', head: '#eef2f7', amber: '#d97706', amberSoft: '#fff7ed',
        red: '#dc2626', redSoft: '#fef2f2', green: '#047857', white: '#ffffff',
    };

    const money = (n, cur) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }) + (cur ? ' ' + cur : '');

    function font(ctx, size, weight = 400) { ctx.font = `${weight} ${size}px ${FONT}`; }

    function fit(ctx, text, max) {
        text = String(text ?? '');
        if (ctx.measureText(text).width <= max) return text;
        while (text.length > 1 && ctx.measureText(text + '…').width > max) text = text.slice(0, -1);
        return text + '…';
    }

    function txt(ctx, text, x, y, { size = 20, weight = 400, color = C.text, align = 'left', max = 9999 } = {}) {
        font(ctx, size, weight);
        ctx.fillStyle = color;
        ctx.textAlign = align;
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(fit(ctx, text, max), x, y);
    }

    function rrect(ctx, x, y, w, h, r, fill, stroke) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
        if (fill) { ctx.fillStyle = fill; ctx.fill(); }
        if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = 1.5; ctx.stroke(); }
    }

    function loadImage(url) {
        return new Promise((resolve) => {
            if (!url) return resolve(null);
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = url;
        });
    }

    // Height first, so the canvas is exactly as tall as the content (matches the layout in draw())
    function measure(d) {
        let h = 660 + Math.max(1, d.invoices.length) * 58;  // header, bill-to, table head, rows, total bar
        if (d.payments.length) h += 166 + d.payments.length * 50;
        return h + 220;                                      // gap + footer
    }

    async function draw(d) {
        await Promise.all([
            document.fonts?.load(`700 20px Padauk`),
            document.fonts?.load(`400 20px Padauk`),
        ].filter(Boolean)).catch(() => {});
        const logo = await loadImage(d.shop.logo_url);

        const H = measure(d);
        const scale = 2;
        const canvas = document.createElement('canvas');
        canvas.width = W * scale;
        canvas.height = H * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        const cur = d.currency;
        const right = W - PAD;

        // Page
        ctx.fillStyle = C.white;
        ctx.fillRect(0, 0, W, H);

        // ---- Header band
        const grad = ctx.createLinearGradient(0, 0, W, 230);
        grad.addColorStop(0, C.navy);
        grad.addColorStop(1, C.navy2);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, 230);
        ctx.fillStyle = C.amber;
        ctx.fillRect(0, 230, W, 6);

        let nameX = PAD;
        if (logo) {
            rrect(ctx, PAD, 50, 130, 130, 18, C.white);
            const s = Math.min(110 / logo.width, 110 / logo.height);
            const lw = logo.width * s, lh = logo.height * s;
            ctx.drawImage(logo, PAD + (130 - lw) / 2, 50 + (130 - lh) / 2, lw, lh);
            nameX = PAD + 160;
        }
        txt(ctx, d.shop.name, nameX, 102, { size: 40, weight: 700, color: C.white, max: 560 });
        let hy = 138;
        if (d.shop.tagline) { txt(ctx, d.shop.tagline, nameX, hy, { size: 20, color: '#cbd5e1', max: 560 }); hy += 30; }
        if (d.shop.address) { txt(ctx, d.shop.address, nameX, hy, { size: 18, color: '#cbd5e1', max: 560 }); hy += 28; }
        if (d.shop.phone) { txt(ctx, 'Tel: ' + d.shop.phone, nameX, hy, { size: 18, color: '#cbd5e1', max: 560 }); }

        txt(ctx, 'STATEMENT', right, 96, { size: 44, weight: 700, color: '#fbbf24', align: 'right' });
        txt(ctx, 'စာရင်းရှင်းတမ်း', right, 134, { size: 22, color: C.white, align: 'right' });
        txt(ctx, 'No. ' + d.statement_no, right, 172, { size: 18, color: '#cbd5e1', align: 'right' });
        txt(ctx, 'Date: ' + d.date, right, 198, { size: 18, color: '#cbd5e1', align: 'right' });

        // ---- Bill to + balance card
        let y = 236 + 56;
        txt(ctx, 'BILL TO  ·  ဝယ်သူ', PAD, y, { size: 16, weight: 700, color: C.muted });
        txt(ctx, d.customer.name, PAD, y + 46, { size: 34, weight: 700, color: C.ink, max: 600 });
        if (d.customer.phone) txt(ctx, d.customer.phone, PAD, y + 84, { size: 21, color: C.text });
        if (d.customer.address) txt(ctx, d.customer.address, PAD, y + 118, { size: 19, color: C.muted, max: 600 });

        const cardW = 420, cardX = right - cardW, cardY = y - 30;
        rrect(ctx, cardX, cardY, cardW, 172, 16, C.amberSoft, '#fed7aa');
        txt(ctx, 'BALANCE DUE  ·  ပေးရန်ကျန်', cardX + 28, cardY + 42, { size: 16, weight: 700, color: '#9a3412' });
        txt(ctx, money(d.totals.balance), cardX + 28, cardY + 104, { size: 50, weight: 700, color: C.amber, max: cardW - 120 });
        font(ctx, 50, 700);
        const amtW = Math.min(ctx.measureText(money(d.totals.balance)).width, cardW - 120);
        txt(ctx, cur, cardX + 28 + amtW + 12, cardY + 104, { size: 22, weight: 700, color: '#9a3412' });
        if (d.totals.overdue > 0) {
            txt(ctx, 'Overdue: ' + money(d.totals.overdue, cur), cardX + 28, cardY + 146, { size: 19, weight: 700, color: C.red });
        } else {
            txt(ctx, d.totals.count + ' unpaid invoice' + (d.totals.count === 1 ? '' : 's'), cardX + 28, cardY + 146, { size: 19, color: '#9a3412' });
        }

        // ---- Unpaid invoices table
        y = cardY + 172 + 78;
        txt(ctx, 'Unpaid invoices', PAD, y, { size: 24, weight: 700, color: C.ink });
        txt(ctx, 'မပေးရသေးသော ဘောက်ချာများ', PAD + 210, y, { size: 18, color: C.muted });
        y += 22;

        const cols = [
            { key: 'number', label: 'Invoice', x: PAD + 20, align: 'left' },
            { key: 'date', label: 'Date', x: PAD + 220, align: 'left' },
            { key: 'due', label: 'Due', x: PAD + 400, align: 'left' },
            { key: 'total', label: 'Amount', x: PAD + 760, align: 'right' },
            { key: 'paid', label: 'Paid', x: PAD + 930, align: 'right' },
            { key: 'balance', label: 'Balance', x: right - 20, align: 'right' },
        ];
        rrect(ctx, PAD, y, right - PAD, 52, 10, C.navy);
        cols.forEach(c => txt(ctx, c.label.toUpperCase(), c.x, y + 33, { size: 16, weight: 700, color: C.white, align: c.align }));
        y += 52;

        if (!d.invoices.length) {
            ctx.fillStyle = C.zebra;
            ctx.fillRect(PAD, y, right - PAD, 58);
            txt(ctx, 'Nothing owed — thank you!', W / 2, y + 37, { size: 20, color: C.green, align: 'center' });
            y += 58;
        }
        d.invoices.forEach((inv, i) => {
            if (i % 2 === 1) { ctx.fillStyle = C.zebra; ctx.fillRect(PAD, y, right - PAD, 58); }
            ctx.fillStyle = C.line; ctx.fillRect(PAD, y + 57, right - PAD, 1);
            const by = y + 37;
            txt(ctx, inv.number, cols[0].x, by, { size: 20, weight: 700, color: C.ink, max: 180 });
            txt(ctx, inv.date, cols[1].x, by, { size: 19, color: C.text });
            txt(ctx, inv.due || '—', cols[2].x, by, { size: 19, weight: inv.overdue ? 700 : 400, color: inv.overdue ? C.red : C.text });
            if (inv.overdue) {
                font(ctx, 19, 700);
                const px = cols[2].x + ctx.measureText(inv.due).width + 12;
                const label = inv.days_overdue + 'd late';
                font(ctx, 14, 700);
                const pw = ctx.measureText(label).width + 18;
                rrect(ctx, px, y + 18, pw, 26, 13, C.redSoft, '#fecaca');
                txt(ctx, label, px + pw / 2, y + 36, { size: 14, weight: 700, color: C.red, align: 'center' });
            }
            txt(ctx, money(inv.total), cols[3].x, by, { size: 19, color: C.text, align: 'right' });
            txt(ctx, money(inv.paid), cols[4].x, by, { size: 19, color: C.green, align: 'right' });
            txt(ctx, money(inv.balance), cols[5].x, by, { size: 20, weight: 700, color: C.ink, align: 'right' });
            y += 58;
        });

        // Total bar
        y += 16;
        rrect(ctx, PAD + 460, y, right - PAD - 460, 58, 10, C.amber);
        txt(ctx, 'TOTAL BALANCE DUE', PAD + 488, y + 37, { size: 18, weight: 700, color: C.white });
        txt(ctx, money(d.totals.balance, cur), right - 20, y + 39, { size: 26, weight: 700, color: C.white, align: 'right' });
        y += 58;

        // ---- Recent payments
        if (d.payments.length) {
            y += 40 + 44;
            txt(ctx, 'Recent payments', PAD, y, { size: 24, weight: 700, color: C.ink });
            txt(ctx, 'နောက်ဆုံး ပေးချေမှုများ', PAD + 210, y, { size: 18, color: C.muted });
            y += 26;
            rrect(ctx, PAD, y, right - PAD, 46, 10, C.head);
            const pc = [PAD + 20, PAD + 220, PAD + 440];
            txt(ctx, 'DATE', pc[0], y + 30, { size: 15, weight: 700, color: C.muted });
            txt(ctx, 'INVOICE', pc[1], y + 30, { size: 15, weight: 700, color: C.muted });
            txt(ctx, 'METHOD', pc[2], y + 30, { size: 15, weight: 700, color: C.muted });
            txt(ctx, 'AMOUNT', right - 20, y + 30, { size: 15, weight: 700, color: C.muted, align: 'right' });
            y += 46 + 10;
            d.payments.forEach((p) => {
                ctx.fillStyle = C.line; ctx.fillRect(PAD, y + 39, right - PAD, 1);
                txt(ctx, p.date, pc[0], y + 27, { size: 18, color: C.text });
                txt(ctx, p.invoice, pc[1], y + 27, { size: 18, color: C.text, max: 200 });
                txt(ctx, p.method || '—', pc[2], y + 27, { size: 18, color: C.muted, max: 360 });
                txt(ctx, money(p.amount, cur), right - 20, y + 27, { size: 18, weight: 700, color: C.green, align: 'right' });
                y += 50;
            });
        }

        // ---- Footer
        const fy = H - 150;
        ctx.fillStyle = C.line;
        ctx.fillRect(PAD, fy, right - PAD, 1);
        txt(ctx, 'Please settle the balance due at your earliest convenience.', PAD, fy + 46, { size: 19, color: C.text });
        txt(ctx, 'ကျန်ငွေကို အမြန်ဆုံး ပေးချေပေးပါရန် မေတ္တာရပ်ခံအပ်ပါသည်။ ကျေးဇူးတင်ပါသည်။', PAD, fy + 80, { size: 19, color: C.text, max: right - PAD });
        txt(ctx, 'Generated ' + d.generated_at, PAD, fy + 120, { size: 15, color: C.muted });
        if (d.shop.phone) txt(ctx, 'Questions? Call ' + d.shop.phone, right, fy + 120, { size: 15, weight: 700, color: C.navy, align: 'right' });

        // Bottom accent
        ctx.fillStyle = C.navy;
        ctx.fillRect(0, H - 10, W, 10);

        return canvas;
    }

    async function download(d) {
        const canvas = await draw(d);
        const safe = String(d.customer.name || 'customer').replace(/[\\/:*?"<>|\s]+/g, '-');
        const blob = await new Promise((res) => canvas.toBlob(res, 'image/png'));
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `statement-${safe}-${d.date.replace(/\s+/g, '-')}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 2000);
        return canvas;
    }

    return { draw, download };
})();
</script>
