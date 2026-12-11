import { button, editor, el, key, request } from './ui.js';

export function versionedUpload(item, data) {
    const version = new URL(item.image_url, location.origin).searchParams.get('v');
    if (version) data.set('expected_version', version);
    return request('media/' + key(item.public_id) + '/image', { method: 'POST', body: data });
}

// Rotate by whole quarter turns and crop in the rotated coordinates. Integer
// offsets keep the original pixels aligned, including photos with odd widths.
export function paintPhoto(canvas, source, turns, ratio, maxSide = 0) {
    const across = turns % 2 ? source.naturalHeight : source.naturalWidth;
    const down = turns % 2 ? source.naturalWidth : source.naturalHeight;
    const width = ratio ? Math.min(across, Math.max(1, Math.round(down * ratio))) : across;
    const height = ratio ? Math.min(down, Math.max(1, Math.round(across / ratio))) : down;
    const scale = maxSide ? Math.min(1, maxSide / Math.max(width, height)) : 1;
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    const transforms = [
        [1, 0, 0, 1, 0, 0],
        [0, 1, -1, 0, across, 0],
        [-1, 0, 0, -1, across, down],
        [0, -1, 1, 0, 0, down],
    ];
    const [a, b, c, d, dx, dy] = transforms[turns];
    const ctx = canvas.getContext('2d', { alpha: false });
    // Match RasterImage when transparent PNG or WebP pixels are flattened into JPEG.
    ctx.fillStyle = 'rgb(245, 247, 250)';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    const sx = canvas.width / width,
        sy = canvas.height / height;
    ctx.setTransform(
        a * sx,
        b * sy,
        c * sx,
        d * sy,
        (dx - Math.floor((across - width) / 2)) * sx,
        (dy - Math.floor((down - height) / 2)) * sy
    );
    ctx.drawImage(source, 0, 0);
    return Boolean(turns || width !== across || height !== down);
}

export function editPixels(item, trigger, saved) {
    const canvas = el('canvas', {
        hidden: true,
        role: 'img',
        'aria-label': 'Pratinjau ' + (item.alt_text || item.title),
        'aria-describedby': 'ad-photo-size',
    });
    const select = el(
        'select',
        {},
        el('option', { value: 'original' }, 'Asli · seluruh foto'),
        el('option', { value: 'square' }, 'Persegi · 1:1'),
        el('option', { value: 'landscape' }, 'Lanskap · 16:9')
    );
    const status = el('p', { class: 'ad-hint', role: 'status' });
    const measures = el('output', {
        id: 'ad-photo-size',
        class: 'ad-photo-dimensions',
        'aria-live': 'polite',
    });
    let source,
        pending,
        turns = 0,
        sequence = 0,
        dirty = false,
        busy = true,
        version = item,
        submit;
    const rotate = button('Putar 90° ke kanan', () => {
        turns = (turns + 1) % 4;
        render();
    });
    const reload = button('Muat ulang gambar', () => load(true));
    const controls = el(
        'fieldset',
        { class: 'ad-photo-controls', 'aria-label': 'Pengaturan foto' },
        el('label', {}, 'Rasio pangkas tengah', select),
        rotate
    );
    function updateControls() {
        controls.disabled = busy || !source;
        submit.disabled = busy || !dirty;
    }
    function render() {
        dirty = paintPhoto(
            canvas,
            source,
            turns,
            select.value === 'square' ? 1 : select.value === 'landscape' ? 16 / 9 : 0
        );
        canvas.hidden = false;
        measures.textContent = canvas.width + ' × ' + canvas.height + ' piksel';
        updateControls();
    }
    async function load(latest = false) {
        const run = ++sequence;
        busy = true;
        reload.hidden = true;
        status.textContent = 'Memuat foto…';
        updateControls();
        pending?.abort();
        pending = new AbortController();
        let objectUrl;
        try {
            const next = latest ? await request('media/' + key(item.public_id)) : version;
            const url = new URL(next.image_url, location.origin);
            if (url.origin !== location.origin) throw new Error();
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: pending.signal,
            });
            if (!response.ok) throw new Error();
            objectUrl = URL.createObjectURL(await response.blob());
            const decoded = new Image();
            decoded.src = objectUrl;
            await decoded.decode();
            if (run !== sequence) return;
            source = decoded;
            version = next;
            turns = 0;
            select.value = 'original';
            status.textContent = '';
            render();
        } catch {
            if (run !== sequence) return;
            status.textContent = 'Foto belum dapat dimuat. Periksa koneksi dan coba lagi.';
            reload.hidden = false;
        } finally {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            if (run === sequence) {
                busy = false;
                updateControls();
            }
        }
    }
    select.addEventListener('change', render);
    editor({
        title: 'Pangkas dan putar foto',
        trigger,
        submit: 'Simpan foto',
        build(host, form) {
            submit = form.querySelector('button[type=submit]');
            host.append(
                el('p', { class: 'ad-photo-title' }, item.title),
                el('div', { class: 'ad-photo-stage' }, canvas, status),
                measures,
                controls,
                reload
            );
            document.querySelector('#shared-dialog').addEventListener(
                'close',
                () => {
                    sequence++;
                    pending?.abort();
                },
                { once: true }
            );
            load();
        },
        async save() {
            if (!source || !dirty || busy)
                throw new Error('Tunggu foto dimuat, lalu pilih perubahan yang ingin disimpan.');
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
            if (!blob) throw new Error('Gambar belum dapat disimpan. Coba lagi.');
            const body = new FormData();
            body.append('image', blob, 'hasil-sunting.jpg');
            try {
                return await versionedUpload(version, body);
            } catch (error) {
                if (error.status === 409) {
                    reload.hidden = false;
                    reload.textContent = 'Buka versi terbaru dan mulai ulang';
                }
                throw error;
            }
        },
        done: () => saved('Suntingan foto tersimpan di galeri.'),
    });
}
