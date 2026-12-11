import { attachContentPreview, attachImagePreview } from './content-preview.js';
import { attachImageEditor } from './attachment-editor.js';
import { imageHelp, imageInput } from './gallery.js';
import { galleryPicker } from './image-picker.js';
import { featureNavigation, nativeModules } from './native-modules.js';
import { readPublication } from './publication-detail.js';
import {
    button,
    confirmAction,
    directory,
    editor,
    el,
    field,
    key,
    moreActions,
    params,
    queryString,
    request,
    row,
    values,
} from './ui.js';

const kinds = [
    { value: 'hero', label: 'Sampul halaman' },
    { value: 'section', label: 'Bagian halaman' },
    { value: 'navigation', label: 'Tautan navigasi' },
];
const positions = {
    key: 'position',
    label: 'Urutan tampilan',
    type: 'number',
    min: 0,
    max: 999,
    required: true,
};
const contentFields = [
    { key: 'kind', label: 'Komponen', type: 'select', options: kinds, required: true },
    { key: 'slot', label: 'Lokasi komponen', required: true, maxlength: 72 },
    { key: 'title', label: 'Judul', required: true, maxlength: 160 },
    { key: 'body', label: 'Isi teks', type: 'textarea', maxlength: 8000 },
    { key: 'label', label: 'Teks tautan', maxlength: 80 },
    { key: 'href', label: 'Alamat tautan internal', maxlength: 500 },
    positions,
];
const featureFields = [
    { key: 'title', label: 'Nama fitur', required: true, maxlength: 160 },
    { key: 'slug', label: 'Nama pada alamat halaman', required: true, maxlength: 72 },
    { key: 'description', label: 'Petunjuk bagi anggota', type: 'textarea', maxlength: 4000 },
    positions,
];
const types = [
    { value: 'text', label: 'Teks singkat' },
    { value: 'textarea', label: 'Teks panjang' },
    { value: 'number', label: 'Angka' },
    { value: 'date', label: 'Tanggal' },
    { value: 'checkbox', label: 'Kotak centang' },
    { value: 'select', label: 'Pilihan' },
];
const idOf = (item) => item.public_id || item.id;

function schemaBuilder(host, starting) {
    const rows = el('div', { class: 'ad-fields' });
    const section = el('fieldset', {}, el('legend', {}, 'Isian fitur'), rows);
    host.append(section);
    function add(item = {}) {
        const box = el('fieldset');
        const label = field(
            { key: 'field_label', label: 'Label isian', required: true, maxlength: 80 },
            item.label
        );
        const id = field({ key: 'field_key', label: 'Kunci isian', required: true, maxlength: 40 }, item.key);
        id.input.pattern = '[a-z][a-z0-9_]*';
        id.input.title = 'Awali dengan huruf kecil, gunakan huruf kecil, angka, dan garis bawah.';
        const type = field(
            { key: 'field_type', label: 'Jenis isian', type: 'select', options: types, required: true },
            item.type || 'text'
        );
        const required = field(
            { key: 'field_required', label: 'Wajib diisi', type: 'checkbox' },
            item.required
        );
        const options = field(
            { key: 'field_options', label: 'Pilihan, satu per baris', type: 'textarea' },
            (item.options || []).join('\n')
        );
        function toggle() {
            options.node.hidden = type.input.value !== 'select';
            options.input.required = !options.node.hidden;
        }
        type.input.onchange = toggle;
        toggle();
        label.input.addEventListener('change', () => {
            if (!id.input.value)
                id.input.value = label.input.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '_')
                    .replace(/^_+|_+$/g, '');
        });
        const up = button('Naik', (self) => {
            if (box.previousElementSibling) rows.insertBefore(box, box.previousElementSibling);
            refresh();
            self.focus();
        });
        const down = button('Turun', (self) => {
            if (box.nextElementSibling) rows.insertBefore(box.nextElementSibling, box);
            refresh();
            self.focus();
        });
        const remove = button('Hapus isian', () => {
            box.remove();
            refresh();
            addControl.focus();
        });
        up.dataset.move = 'up';
        down.dataset.move = 'down';
        box.append(
            el('legend'),
            el('div', { class: 'ad-field-row' }, label.node, id.node),
            type.node,
            required.node,
            options.node,
            el('div', { class: 'ad-inline' }, up, down, remove)
        );
        rows.append(box);
        refresh();
        return label.input;
    }
    function refresh() {
        addControl.disabled = rows.children.length >= 16;
        [...rows.children].forEach((box, i) => {
            box.querySelector('legend').textContent = 'Isian ' + (i + 1);
            box.querySelector('[data-move=up]').disabled = i === 0;
            box.querySelector('[data-move=down]').disabled = i === rows.children.length - 1;
        });
    }
    const addControl = button('Tambah isian', () => add().focus());
    section.append(addControl);
    for (const item of starting) add(item);
    return () => {
        const fields = [...rows.children].map((box) => {
            const get = (name) => box.querySelector('[name="field_' + name + '"]');
            const item = {
                key: get('key').value.trim(),
                label: get('label').value.trim(),
                type: get('type').value,
                required: get('required').checked,
            };
            if (item.type === 'select')
                item.options = get('options')
                    .value.split(/\r?\n/)
                    .map((text) => text.trim())
                    .filter(Boolean);
            return item;
        });
        if (fields.length !== new Set(fields.map((f) => f.key)).size)
            throw new Error('Setiap isian memerlukan kunci yang berbeda.');
        return fields;
    };
}

