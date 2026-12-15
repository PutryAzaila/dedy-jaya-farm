/**
 * Client-side image downscale before upload (keeps uploads small on farm mobile data).
 * Long edge ≤ maxSize, re-encoded as WebP (JPEG fallback). EXIF orientation is applied
 * by createImageBitmap({imageOrientation:'from-image'}); metadata is dropped by the canvas.
 * Undecodable files (e.g. HEIC on most browsers) are returned unchanged — the server handles them.
 *
 * @param {File} file
 * @param {{maxSize?: number, quality?: number}} [options]
 * @returns {Promise<File>}
 */
export async function downscaleImage(file, { maxSize = 1920, quality = 0.82 } = {}) {
    if (!file?.type?.startsWith('image/') || file.type === 'image/gif' || file.type === 'image/svg+xml') {
        return file;
    }

    let bitmap;

    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file;
    }

    const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));

    if (scale === 1 && file.size < 1.5 * 1024 * 1024) {
        bitmap.close?.();

        return file;
    }

    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    context.imageSmoothingQuality = 'high';
    context.drawImage(bitmap, 0, 0, width, height);
    bitmap.close?.();

    const toBlob = (type) => new Promise((resolve) => canvas.toBlob(resolve, type, quality));
    let blob = await toBlob('image/webp');
    let extension = 'webp';

    if (!blob || blob.type !== 'image/webp') {
        blob = await toBlob('image/jpeg');
        extension = 'jpg';
    }

    if (!blob || blob.size >= file.size) {
        return file;
    }

    const baseName = file.name.replace(/\.[^.]+$/, '') || 'foto';

    return new File([blob], `${baseName}.${extension}`, { type: blob.type, lastModified: Date.now() });
}
