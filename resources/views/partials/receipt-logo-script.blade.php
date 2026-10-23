<script>
    // Turns the shop logo into black-and-white dots for 80mm thermal printers.
    // Shared by the receipt (invoice list) and the logo preview in Settings.
    window.ReceiptLogo = {
        // Largest width x height of the logo on the 576px-wide receipt
        sizes: { small: [260, 150], medium: [380, 230], large: [520, 320] },

        load(url) {
            return new Promise((resolve) => {
                if (!url) return resolve(null);
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = () => resolve(null); // a missing logo must never block printing
                img.src = url;
            });
        },

        // Bounding box of the logo's visible pixels (not transparent, not near-white),
        // so a logo saved with wide empty margins is still drawn at a useful size.
        contentRect(img) {
            const full = { x: 0, y: 0, w: img.naturalWidth, h: img.naturalHeight };
            try {
                const k = Math.min(1, 800 / Math.max(img.naturalWidth, img.naturalHeight));
                const w = Math.max(1, Math.round(img.naturalWidth * k));
                const h = Math.max(1, Math.round(img.naturalHeight * k));
                const c = document.createElement('canvas');
                c.width = w; c.height = h;
                const cctx = c.getContext('2d');
                cctx.drawImage(img, 0, 0, w, h);
                const d = cctx.getImageData(0, 0, w, h).data;

                let minX = w, minY = h, maxX = -1, maxY = -1;
                for (let py = 0; py < h; py++) {
                    for (let px = 0; px < w; px++) {
                        const i = (py * w + px) * 4;
                        const blank = d[i + 3] < 16 || (d[i] > 245 && d[i + 1] > 245 && d[i + 2] > 245);
                        if (!blank) {
                            if (px < minX) minX = px;
                            if (px > maxX) maxX = px;
                            if (py < minY) minY = py;
                            if (py > maxY) maxY = py;
                        }
                    }
                }
                if (maxX < 0) return full;

                const pad = 4;
                minX = Math.max(0, minX - pad); minY = Math.max(0, minY - pad);
                maxX = Math.min(w - 1, maxX + pad); maxY = Math.min(h - 1, maxY + pad);
                return { x: minX / k, y: minY / k, w: (maxX - minX + 1) / k, h: (maxY - minY + 1) / k };
            } catch (e) {
                return full;
            }
        },

        // Draws the logo centred at the top (y) and returns its height.
        draw(ctx, img, centerX, y, size = 'medium', mode = 'bold') {
            const [maxW, maxH] = this.sizes[size] || this.sizes.medium;
            const src = this.contentRect(img);
            const scale = Math.min(maxW / src.w, maxH / src.h, 4);
            const w = Math.max(1, Math.round(src.w * scale));
            const h = Math.max(1, Math.round(src.h * scale));
            const x = Math.round(centerX - w / 2);

            ctx.save();
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(x, y, w, h);
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(img, src.x, src.y, src.w, src.h, x, y, w, h);
            ctx.restore();

            try {
                this.toThermal(ctx, x, y, w, h, mode);
            } catch (e) {
                // A logo from another site can't be read back; it then prints as drawn
            }
            return h;
        },

        // Light or coloured logos (pink lines, pastel text) are lost when a printer just
        // cuts at 50% grey. So the logo's darkest colour is first stretched to black and
        // its background to white, then:
        //   line  - a clean cut, for line drawings and text
        //   bold  - the same, with every line made 1 dot thicker on each side
        //   photo - Floyd–Steinberg dots, for photos and shaded logos
        toThermal(ctx, x, y, w, h, mode) {
            const image = ctx.getImageData(x, y, w, h);
            const d = image.data;
            const n = w * h;
            const lum = new Float32Array(n);
            const hist = new Uint32Array(256);
            let inked = 0;

            for (let i = 0; i < n; i++) {
                const a = d[i * 4 + 3] / 255; // transparent = paper white
                const l = 0.299 * d[i * 4] + 0.587 * d[i * 4 + 1] + 0.114 * d[i * 4 + 2];
                lum[i] = 255 - a * (255 - l);
                if (lum[i] < 240) { hist[Math.round(lum[i])]++; inked++; }
            }
            if (inked === 0) return;

            // Darkest ink = the 5% darkest inked pixels, so a few stray dark dots don't count
            let dark = 0, seen = 0;
            for (let v = 0; v < 256; v++) {
                seen += hist[v];
                if (seen >= inked * 0.05) { dark = v; break; }
            }
            const white = 248;
            const range = Math.max(1, white - dark);

            const out = new Uint8Array(n); // 1 = black dot
            if (mode === 'photo') {
                const v = new Float32Array(n);
                for (let i = 0; i < n; i++) v[i] = Math.min(255, Math.max(0, (lum[i] - dark) / range * 255));
                for (let py = 0; py < h; py++) {
                    for (let px = 0; px < w; px++) {
                        const i = py * w + px;
                        const value = v[i] < 128 ? 0 : 255;
                        const err = v[i] - value;
                        out[i] = value === 0 ? 1 : 0;
                        if (px + 1 < w) v[i + 1] += err * 7 / 16;
                        if (py + 1 < h) {
                            if (px > 0) v[i + w - 1] += err * 3 / 16;
                            v[i + w] += err * 5 / 16;
                            if (px + 1 < w) v[i + w + 1] += err * 1 / 16;
                        }
                    }
                }
            } else {
                for (let i = 0; i < n; i++) out[i] = (lum[i] - dark) / range < 0.62 ? 1 : 0;

                if (mode === 'bold') {
                    const src = out.slice();
                    for (let py = 0; py < h; py++) {
                        for (let px = 0; px < w; px++) {
                            if (src[py * w + px]) continue;
                            for (let dy = -1; dy <= 1 && !out[py * w + px]; dy++) {
                                for (let dx = -1; dx <= 1; dx++) {
                                    const qx = px + dx, qy = py + dy;
                                    if (qx >= 0 && qy >= 0 && qx < w && qy < h && src[qy * w + qx]) {
                                        out[py * w + px] = 1;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            for (let i = 0; i < n; i++) {
                const c = out[i] ? 0 : 255;
                d[i * 4] = d[i * 4 + 1] = d[i * 4 + 2] = c;
                d[i * 4 + 3] = 255;
            }
            ctx.putImageData(image, x, y);
        },
    };
</script>