function editPublication(resource, item, trigger, saved) {
    const feature = resource === 'features';
    const name = feature ? 'fitur' : 'konten';
    const specs = feature ? featureFields : contentFields;
    let getSchema, attachment;
    const isNew = !idOf(item);
    editor({
        title: (isNew ? 'Buat ' : 'Sunting ') + name,
        trigger,
        submit: isNew || item.status === 'draft' ? 'Simpan draf' : 'Simpan perubahan',
        build(host, form) {
            if (item.status === 'published')
                host.append(
                    el(
                        'p',
                        { class: 'ad-hint' },
                        'Perubahan pada ' + name + ' terbit akan langsung terlihat setelah disimpan.'
                    )
                );
            let kindControl, slotControl;
            const slots = [
                'landing-hero',
                'landing-scenarios',
                'landing-workflow',
                'landing-audience',
                'auth-illustration',
                'workspace-studio',
                'workspace-discover-people',
                'workspace-discover-projects',
            ];
            for (const spec of specs) {
                const value = item[spec.key] ?? (spec.key === 'position' ? 0 : undefined);
                const control = field(spec, value);
                if (spec.key === 'slot' || spec.key === 'slug') {
                    control.input.pattern = '[a-z][a-z0-9\\-]*';
                    control.input.placeholder = feature ? 'pendaftaran-relawan' : 'kabar-kampus';
                }
                if (spec.key === 'href') control.input.placeholder = '/app/explore';
                host.append(control.node);
                if (spec.key === 'kind') kindControl = control.input;
                if (spec.key === 'slot') {
                    slotControl = control.input;
                    slotControl.setAttribute('list', 'ad-slots');
                    host.append(
                        el(
                            'datalist',
                            { id: 'ad-slots' },
                            slots.map((slot) => el('option', { value: slot }))
                        ),
                        el(
                            'details',
                            { class: 'ad-slot-guide' },
                            el('summary', {}, 'Panduan lokasi komponen'),
                            el(
                                'ul',
                                {},
                                [
                                    ['landing-hero', 'sampul beranda'],
                                    ['landing-scenarios', 'skenario beranda'],
                                    ['landing-workflow', 'cara kerja'],
                                    ['landing-audience', 'pengguna beranda'],
                                    ['auth-illustration', 'ilustrasi masuk dan daftar'],
                                    ['workspace-studio', 'kartu Studio AI'],
                                    ['workspace-discover-people', 'kartu jelajah teman'],
                                    ['workspace-discover-projects', 'kartu jelajah proyek'],
                                ].map(([slot, label]) => el('li', {}, el('b', {}, slot), ' - ' + label))
                            ),
                            el(
                                'p',
                                { class: 'ad-hint' },
                                'Pilih bagian halaman untuk lokasi selain sampul dan navigasi. Lokasi bagian baru menambahkan kartu di beranda.'
                            )
                        )
                    );
                }
            }
            if (kindControl && slotControl) {
                const suggest = () => {
                    if (kindControl.value === 'hero') slotControl.value = 'landing-hero';
                    else if (slotControl.value === 'landing-hero') slotControl.value = '';
                };
                kindControl.addEventListener('change', suggest);
                if (isNew) suggest();
            }
            if (feature) getSchema = schemaBuilder(host, item.fields || []);
            attachment = attachImageEditor(host,form,item);
            if (!feature) attachContentPreview(host, form, item);
        },
        async save(form) {
            const body = values(form, specs);
            if (isNew) body.status = 'draft';
            if (feature) body.fields = getSchema();
            return request(resource + (isNew ? '' : '/' + key(idOf(item))),
                await attachment.options(isNew ? 'POST' : 'PATCH',body));
        },
        done: () => saved(isNew ? 'Draf tersimpan.' : 'Perubahan tersimpan.'),
    });
}

