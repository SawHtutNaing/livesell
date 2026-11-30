export function assessFrame(rgba, width, height) {
    if (width < 3 || height < 3 || rgba.length !== width * height * 4) return null;
    const gray = new Float32Array(width * height);
    let brightness = 0;
    for (let i = 0; i < gray.length; i++) {
        gray[i] = 0.299 * rgba[i * 4] + 0.587 * rgba[i * 4 + 1] + 0.114 * rgba[i * 4 + 2];
        brightness += gray[i];
    }
    brightness /= gray.length;
    let sum = 0, squares = 0, n = 0;
    for (let y = 1; y < height - 1; y++) {
        for (let x = 1; x < width - 1; x++) {
            const i = y * width + x;
            const lap = gray[i - width] + gray[i + width] + gray[i - 1] + gray[i + 1] - 4 * gray[i];
            sum += lap;
            squares += lap * lap;
            n++;
        }
    }
    const sharpness = Math.max(0, squares / n - (sum / n) ** 2);
    return { sharpness, brightness, blurry: sharpness < 60, tooDark: brightness < 40, tooBright: brightness > 235 };
}

export function itemVisionCamera(labels) {
    return {
        labels, open: false, busy: false, stream: null, timer: null, quality: null, message: '', progress: 0,
        init() {
            this.onNavigate = () => this.stop();
            document.addEventListener('livewire:navigating', this.onNavigate);
        },
        async start() {
            this.message = '';
            if (!navigator.mediaDevices?.getUserMedia) {
                this.message = this.labels.unavailable;
                return;
            }
            if (this.open) return;
            this.open = true;
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                });
                if (!this.open) { stream.getTracks().forEach(track => track.stop()); return; }
                this.stream = stream;
                await this.$nextTick();
                this.$refs.video.srcObject = stream;
                await this.$refs.video.play();
                this.timer = window.setInterval(() => this.check(), 500);
            } catch {
                this.stop();
                this.message = this.labels.unavailable;
            }
        },
        check() {
            const video = this.$refs.video;
            if (!this.open || video.readyState < 2 || !video.videoWidth) return;
            const scale = Math.min(1, 512 / Math.max(video.videoWidth, video.videoHeight));
            const canvas = this.$refs.checkCanvas;
            canvas.width = Math.max(3, Math.round(video.videoWidth * scale));
            canvas.height = Math.max(3, Math.round(video.videoHeight * scale));
            const context = canvas.getContext('2d', { willReadFrequently: true });
            if (!context) return;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            this.quality = assessFrame(context.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height);
        },
        status() {
            if (!this.quality) return this.labels.checking;
            if (this.quality.tooDark) return this.labels.dark;
            if (this.quality.tooBright) return this.labels.bright;
            if (this.quality.blurry) return this.labels.blurry;
            return this.labels.clear;
        },
        good() {
            return this.quality && !this.quality.tooDark && !this.quality.tooBright && !this.quality.blurry;
        },
        capture() {
            const video = this.$refs.video;
            if (this.busy || !this.open || video.readyState < 2 || !video.videoWidth) return;
            this.busy = true;
            this.message = '';
            this.progress = 0;
            const scale = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => {
                if (!blob) { this.busy = false; this.message = this.labels.failed; return; }
                const file = new File([blob], 'camera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                this.$wire.upload('cameraPhoto', file, () => {
                    this.$wire.saveCaptured()
                        .then(photoId => { this.message = Number.isInteger(photoId) && photoId > 0 ? this.labels.saved : this.labels.failed; })
                        .catch(() => { this.message = this.labels.failed; })
                        .finally(() => { this.busy = false; });
                }, () => {
                    this.busy = false;
                    this.message = this.labels.failed;
                }, event => { this.progress = event.detail.progress; });
            }, 'image/jpeg', 0.85);
        },
        stop() {
            if (this.timer) window.clearInterval(this.timer);
            this.timer = null;
            this.stream?.getTracks().forEach(track => track.stop());
            if (this.$refs.video) this.$refs.video.srcObject = null;
            this.stream = null;
            this.quality = null;
            this.open = false;
        },
        destroy() {
            this.stop();
            document.removeEventListener('livewire:navigating', this.onNavigate);
        },
    };
}
