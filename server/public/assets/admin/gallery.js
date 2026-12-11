import {
    button,
    confirmAction,
    directory,
    editor,
    el,
    field,
    key,
    params,
    queryString,
    request,
    service,
} from './ui.js';
import { attachImagePreview } from './content-preview.js';
import { editPixels, versionedUpload } from './photo-editor.js';

const metadata = [
    { key: 'title', label: 'Judul gambar', type: 'text', limit: 160, required: true },
    { key: 'alt_text', label: 'Teks alternatif', type: 'text', limit: 250 },
    { key: 'description', label: 'Keterangan', type: 'textarea', limit: 2000 },
];
const imagePath = (item) => 'media/' + key(item.public_id);
const measurement = (item) =>
    [
        item.width + ' × ' + item.height + ' px',
        new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(item.size_bytes / 1024) + ' KiB',
    ].join(' · ');
export const imageInput = (required) =>
    el('input', {
        name: 'image',
        type: 'file',
        required,
        accept: 'image/jpeg,image/png,image/webp',
    });
export const imageHelp = 'JPEG, PNG, atau WebP, maksimal 4 MiB.';

function edit(item, trigger, saved) {
    editor({
        title: item ? 'Sunting gambar' : 'Tambah gambar',
        trigger,
        submit: item ? 'Simpan perubahan' : 'Simpan di galeri',
        build(host) {
            for (const spec of metadata) {
                const control = field(spec, item?.[spec.key]);
                control.input.maxLength = spec.limit;
                host.append(control.node);
                if (spec.key === 'alt_text')
                    host.append(
                        el(
                            'p',
                            { class: 'ad-hint' },
                            'Jelaskan informasi visual yang perlu diketahui pembaca. Kosongkan untuk gambar dekoratif.'
                        )
                    );
            }
            if (!item) {
                const file = imageInput(true);
                host.append(el('label', {}, 'Berkas gambar', file), el('p', { class: 'ad-hint' }, imageHelp));
                attachImagePreview(host, file);
            }
        },
        save(form) {
            if (!item) return request('media', { method: 'POST', body: new FormData(form) });
            return request(imagePath(item), {
                method: 'PATCH',
                body: Object.fromEntries(new FormData(form)),
            });
        },
        done: () => saved(item ? 'Keterangan gambar diperbarui.' : 'Gambar ditambahkan ke galeri.'),
    });
}
function replace(item, trigger, saved) {
    editor({
        title: 'Ganti berkas gambar',
        trigger,
        submit: 'Ganti berkas',
        build(host) {
            const file = imageInput(true);
            host.append(
                el('p', {}, item.title),
                el('label', {}, 'Berkas pengganti', file),
                el(
                    'p',
                    { class: 'ad-hint' },
                    imageHelp + ' Konten yang telah memakai gambar ini menyimpan salinannya sendiri.'
                )
            );
            attachImagePreview(host, file, item.image_url);
        },
        save: (form) => versionedUpload(item, new FormData(form)),
        done: () => saved('Berkas gambar diganti.'),
    });
}
function inspect(item, trigger) {
    service.dialog(
        item.title,
        el(
            'div',
            { class: 'ad-gallery-detail' },
            el('img', { src: item.image_url, alt: item.alt_text || '' }),
            el('p', { class: 'ad-hint' }, measurement(item)),
            el(
                'dl',
                {},
                el('dt', {}, 'Teks alternatif'),
                el('dd', {}, item.alt_text || 'Gambar dekoratif'),
                el('dt', {}, 'Keterangan'),
                el('dd', {}, item.description || 'Belum diisi')
            )
        ),
        trigger
    );
}
export async function gallery(saved) {
    const page = await request('media' + queryString());
    const entries = page.data.map((item) => {
        const cover = button('', (trigger) => inspect(item, trigger), 'ad-gallery-open');
        cover.setAttribute('aria-label', 'Lihat gambar ' + item.title);
        cover.append(el('img', { alt: '', src: item.image_url, loading: 'lazy' }));
        return el(
            'li',
            { class: 'ad-gallery-tile' },
            cover,
            el(
                'div',
                { class: 'ad-gallery-copy' },
                el('h3', {}, item.title),
                el('p', {}, measurement(item)),
                el(
                    'div',
                    { class: 'ad-gallery-actions' },
                    button('Sunting info', (trigger) => edit(item, trigger, saved)),
                    button('Pangkas dan putar', (trigger) => editPixels(item, trigger, saved)),
                    button('Ganti berkas', (trigger) => replace(item, trigger, saved)),
                    button(
                        'Hapus',
                        (trigger) =>
                            confirmAction({
                                title: 'Hapus gambar dari galeri?',
                                trigger,
                                label: 'Hapus gambar',
                                note:
                                    '“' +
                                    item.title +
                                    '” akan dihapus dari galeri. Salinan yang terpasang pada konten tetap tersedia.',
                                perform: () => request(imagePath(item), { method: 'DELETE' }),
                                done: () => saved('Gambar dihapus dari galeri.'),
                            }),
                        'ad-link'
                    )
                )
            )
        );
    });
    const panel = directory({
        heading: 'Pustaka kampus',
        placeholder: 'Judul atau keterangan gambar',
        page,
        entries,
        empty: params.get('q')
            ? 'Tidak ada gambar yang cocok. Coba kata lain atau hapus pencarian.'
            : 'Galeri masih kosong. Tambahkan gambar pertama untuk digunakan pada konten kampus.',
        create: (trigger) => edit(null, trigger, saved),
        createLabel: 'Tambah gambar',
    });
    panel.classList.add('ad-gallery');
    return panel;
}
