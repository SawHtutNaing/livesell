async function loadDecoder() {
    const { createBarcodeDecoder } = await import('./barcode-decoder');
    return createBarcodeDecoder();
}

export function barcodeCamera(labels, decoderLoader = loadDecoder) {
    let session = 0, stream = null, timer = null, startupTimer = null, recoveryTimer = null, decode = null;
    let previousOverflow = null, previousFocus = null;
    return {
        open: false, loading: false, error: '',
        init() {
            this.onLeave = () => this.stop();
            this.onVisibility = () => { if (document.hidden) this.stop(); };
            document.addEventListener('livewire:navigating', this.onLeave);
            document.addEventListener('visibilitychange', this.onVisibility);
            window.addEventListener('pagehide', this.onLeave);
        },
        async start() {
            if (this.open) return;
            this.error = '';
            if (!navigator.mediaDevices?.getUserMedia) { this.error = labels.unavailable; return; }
            const active = ++session;
            this.open = true;
            this.loading = true;
            previousFocus = document.activeElement;
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            await this.$nextTick();
            if (active !== session) return;
            this.$refs.close.focus();
            return this.connect(active);
        },
        async connect(active, recovering = false) {
            try {
                let acquired;
                try {
                    const video = { facingMode: { ideal: 'environment' } };
                    if (!recovering) {
                        video.width = { ideal: 1280 };
                        video.height = { ideal: 720 };
                    }
                    acquired = await navigator.mediaDevices.getUserMedia({
                        audio: false, video,
                    });
                } catch (error) {
                    if (active !== session) return;
                    if (!['OverconstrainedError', 'NotFoundError'].includes(error.name)) throw error;
                    acquired = await navigator.mediaDevices.getUserMedia({ audio: false, video: true });
                }
                if (active !== session) { acquired.getTracks().forEach(track => track.stop()); return; }
                stream = acquired;
                for (const track of stream.getTracks()) {
                    track.addEventListener('ended', () => this.fail(active, labels.failed), { once: true });
                }
                const video = this.$refs.video;
                // Some mobile browsers return a live track but never deliver the first frame.
                // Reopen once at the camera's default resolution, only after permission is granted.
                if (!recovering) {
                    recoveryTimer = setTimeout(() => {
                        if (active !== session || (video.readyState >= 2 && video.videoWidth && video.videoHeight)) return;
                        ++session;
                        this.release();
                        this.connect(session, true);
                    }, 3500);
                }
                startupTimer = setTimeout(() => this.fail(active, labels.failed), recovering ? 10000 : 15000);
                video.muted = true;
                video.srcObject = stream;
                await video.play();
                if (active !== session) return;
                const decoder = await decoderLoader();
                if (active !== session) return;
                decode = decoder;
                this.read(active);
            } catch (error) {
                this.fail(active, ['NotAllowedError', 'SecurityError'].includes(error.name) ? labels.denied
                    : error.name === 'NotFoundError' ? labels.notFound
                    : error.name === 'NotReadableError' ? labels.busy : labels.failed);
            }
        },
        fail(active, message) {
            if (active !== session) return;
            ++session;
            this.release();
            this.loading = false;
            this.error = message;
        },
        async read(active) {
            if (!this.open || active !== session) return;
            const video = this.$refs.video;
            try {
                const ready = video.readyState >= 2 && video.videoWidth && video.videoHeight;
                if (ready && this.loading) {
                    clearTimeout(startupTimer);
                    clearTimeout(recoveryTimer);
                    this.loading = false;
                }
                const value = ready ? await decode(video) : null;
                if (active !== session) return;
                if (value) {
                    this.stop();
                    try {
                        this.$wire.$set('scanCode', String(value), false);
                        await this.$wire.scan();
                    } catch { if (session === active + 1) this.error = labels.failed; }
                    return;
                }
            } catch {
                this.fail(active, labels.failed);
                return;
            }
            timer = setTimeout(() => this.read(active), 250);
        },
        release() {
            clearTimeout(timer);
            clearTimeout(startupTimer);
            clearTimeout(recoveryTimer);
            timer = null;
            decode = null;
            if (stream) stream.getTracks().forEach(track => track.stop());
            stream = null;
            const video = this.$refs.video;
            if (video) { video.pause(); video.srcObject = null; }
        },
        stop() {
            ++session;
            this.release();
            this.open = false;
            this.loading = false;
            this.error = '';
            if (previousOverflow !== null) document.body.style.overflow = previousOverflow;
            previousOverflow = null;
            if (previousFocus?.isConnected) previousFocus.focus({ preventScroll: true });
            previousFocus = null;
        },
        retry() { this.stop(); return this.start(); },
        beep() {
            try {
                const audio = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audio.createOscillator();
                const gain = audio.createGain();
                oscillator.frequency.value = 1400;
                gain.gain.value = 0.08;
                oscillator.connect(gain);
                gain.connect(audio.destination);
                oscillator.onended = () => audio.close();
                oscillator.start();
                oscillator.stop(audio.currentTime + 0.08);
            } catch {}
        },
        destroy() {
            this.stop();
            document.removeEventListener('livewire:navigating', this.onLeave);
            document.removeEventListener('visibilitychange', this.onVisibility);
            window.removeEventListener('pagehide', this.onLeave);
        },
    };
}
