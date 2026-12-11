import { attachImageEditor } from './attachment-editor.js';
import { button, confirmAction, editor, el, field, key, list, moreActions, request, row, values } from './ui.js';

const fields = [
    { key: 'title', label: 'Nama modul', required: true, maxlength: 72 },
    { key: 'description', label: 'Keterangan untuk anggota', type: 'textarea', maxlength: 350 },
    { key: 'position', label: 'Urutan navigasi', type: 'number', min: 0, max: 999, required: true },
];

export function featureNavigation(native) {
    return el('nav', { class: 'ad-tabs', 'aria-label': 'Jenis fitur' },
        el('a', { href: '/admin/fitur', 'aria-current': native ? null : 'page' }, 'Formulir kampus'),
        el('a', { href: '/admin/fitur?jenis=bawaan', 'aria-current': native ? 'page' : null }, 'Modul bawaan')
    );
}

function moduleEditor(item, trigger, saved, install = false) {
    let attachment;
    editor({
        title: install ? 'Tambahkan modul' : 'Sunting modul',
        trigger,
        submit: install ? 'Tambahkan modul' : 'Simpan perubahan',
        build(host, form) {
            host.append(...fields.map(spec => field(spec, item[spec.key]).node));
            host.append(el('p', { class: 'ad-hint' }, 'Halaman anggota ' + item.path));
            attachment = attachImageEditor(host, form, item);
        },
        async save(form) {
            const method = install ? 'POST' : 'PATCH';
            const options = await attachment.options(method, values(form, fields));
            return request('modules/' + key(item.key), options);
        },
        done: () => saved(install ? 'Modul ditambahkan ke kampus.' : 'Modul diperbarui.'),
    });
}

const availabilityActions = {
    remove: {
        label: 'Hapus dari kampus',
        note: 'Anggota kehilangan akses. Modul dapat ditambahkan kembali bersama datanya.',
        options: { method: 'DELETE' },
    },
    hide: {
        label: 'Jeda modul',
        note: 'Anggota dapat membuka kembali modul setelah Anda mengaktifkannya.',
        options: { method: 'PATCH', body: { state: 'hidden' } },
    },
    activate: {
        label: 'Aktifkan modul',
        note: 'Modul akan tersedia di ruang anggota.',
        options: { method: 'PATCH', body: { state: 'active' } },
    },
};

function availabilityButton(item, action, saved) {
    const { label, note, options } = availabilityActions[action];
    return button(label, trigger => confirmAction({
        title: label + '?',
        trigger,
        label,
        note: item.title + '. ' + note,
        perform: () => request('modules/' + key(item.key), options),
        done: () => saved('Ketersediaan modul diperbarui.'),
    }), 'ad-link');
}

export async function nativeModules(saved) {
    const { data } = await request('modules');
    const installed = data.filter(item => item.state !== 'removed');
    const available = data.filter(item => item.state === 'removed');
    const cards = installed.map(item => {
        const status = [item.enabled ? 'Aktif' : 'Dijeda', item.description].filter(Boolean).join(' · ');
        return row(item.title, status, [
            el('a', { href: item.path, class: 'ad-link' }, 'Buka'),
            button('Sunting', trigger => moduleEditor(item, trigger, saved)),
            moreActions(item.title, [
                availabilityButton(item, item.enabled ? 'hide' : 'activate', saved),
                availabilityButton(item, 'remove', saved),
            ]),
        ]);
    });
    const panel = el('section', { class: 'ad-panel' }, el('h2', {}, 'Modul terpasang'),
        list(cards, 'Belum ada modul terpasang. Pilih modul untuk ditambahkan di bawah.'));
    if (available.length) {
        const candidates = available.map(item => row(item.title, item.description, [
            button('Tambahkan modul', trigger => moduleEditor(item, trigger, saved, true)),
        ]));
        panel.append(el('h3', {}, 'Modul tersedia'), list(candidates));
    }
    return [featureNavigation(true), panel];
}
