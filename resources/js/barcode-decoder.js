import { BrowserMultiFormatReader } from '@zxing/browser';
import { BarcodeFormat, DecodeHintType } from '@zxing/library';

export function createBarcodeDecoder() {
    // Reuse one bounded canvas instead of allocating a full camera frame on each read.
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    if (!context) throw new Error('Canvas unavailable');
    const reader = new BrowserMultiFormatReader(new Map([
        [DecodeHintType.POSSIBLE_FORMATS, [
            BarcodeFormat.EAN_13, BarcodeFormat.EAN_8, BarcodeFormat.UPC_A,
            BarcodeFormat.UPC_E, BarcodeFormat.CODE_128, BarcodeFormat.CODE_39,
            BarcodeFormat.ITF, BarcodeFormat.QR_CODE,
        ]],
        [DecodeHintType.TRY_HARDER, true],
    ]));
    return video => {
        const scale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
        const width = Math.round(video.videoWidth * scale);
        const height = Math.round(video.videoHeight * scale);
        if (!width || !height) return null;
        if (canvas.width !== width) canvas.width = width;
        if (canvas.height !== height) canvas.height = height;
        try {
            context.drawImage(video, 0, 0, width, height);
            return reader.decodeFromCanvas(canvas).getText();
        } catch (error) {
            if (error.name === 'InvalidStateError') return null; // Camera orientation changed mid-frame.
            if (['NotFoundException', 'ChecksumException', 'FormatException'].includes(error.getKind?.())) return null;
            throw error;
        }
    };
}
