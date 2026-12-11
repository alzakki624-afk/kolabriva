import { button, el } from './ui.js';
import { galleryPicker } from './image-picker.js';
import { paintPhoto } from './photo-editor.js';

const maxBytes = 4 * 1024 * 1024;
const validTypes = ['image/jpeg', 'image/png', 'image/webp'];

// Changes are local to this form until its parent saves. The server commits the
// fields and image together, including when the parent already has a public copy.
export function attachImageEditor(host, form, item = {}) {
    const originalUrl = item.image_url || '';
    const originalAlt = item.image_alt_text || '';
    const title = el('h3', {}, 'Gambar');
    const image = el('img', { 'data-attachment-preview': '', alt: '', hidden: true });
    const status = el('p', { class: 'ad-hint', role: 'status' });
    const upload = el('input', {
        name: 'image',
        type: 'file',
        accept: validTypes.join(','),
        'data-attachment-upload': '',
    });
    const alt = el('input', {
        name: 'image_alt_text',
        type: 'text',
        maxlength: 250,
        'data-attachment-alt': '',
    });
    const altLabel = el('label', {}, 'Teks alternatif gambar', alt);
    const canvas = el('canvas', { role: 'img', 'aria-label': 'Pratinjau pangkasan', hidden: true });
    const figure = el('div', { class: 'ad-attachment-frame' }, image, canvas);
    const size = el('output', { 'aria-live': 'polite', class: 'ad-photo-dimensions' });
    const aspect = el(
        'select',
        {},
        el('option', { value: '0' }, 'Asli · seluruh foto'),
        el('option', { value: '1' }, 'Persegi · 1:1'),
        el('option', { value: String(16 / 9) }, 'Lanskap · 16:9')
    );
    let action = 'keep';
    let src = originalUrl;
    let selectedMediaId;
    let file;
    let uploadObjectUrl;
    let cropObjectUrl;
    let sourceImage;
    let quarterTurns = 0;
    let hasPixelChanges = false;
    let cropRevision = 0;
    let encodedCrop = Promise.resolve();
    let sourceRevision = 0;
    let closed = false;

    const turn = button('Putar 90° ke kanan', () => {
        quarterTurns = (quarterTurns + 1) % 4;
        renderCrop();
    });
    const cropControls = el(
        'div',
        { class: 'ad-photo-controls', hidden: true },
        el('label', {}, 'Rasio pangkas tengah', aspect),
        turn
    );
    const crop = button('Pangkas dan putar', async () => {
        if (!cropControls.hidden) {
            cropControls.hidden = true;
            crop.setAttribute('aria-expanded', 'false');
            return;
        }
        const current = sourceRevision;
        try {
            await sourceImage.decode();
            if (current !== sourceRevision || closed) return;
            if (
                Math.max(sourceImage.naturalWidth, sourceImage.naturalHeight) > 6000 ||
                sourceImage.naturalWidth * sourceImage.naturalHeight > 12582912
            ) {
                status.textContent =
                    'Pilih foto hingga 6.000 piksel per sisi dan 12 megapiksel untuk disunting.';
                return;
            }
            cropControls.hidden = false;
            crop.setAttribute('aria-expanded', 'true');
            aspect.focus();
        } catch {
            status.textContent = 'Foto belum dapat dimuat untuk disunting. Pilih berkas lain atau coba lagi.';
        }
    });
    crop.setAttribute('aria-expanded', 'false');
    const library = galleryPicker((asset) => {
        setSource('library', asset.image_url, asset.alt_text || '');
        selectedMediaId = asset.public_id;
        setLibraryOpen(false);
        choose.focus();
    });
    const choose = button('Pilih dari galeri', () => {
        const open = library.host.hidden;
        setLibraryOpen(open);
        if (open) {
            library.load();
            library.host.querySelector('input').focus();
        }
    });
    const remove = button(
        'Hapus dari formulir',
        () => {
            setSource(originalUrl ? 'remove' : 'keep', '', '');
            (reset.hidden ? choose : reset).focus();
        },
        'ad-link'
    );
    const reset = button(
        'Batalkan perubahan gambar',
        () => {
            setSource('keep', originalUrl, originalAlt);
            choose.focus();
        },
        'ad-link'
    );
    function setLibraryOpen(open) {
        library.host.hidden = !open;
        choose.setAttribute('aria-expanded', String(open));
    }
    function releaseObjectUrls() {
        if (uploadObjectUrl) URL.revokeObjectURL(uploadObjectUrl);
        if (cropObjectUrl) URL.revokeObjectURL(cropObjectUrl);
        uploadObjectUrl = cropObjectUrl = null;
    }
    function emit() {
        form.dispatchEvent(
            new CustomEvent('kolabriva:attachment-preview', {
                detail: { src: cropObjectUrl || src, alt: alt.value },
            })
        );
    }
    function updateControls() {
        crop.hidden = remove.hidden = altLabel.hidden = !src;
        reset.hidden =
            action === 'keep' &&
            alt.value === originalAlt &&
            !hasPixelChanges &&
            !upload.validity.customError;
    }
    function setSource(next, url, text) {
        sourceRevision++;
        cropRevision++;
        releaseObjectUrls();
        action = next;
        src = url;
        file = selectedMediaId = null;
        quarterTurns = 0;
        hasPixelChanges = false;
        encodedCrop = Promise.resolve();
        if (next !== 'upload') upload.value = '';
        upload.setCustomValidity('');
        alt.value = text;
        image.alt = text;
        aspect.value = '0';
        cropControls.hidden = true;
        crop.setAttribute('aria-expanded', 'false');
        canvas.hidden = true;
        size.textContent = '';
        image.hidden = !url;
        figure.hidden = !url;
        if (url) {
            image.src = url;
            sourceImage = new Image();
            sourceImage.src = url;
        } else {
            image.removeAttribute('src');
            sourceImage = null;
        }
        status.textContent = next === 'remove' ? 'Gambar akan dihapus saat formulir disimpan.' : '';
        updateControls();
        emit();
    }
    function renderCrop() {
        const id = ++cropRevision;
        hasPixelChanges = paintPhoto(canvas, sourceImage, quarterTurns, Number(aspect.value), 1600);
        canvas.hidden = !hasPixelChanges;
        image.hidden = hasPixelChanges;
        size.textContent = canvas.width + ' × ' + canvas.height + ' piksel';
        updateControls();
        if (cropObjectUrl) URL.revokeObjectURL(cropObjectUrl);
        cropObjectUrl = null;
        if (!hasPixelChanges) {
            encodedCrop = Promise.resolve();
            emit();
            return;
        }
        encodedCrop = new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92)).then((blob) => {
            if (id !== cropRevision || closed) return null;
            if (blob) {
                cropObjectUrl = URL.createObjectURL(blob);
                emit();
            }
            return blob;
        });
    }
    const section = el(
        'section',
        { class: 'ad-attachment', 'aria-label': 'Gambar formulir' },
        title,
        figure,
        size,
        el('label', {}, 'Unggah atau ganti gambar', upload),
        el(
            'p',
            { class: 'ad-hint' },
            'JPEG, PNG, atau WebP, maksimal 4 MiB. Perubahan gambar disimpan bersama formulir.'
        ),
        el('div', { class: 'ad-gallery-actions' }, choose, crop, remove),
        library.host,
        cropControls,
        altLabel,
        reset,
        status
    );
    const navigationNotice = el(
        'p',
        { class: 'ad-hint', hidden: true },
        'Tautan navigasi hanya memakai teks. Gambar yang tersimpan akan dilepas saat formulir disimpan.'
    );
    host.append(section, navigationNotice);
    setLibraryOpen(false);
    setSource('keep', originalUrl, originalAlt);
    upload.addEventListener('change', () => {
        const candidate = upload.files[0];
        if (!candidate) return;
        if (!validTypes.includes(candidate.type) || candidate.size > maxBytes) {
            status.textContent = 'Pilih berkas JPEG, PNG, atau WebP berukuran maksimal 4 MiB.';
            upload.value = '';
            upload.setCustomValidity(status.textContent);
            updateControls();
            return;
        }
        const url = URL.createObjectURL(candidate);
        setSource('upload', url, alt.value);
        uploadObjectUrl = url;
        file = candidate;
        status.textContent = candidate.name + ' siap disimpan.';
    });
    aspect.addEventListener('change', renderCrop);
    alt.addEventListener('input', () => {
        image.alt = alt.value;
        updateControls();
        emit();
    });
    const kind = form.elements.namedItem('kind');
    const visibility = () => {
        section.hidden = kind?.value === 'navigation';
        upload.disabled = alt.disabled = section.hidden;
        navigationNotice.hidden = !section.hidden || !originalUrl;
    };
    kind?.addEventListener('change', visibility);
    visibility();
    document.querySelector('#shared-dialog').addEventListener(
        'close',
        () => {
            closed = true;
            sourceRevision++;
            cropRevision++;
            releaseObjectUrls();
            sourceImage = null;
        },
        { once: true }
    );
    return {
        async options(method, values) {
            const body = { ...values };
            if (section.hidden) {
                if (originalUrl) body.image_action = 'remove';
                return { method, body };
            }
            if (!hasPixelChanges && action === 'keep' && alt.value === originalAlt) return { method, body };
            body.image_action = hasPixelChanges ? 'upload' : action;
            if (body.image_action !== 'remove') body.image_alt_text = alt.value.trim() || null;
            if (body.image_action === 'library') body.media_id = selectedMediaId;
            if (body.image_action !== 'upload') return { method, body };
            const imageFile = hasPixelChanges ? await encodedCrop : file;
            if (!imageFile)
                throw new Error('Gambar belum dapat disimpan. Pilih kembali berkas atau rasio pangkas.');
            if (imageFile.size > maxBytes)
                throw new Error('Gambar melebihi 4 MiB. Pilih berkas yang lebih kecil.');
            const data = new FormData();
            data.append('payload', JSON.stringify(body));
            data.append('image', imageFile, imageFile.name || 'hasil-sunting.jpg');
            if (method !== 'POST') data.append('_method', method);
            return { method: 'POST', body: data };
        },
    };
}