function editImage(item, trigger, saved) {
    const path = 'content/' + key(idOf(item)) + '/image';
    let selected, source, library;
    editor({
        title: 'Gambar konten',
        trigger,
        submit: 'Simpan gambar',
        build(host) {
            host.append(el('p', {}, item.title));
            source = el('select', {}, el('option', {value:'upload'}, 'Unggah berkas'), el('option', {value:'library'}, 'Pilih dari galeri'));
            selected = imageInput(true);
            const upload = el('div', {class:'ad-picker'});
            upload.append(
                el('label', {}, 'Pilih gambar', selected),
                el('p', { class: 'ad-hint' }, imageHelp)
            );
            attachImagePreview(upload, selected, item.image_url);
            library = galleryPicker();
            library.host.hidden = true;
            host.append(el('label', {}, 'Sumber gambar', source), upload, library.host);
            source.addEventListener('change', () => {
                const browse = source.value === 'library';
                upload.hidden = browse;
                selected.disabled = browse;
                library.host.hidden = !browse;
                if (browse) library.load();
            });
        },
        save() {
            if (source.value === 'library') {
                const mediaId = library.value();
                if (!mediaId) throw new Error('Pilih satu gambar dari galeri.');
                return request(path, {method:'PUT', body:{media_id:mediaId}});
            }
            const file = selected.files[0];
            if (!file || file.size > 4 * 1024 * 1024)
                throw new Error('Pilih satu gambar berukuran maksimal 4 MiB.');
            const payload = new FormData();
            payload.append('image', file);
            return request(path, { method: 'POST', body: payload });
        },
        done: () => saved('Gambar tersimpan.'),
    });
}

export async function publishing(section, saved) {
    const feature = section === 'fitur';
    if (feature && params.get('jenis') === 'bawaan') return nativeModules(saved);
    const resource = feature ? 'features' : 'content';
    const noun = feature ? 'fitur' : 'konten';
    const result = await request(resource + queryString());
    function mutations(item, target, trigger, image = false) {
        const status = {
            published: ['Terbitkan', 'akan tersedia untuk anggota atau pengunjung.'],
            hidden: ['Tarik', 'akan disembunyikan dari halaman yang menampilkannya.'],
            delete: ['Hapus', 'akan dihapus dari pengelolaan.'],
            image: ['Hapus gambar', 'akan kehilangan gambar terpasang.'],
        }[target];
        const url = resource + '/' + key(idOf(item)) + (image ? '/image' : '');
        confirmAction({
            title: status[0] + ' ' + (image ? '' : noun),
            note: '“' + item.title + '” ' + status[1],
            trigger,
            label: status[0],
            perform: () =>
                request(
                    url,
                    target === 'delete' || image
                        ? { method: 'DELETE' }
                        : { method: 'PATCH', body: { status: target } }
                ),
            done: () => saved('Perubahan tersimpan.'),
        });
    }
    const entries = result.data.map((item) => {
        const actions = [
            button('Lihat', (t) => readPublication(resource, idOf(item), t, { kinds, types }), 'ad-link'),
            button('Sunting', (t) => editPublication(resource, item, t, saved)),
        ];
        const secondary = [];
        if (feature)
            actions.push(
                el('a', { class: 'ad-link', href: '/admin/fitur?rekaman=' + key(idOf(item)) }, 'Entri')
            );
        else if (item.kind !== 'navigation')
            secondary.push(button('Gambar', (t) => editImage(item, t, saved), 'ad-link'));
        if (item.image_url && !feature)
            secondary.push(button('Hapus gambar', (t) => mutations(item, 'image', t, true), 'ad-link'));
        const live = item.status === 'published';
        actions.push(
            button(
                live ? 'Tarik' : 'Terbitkan',
                (t) => mutations(item, live ? 'hidden' : 'published', t),
                'ad-link'
            )
        );
        secondary.push(button('Hapus', (t) => mutations(item, 'delete', t), 'ad-link'));
        actions.push(moreActions(item.title, secondary));
        const meta = feature
            ? '/' + item.slug + ' · ' + (item.fields || []).length + ' isian'
            : (kinds.find((k) => k.value === item.kind)?.label || item.kind) + ' · ' + item.slot;
        return row(item.title, meta, actions, item.status);
    });
    const create = (trigger) => editPublication(resource, {}, trigger, saved);
    const panel = directory({
        heading: feature ? 'Fitur dinamis' : 'Komponen halaman',
        placeholder: feature ? 'Cari fitur' : 'Cari konten',
        page: result,
        entries,
        empty: 'Belum ada ' + noun + '. Buat draf pertama di sini.',
        create,
        createLabel: 'Buat ' + noun,
    });
    if (params.get('buat') === '1') {
        params.delete('buat');
        const url = new URL(location.href);
        url.searchParams.delete('buat');
        history.replaceState(null, '', url);
        queueMicrotask(() => create(panel.querySelector('.primary')));
    }
    return feature ? [featureNavigation(false), panel] : panel;
}
