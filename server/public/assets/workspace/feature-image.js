import { esc } from './ui.js';

export function featureImageUrl(item) {
    if (!item?.image_url) return '';
    try {
        const url = new URL(item.image_url, location.origin);
        return url.origin === location.origin && url.pathname.startsWith('/api/') ? url.pathname + url.search : '';
    } catch {
        return '';
    }
}

export function featureImage(item, classes, lazy = false) {
    const url = featureImageUrl(item);
    return url ? `<img class="${classes}" src="${esc(url)}" alt="${esc(item.image_alt_text || '')}" width="960" height="540" decoding="async"${lazy ? ' loading="lazy"' : ''}>` : '';
}
