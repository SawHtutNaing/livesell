@include('partials.receipt-logo-script')

<script>
    // Kept across wire:navigate visits, so a connected printer stays connected
    var printerDevice = window.printerDevice || null;
    var printerCharacteristic = window.printerCharacteristic || null;
    var invoiceData = null;

    // Keep data requests for Bluetooth printing separate from the preview renderer.
    var isPrinting = false;

    // Service/characteristic pairs used by Zywell / Zaywell / generic ESC-POS BLE printers.
    var SERVICE_MAP = [
        ['000018f0-0000-1000-8000-00805f9b34fb', '00002af1-0000-1000-8000-00805f9b34fb'],
        ['0000fff0-0000-1000-8000-00805f9b34fb', '0000fff2-0000-1000-8000-00805f9b34fb'],
        ['49535343-fe7d-4ae5-8fa9-9fafd205e455', '49535343-8841-43f4-a8d4-ecbe34729bb3'],
    ];

    // --- FIX: safely coerce Laravel decimal strings ("500.00") to real numbers ---
    function toNum(val) {
        if (val === null || val === undefined || val === '') return 0;
        const n = typeof val === 'string' ? parseFloat(val) : val;
        return isNaN(n) ? 0 : n;
    }

    // --- FIX: guarantee the Padauk webfont is fully loaded before we draw on canvas ---
    // Canvas does NOT wait for webfonts the way HTML does. If Padauk hasn't finished
    // downloading/parsing yet, the browser silently falls back to a system font with
    // different widths/heights — that's why layout looked "unstable" and varied by phone.
    var fontsReadyPromise = null;
    function ensureFontsLoaded() {
        if (!fontsReadyPromise) {
            // Padauk is split into Latin and Myanmar files. load() without sample text
            // only fetches the Latin file, so the first receipt drew Myanmar text in a
            // thinner fallback. The sample text makes it load both, regular and bold.
            const sample = 'ကခဂဃင ဆိုင်အမှတ် ၁၂၃ Invoice 0123';
            // allSettled + timeout: a font file that fails or is slow must never block
            // Preview or Print; we then draw with whatever font is available.
            const loads = Promise.allSettled([
                document.fonts.load('bold 30px Padauk', sample),
                document.fonts.load('30px Padauk', sample),
            ]).then(() => document.fonts.ready);
            fontsReadyPromise = Promise.race([loads, new Promise((resolve) => setTimeout(resolve, 3000))]);
        }
        return fontsReadyPromise;
    }

    // Listen for Livewire event (Preview button path only)
    // wire:navigate runs this script again on every visit; register the listener once.
    if (!window.__invoiceDataListener) {
        window.__invoiceDataListener = true;
        window.addEventListener('invoice-data-ready', event => {
            if (isPrinting) return; // print flow handles its own data
            invoiceData = event.detail[0];
            previewInvoice();
        });
    }

    function showModal(title, message, isError = false) {
        const modal = document.getElementById('statusModal');
        const titleEl = document.getElementById('statusTitle');
        const messageEl = document.getElementById('statusMessage');
        const iconEl = document.getElementById('statusIcon');
        const closeBtn = document.getElementById('closeModal');

        titleEl.textContent = title;
        messageEl.textContent = message;
        modal.classList.remove('hidden');

        if (isError) {
            iconEl.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100';
            iconEl.innerHTML = '<svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>';
            closeBtn.classList.remove('hidden');
        } else {
            iconEl.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100';
            closeBtn.classList.add('hidden');
        }
    }

    function hideModal() {
        document.getElementById('statusModal').classList.add('hidden');
    }

    document.getElementById('closeModal').addEventListener('click', hideModal);

    // Logo from Settings, loaded before drawing (see ReceiptLogo.load)
    var invoiceLogo = null;

    function loadInvoiceLogo(url) {
        return window.ReceiptLogo.load(url);
    }

    // Receipt lines the shop chose to show (Settings > Receipt). Missing = shown.
    function shows(key) {
        return !invoiceData.show || invoiceData.show[key] !== false;
    }

    function generateInvoiceCanvas(minimumHeight = 3500) {
        const canvas = document.getElementById('invoiceCanvas');
        const ctx = canvas.getContext('2d');

        // For 80mm thermal printer
        const width = 576;
        canvas.width = width;
        canvas.height = minimumHeight;

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000000';

        let y = 0;
        // Height of one line of 29px text. Kept tight (Myanmar stacked letters still fit).
        const ROW = 40;
        const centerX = width / 2;
        const leftMargin = 30;
        const rightMargin = width - 30;
        const labelWidth = 150;
        const currencySymbol = invoiceData.currency || 'Ks';

        // ============ LOGO + HEADER (CENTERED) ============
        // Laid out top-down (textBaseline 'top'): each block starts a fixed gap below
        // the previous one, whatever its font size, so lines never crowd each other.
        ctx.textBaseline = 'top';
        y = 20;

        // Preview shows the logo exactly as the printer will (black and white)
        if (shows('logo') && invoiceLogo && invoiceLogo.naturalWidth) {
            y += window.ReceiptLogo.draw(ctx, invoiceLogo, centerX, y, invoiceData.logo_size, invoiceData.logo_print_mode) + 14;
        }

        // Long text shrinks to fit the paper width, and wraps if it still doesn't fit.
        const headerWidth = rightMargin - leftMargin;
        const hasText = (v) => v && v !== 'null' && String(v).trim() !== '';

        if (shows('shop_name')) {
            y += drawFittedCentered(ctx, invoiceData.shop_name || invoiceData.shop_title || '', centerX, y, headerWidth, 46, 32, 1.2);
        }

        if (shows('shop_description') && hasText(invoiceData.shop_description)) {
            y += 4 + drawFittedCentered(ctx, invoiceData.shop_description, centerX, y + 4, headerWidth, 30, 24, 1.25);
        }

        if (shows('shop_address') && hasText(invoiceData.shop_address)) {
            y += 4 + drawFittedCentered(ctx, invoiceData.shop_address, centerX, y + 4, headerWidth, 27, 24, 1.25);
        }

        if (shows('shop_phone') && hasText(invoiceData.shop_phone)) {
            y += 4 + drawFittedCentered(ctx, invoiceData.shop_phone, centerX, y + 4, headerWidth, 30, 24, 1.2);
        }

        ctx.textBaseline = 'alphabetic';
        y += 12;

        // Separator line
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 36;

        // ============ INVOICE INFO SECTION (LEFT ALIGNED) ============
        ctx.textAlign = 'left';

        // Refund receipts say so clearly at the top
        if (invoiceData.is_refund) {
            ctx.textAlign = 'center';
            ctx.font = 'bold 34px Padauk, "Myanmar Text", Arial';
            ctx.fillText('ငွေပြန်အမ်း / REFUND', centerX, y);
            y += 40;
            if (invoiceData.original_invoice_number) {
                ctx.font = 'bold 27px Padauk, "Myanmar Text", Arial';
                ctx.fillText('for invoice ' + invoiceData.original_invoice_number, centerX, y);
                y += 40;
            }
            ctx.textAlign = 'left';
        }

        // Each line can be hidden in Settings > Receipt.
        // Payment and Remark are printed under the Total; delivery cost is in the totals.
        const infoRow = (label, value) => {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText(label, leftMargin, y);
            const lines = wrapTextLeft(ctx, String(value), leftMargin + labelWidth, y, width - leftMargin - labelWidth - 30, ROW);
            y += lines * ROW;
        };

        if (shows('invoice_number')) infoRow('Invoice', invoiceData.invoice_number);
        if (shows('date')) infoRow('Date', invoiceData.date);
        if (shows('seller') && hasText(invoiceData.seller)) infoRow('Seller', invoiceData.seller);
        if (shows('customer') && hasText(invoiceData.buyer_name)) infoRow('Customer', invoiceData.buyer_name);
        if (shows('customer_phone') && hasText(invoiceData.buyer_phone) && invoiceData.buyer_phone !== 'N/A') infoRow('Phone', invoiceData.buyer_phone);
        if (shows('customer_address') && hasText(invoiceData.buyer_address)) infoRow('Address', invoiceData.buyer_address);
        if (shows('delivery') && hasText(invoiceData.delivery_name)) infoRow('Delivery', invoiceData.delivery_name);

        y += 4;

        // Separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 36;

        // ============ ITEMS SECTION (LEFT ALIGNED) ============
        ctx.textAlign = 'left';
        invoiceData.items.forEach((item, index) => {
            // Item name: 24px * 1.2 = 29px
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            const itemName = `${item.name}`;
            const itemLines = wrapTextLeft(ctx, itemName, leftMargin, y, width - 60, ROW);
            y += itemLines * ROW;

            // Qty x Price: 24px * 1.2 = 29px
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            const unitText = shows('item_unit') && hasText(item.unit) ? ` ${item.unit}` : '';
            const qtyPriceText = `${item.qty}${unitText}  × ${toNum(item.price).toLocaleString()} ${currencySymbol}`;
            ctx.fillText(qtyPriceText, leftMargin, y);

            // Total on the right
            ctx.textAlign = 'right';
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText(toNum(item.total).toLocaleString() + ' ' + currencySymbol, rightMargin, y);

            ctx.textAlign = 'left';
            y += ROW + 4;
        });

        y += 2;

        // ============ TOTALS SECTION ============

        // Separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 38;

        // Subtotal/Discount: 26px * 1.2 = 31px
        ctx.font = 'bold 31px Padauk, "Myanmar Text", Arial';

        if (shows('subtotal')) {
            ctx.textAlign = 'left';
            ctx.fillText('Subtotal:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(toNum(invoiceData.subtotal).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 42;
        }

        if (shows('discount') && !invoiceData.is_refund) {
            ctx.textAlign = 'left';
            ctx.fillText('Discount:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(toNum(invoiceData.discount).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 42;
        }

        // Delivery cost sits with the amounts so the Total adds up on paper
        const deliveryCostNum = toNum(invoiceData.delivery_cost);
        if (shows('delivery_cost') && deliveryCostNum > 0) {
            ctx.textAlign = 'left';
            ctx.fillText('Delivery:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(deliveryCostNum.toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 42;
        }

        // Final separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 42;

        // Grand Total: 32px * 1.2 = 38px
        ctx.font = 'bold 38px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'left';
        ctx.fillText(invoiceData.is_refund ? 'Refund:' : 'Total:', leftMargin, y);
        ctx.textAlign = 'right';
        ctx.fillText(toNum(invoiceData.total).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
        y += 48;

        // Credit sale: what was paid and what is still owed
        if (shows('balance') && !invoiceData.is_refund && toNum(invoiceData.balance) > 0) {
            ctx.font = 'bold 31px Padauk, "Myanmar Text", Arial';
            ctx.textAlign = 'left';
            ctx.fillText('Paid:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(toNum(invoiceData.paid_amount).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 42;
            ctx.textAlign = 'left';
            ctx.fillText('Balance:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(toNum(invoiceData.balance).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 42;
            if (invoiceData.due_date) {
                ctx.font = 'bold 27px Padauk, "Myanmar Text", Arial';
                ctx.textAlign = 'left';
                ctx.fillText('Due ' + invoiceData.due_date, leftMargin, y);
                y += 40;
            }
            y += 6;
        }

        // Payment and Remark, under the Total
        ctx.textAlign = 'left';
        if (shows('payment') && invoiceData.payment_type) {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Payment', leftMargin, y);
            ctx.fillText(invoiceData.payment_type, leftMargin + labelWidth, y);
            y += ROW;
        }

        // Loyalty points: "+16  -50  (Balance 120)"
        if (shows('points') && (invoiceData.points_earned || invoiceData.points_used)) {
            const parts = [];
            if (invoiceData.points_earned) parts.push('+' + invoiceData.points_earned.toLocaleString());
            if (invoiceData.points_used) parts.push('-' + invoiceData.points_used.toLocaleString());
            if (invoiceData.points_balance !== null && invoiceData.points_balance !== undefined) {
                parts.push('(Balance ' + Number(invoiceData.points_balance).toLocaleString() + ')');
            }
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Points', leftMargin, y);
            ctx.fillText(parts.join('  '), leftMargin + labelWidth, y);
            y += ROW;
        }

        if (shows('remark') && invoiceData.remark && invoiceData.remark.trim() !== '') {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Remark', leftMargin, y);
            const remarkLines = wrapTextLeft(ctx, invoiceData.remark, leftMargin + labelWidth, y, width - leftMargin - labelWidth - 30, ROW);
            y += remarkLines * ROW;
        }

        // Bottom separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 40;

        // ============ FOOTER (CENTERED) ============
        // 24px * 1.2 = 29px
        ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'center';
        if (shows('thank_you')) {
            if (hasText(invoiceData.shop_thankyou_text)) {
                const thankYouLines = wrapTextLeft(ctx, invoiceData.shop_thankyou_text, leftMargin, y, width - 60, ROW, true, centerX);
                y += thankYouLines * ROW;
            } else {
                ctx.fillText('♥ ဝယ်ယူအားပေးမှုအတွက် ♥', centerX, y);
                y += ROW;
                ctx.fillText('ကျေးဇူးတင်ပါတယ်', centerX, y);
                y += ROW;
            }
        }
        y += 24;

        // Trim canvas
        if (y > canvas.height) return generateInvoiceCanvas(Math.ceil(y + 80));
        const trimmedCanvas = document.createElement('canvas');
        trimmedCanvas.width = width;
        trimmedCanvas.height = y;
        const trimmedCtx = trimmedCanvas.getContext('2d');
        trimmedCtx.fillStyle = '#ffffff';
        trimmedCtx.fillRect(0, 0, width, y);
        trimmedCtx.drawImage(canvas, 0, 0);

        return trimmedCanvas;
    }

    // Draws centred text, shrinking the font one pixel at a time (maxSize -> minSize)
    // until it fits maxWidth. If it still doesn't fit, it wraps onto more lines.
    // y is the first line's baseline. Returns the height used.
    function drawFittedCentered(ctx, text, centerX, y, maxWidth, maxSize, minSize, lineFactor) {
        const fontFor = (size) => `bold ${size}px Padauk, "Myanmar Text", Arial`;
        text = String(text).trim();
        let size = maxSize;
        ctx.font = fontFor(size);
        while (size > minSize && ctx.measureText(text).width > maxWidth) {
            size -= 1;
            ctx.font = fontFor(size);
        }

        const lineHeight = Math.round(size * lineFactor);
        const lines = splitToWidth(ctx, text, maxWidth);
        ctx.textAlign = 'center';
        lines.forEach((line, i) => ctx.fillText(line, centerX, y + i * lineHeight));

        return lines.length * lineHeight;
    }

    // Breaks text into lines no wider than maxWidth: at spaces first, and inside long
    // words (Myanmar text often has no spaces) between letter clusters.
    function splitToWidth(ctx, text, maxWidth) {
        const clusters = (word) => (window.Intl && Intl.Segmenter)
            ? Array.from(new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(word), (g) => g.segment)
            : Array.from(word);
        const lines = [];
        let line = '';

        for (const word of text.split(' ')) {
            const candidate = line ? line + ' ' + word : word;
            if (ctx.measureText(candidate).width <= maxWidth) { line = candidate; continue; }
            if (line) { lines.push(line); line = ''; }
            if (ctx.measureText(word).width <= maxWidth) { line = word; continue; }
            for (const c of clusters(word)) {
                if (line && ctx.measureText(line + c).width > maxWidth) { lines.push(line); line = c; }
                else { line += c; }
            }
        }
        if (line) lines.push(line);

        return lines;
    }

    // Helper function to wrap text with left alignment (can also center)
    function wrapTextLeft(ctx, text, x, y, maxWidth, lineHeight, isCentered = false, centerX = 0) {
        const words = text.split(' ');
        let line = '';
        let lineCount = 0;

        const originalTextAlign = ctx.textAlign; // Store original alignment
        if (isCentered) {
            ctx.textAlign = 'center';
            x = centerX; // Use centerX for drawing
        }

        for (let i = 0; i < words.length; i++) {
            const testLine = line + words[i] + ' ';
            const metrics = ctx.measureText(testLine);

            if (metrics.width > maxWidth && i > 0) {
                // Draw previous line
                ctx.fillText(line.trim(), x, y + (lineCount * lineHeight));
                line = words[i] + ' ';
                lineCount++;
            } else {
                line = testLine;
            }
        }
        // Draw the last line
        ctx.fillText(line.trim(), x, y + (lineCount * lineHeight));
        lineCount++;

        ctx.textAlign = originalTextAlign; // Restore original alignment

        return lineCount;
    }

    // --- FIX: async + waits for fonts before drawing ---
    async function previewInvoice() {
        const root = document.getElementById('invoice-preview');
        if (!root) return;
        await ensureFontsLoaded();
        invoiceLogo = await loadInvoiceLogo(invoiceData.logo_url);
        const canvas = generateInvoiceCanvas();
        const dataUrl = canvas.toDataURL('image/png');

        const image = document.getElementById('receipt-preview-image');
        image.src = dataUrl;
        image.hidden = false;

        // Print the very same bitmap shown in the preview. Build the frame ahead
        // of the click so print() runs directly in the user's button gesture.
        document.getElementById('receipt-print-frame')?.remove();
        const frame = document.createElement('iframe');
        frame.id = 'receipt-print-frame';
        frame.title = document.getElementById('receipt-browser-print').textContent.trim();
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:80mm;height:100mm;border:0';
        root.appendChild(frame);
        const doc = frame.contentDocument;
        const style = doc.createElement('style');
        const height = Math.ceil(canvas.height / canvas.width * 80);
        style.textContent = `@page{size:80mm ${height}mm;margin:0}html,body{margin:0;padding:0;width:80mm}img{display:block;width:80mm;height:auto;max-width:100%}`;
        doc.head.appendChild(style);
        doc.title = invoiceData.invoice_number;
        const printImage = doc.createElement('img');
        printImage.alt = invoiceData.invoice_number;
        await new Promise((resolve, reject) => {
            printImage.onload = resolve;
            printImage.onerror = reject;
            printImage.src = dataUrl;
            doc.body.appendChild(printImage);
        });
        document.getElementById('receipt-preview-status').hidden = true;
        document.getElementById('receipt-browser-print').disabled = false;
        document.getElementById('receipt-bluetooth-print').disabled = false;
    }

    function browserPrintInvoice() {
        const frame = document.getElementById('receipt-print-frame');
        if (!frame || document.getElementById('receipt-browser-print').disabled) return;
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }

    // ============================================================
    // BLUETOOTH CONNECTION
    // ============================================================

    // --- FIX: Android's gatt.connect() often resolves BEFORE the link is stable.
    // Fast phones finish service discovery inside that window; slower ones lose the
    // link first and throw "GATT Server is disconnected. Cannot retrieve services."
    // We now retry, wait for the stack to settle, and verify the link is still up. ---
    async function gattConnectWithRetry(device, attempts = 4) {
        for (let i = 1; i <= attempts; i++) {
            try {
                const server = await device.gatt.connect();
                await sleep(600); // let the Android BLE stack settle
                if (!device.gatt.connected) throw new Error('Link dropped right after connect');
                return server;
            } catch (err) {
                if (i === attempts) throw err;
                try { device.gatt.disconnect(); } catch (e) {}
                showModal('Connecting...', `Retrying connection (${i}/${attempts})...`);
                await sleep(400 * i); // backoff
            }
        }
    }

    // --- FIX: re-check the link before EVERY service call, reconnect if it died,
    // and fall back to enumerating all services if none of the known UUIDs match. ---
    async function discoverCharacteristic(device, server) {
        for (const [serviceUuid, charUuid] of SERVICE_MAP) {
            try {
                if (!device.gatt.connected) server = await gattConnectWithRetry(device);
                const service = await server.getPrimaryService(serviceUuid);
                return await service.getCharacteristic(charUuid);
            } catch (e) {
                if (!device.gatt.connected) {
                    server = await gattConnectWithRetry(device);
                }
            }
        }

        // Last resort: find any writable characteristic on the device.
        if (!device.gatt.connected) server = await gattConnectWithRetry(device);
        const services = await server.getPrimaryServices();
        for (const service of services) {
            const chars = await service.getCharacteristics();
            for (const c of chars) {
                if (c.properties.write || c.properties.writeWithoutResponse) return c;
            }
        }
        throw new Error('No writable printer characteristic found');
    }

    async function connectAndPrint(invoiceId) {
        try {
            if (!navigator.bluetooth) {
                showModal('Error', 'This browser cannot print via Bluetooth. Please open this page in Google Chrome on Android.', true);
                return;
            }

            // --- FIX: reuse an existing live connection instead of re-prompting
            // and re-handshaking on every single print. ---
            if (!printerDevice || !printerDevice.gatt.connected || !printerCharacteristic) {
                showModal('Connecting...', 'Please select your Zaywell printer');

                printerDevice = await navigator.bluetooth.requestDevice({
                    filters: [
                        { namePrefix: 'Zaywell' },
                        { namePrefix: 'Zywell' },
                        { namePrefix: 'POS' },
                        { namePrefix: 'Printer' },
                        { namePrefix: 'MTP' },
                        { namePrefix: 'BlueTooth' },
                        { namePrefix: 'RPP' },
                        { namePrefix: 'InnerPrinter' },
                        { namePrefix: 'BRINT' }
                    ],
                    optionalServices: SERVICE_MAP.map(s => s[0])
                });

                printerDevice.addEventListener('gattserverdisconnected', () => {
                    printerCharacteristic = null;
                });

                showModal('Connecting...', 'Connecting to ' + printerDevice.name);

                const server = await gattConnectWithRetry(printerDevice);
                printerCharacteristic = await discoverCharacteristic(printerDevice, server);
            }

            showModal('Loading...', 'Loading invoice data...');

            const preview = document.getElementById('invoice-preview');
            if (preview && String(invoiceId) === preview.dataset.invoiceId) {
                invoiceData = JSON.parse(preview.dataset.receipt);
                isPrinting = true;
                await printInvoiceCanvas();
                return;
            }

            // --- FIX: wait for the real invoice-data-ready event instead of a fixed
            // setTimeout. Slow phones were printing stale/blank data. ---
            isPrinting = true;
            invoiceData = null;

            const dataReady = new Promise((resolve) => {
                const handler = (event) => {
                    window.removeEventListener('invoice-data-ready', handler);
                    resolve(event.detail[0]);
                };
                window.addEventListener('invoice-data-ready', handler);
            });

            Livewire.dispatch('printInvoice', { invoiceId: invoiceId });

            const timeout = new Promise((_, reject) =>
                setTimeout(() => reject(new Error('Timed out waiting for invoice data')), 10000)
            );

            invoiceData = await Promise.race([dataReady, timeout]);

            await printInvoiceCanvas();

        } catch (error) {
            printerCharacteristic = null;
            showModal('Error', 'Failed to connect: ' + error.message, true);
        } finally {
            isPrinting = false;
        }
    }

    async function printInvoiceCanvas() {
        try {
            showModal('Printing...', 'Generating receipt image...');

            await ensureFontsLoaded();
            invoiceLogo = await loadInvoiceLogo(invoiceData.logo_url);

            const canvas = generateInvoiceCanvas();
            const ctx = canvas.getContext('2d');
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

            const width = canvas.width;
            const height = canvas.height;
            const bytesPerLine = Math.ceil(width / 8);

            // --- FIX: build the ENTIRE receipt as ONE raster image command,
            // instead of one GS v 0 command per pixel row. ---
            // Threshold raised from 128 -> 160 so anti-aliased glyph edges resolve
            // to solid black instead of dropping out as gray (fixes "blurry"/thin text).
            const THRESHOLD = 160;

            const header = new Uint8Array([
                0x1D, 0x76, 0x30, 0x00,          // GS v 0, mode 0 (normal)
                bytesPerLine & 0xff,
                (bytesPerLine >> 8) & 0xff,
                height & 0xff,
                (height >> 8) & 0xff
            ]);

            const bodyLen = bytesPerLine * height;
            const fullPayload = new Uint8Array(header.length + bodyLen);
            fullPayload.set(header, 0);

            let offset = header.length;
            for (let y = 0; y < height; y++) {
                for (let x = 0; x < width; x += 8) {
                    let byte = 0;
                    for (let bit = 0; bit < 8; bit++) {
                        const px = x + bit;
                        if (px < width) {
                            const i = (y * width + px) * 4;
                            const avg = (imageData.data[i] + imageData.data[i + 1] + imageData.data[i + 2]) / 3;
                            const alpha = imageData.data[i + 3];
                            if (alpha > 0 && avg < THRESHOLD) byte |= (1 << (7 - bit));
                        }
                    }
                    fullPayload[offset++] = byte;
                }
            }

            showModal('Printing...', 'Sending data to printer...');

            // Initialize printer
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x40])); // reset
            await sleep(150);
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x33, 0x00])); // line spacing 0
            await sleep(50);

            // --- FIX: 496 bytes assumed a negotiated high MTU. Some phones never
            // negotiate past the 23-byte default and either throw or corrupt rows.
            // 180 is safe across every stack; the printer still reassembles the
            // single raster command above. ---
            const CHUNK_SIZE = 180;
            const totalChunks = Math.ceil(fullPayload.length / CHUNK_SIZE);

            for (let i = 0; i < totalChunks; i++) {
                const start = i * CHUNK_SIZE;
                const end = Math.min(start + CHUNK_SIZE, fullPayload.length);
                const chunk = fullPayload.slice(start, end);

                await bleWriteWithRetry(chunk);

                // Pacing so the printer buffer and BLE stack don't get overwhelmed.
                if (i % 8 === 0) {
                    await sleep(15);
                    showModal('Printing...', `Progress: ${Math.round((i / totalChunks) * 100)}%`);
                }
            }

            await sleep(200);

            // Reset line spacing
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x32]));
            await sleep(200);

            // Feed paper
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x64, 0x05]));
            await sleep(300);

            // Cut paper
            await bleWriteWithRetry(new Uint8Array([0x1D, 0x56, 0x41, 0x00]));

            showModal('Success!', 'Invoice printed successfully!', false);
            setTimeout(hideModal, 2000);

        } catch (error) {
            showModal('Error', 'Printing failed: ' + error.message, true);
        }
    }

    // --- FIX: retry helper now RECONNECTS if the link died mid-receipt, and uses
    // writeValueWithoutResponse when the characteristic supports it (much faster
    // and far less likely to stall on weak radios). ---
    async function bleWriteWithRetry(data, attempt = 1) {
        try {
            if (!printerDevice || !printerDevice.gatt.connected || !printerCharacteristic) {
                const server = await gattConnectWithRetry(printerDevice);
                printerCharacteristic = await discoverCharacteristic(printerDevice, server);
            }

            if (printerCharacteristic.properties.writeWithoutResponse) {
                await printerCharacteristic.writeValueWithoutResponse(data);
            } else {
                await printerCharacteristic.writeValue(data);
            }
        } catch (err) {
            if (attempt >= 4) throw err;
            await sleep(100 * attempt);
            return bleWriteWithRetry(data, attempt + 1);
        }
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    if (document.getElementById('invoice-preview')) {
        invoiceData = JSON.parse(document.getElementById('invoice-preview').dataset.receipt);
        previewInvoice().catch(error => {
            console.error('Receipt preview failed', error);
            document.getElementById('receipt-preview-status').hidden = true;
            document.getElementById('receipt-preview-error').hidden = false;
        });
    }
</script>
