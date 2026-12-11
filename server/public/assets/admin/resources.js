import {
    button,
    confirmAction,
    directory,
    editor,
    el,
    field,
    key,
    localUrl,
    params,
    queryString,
    request,
    row,
    values,
} from './ui.js';
import { memberDetails, membershipActions, membershipTabs, removedMembers } from './memberships.js';

function preview(value) {
    if (value == null || value === '') return '';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    if (typeof value === 'object') return '';
    return String(value);
}
const recordId = (item) => item.public_id ?? item.id;
const allowed = (resource, action) => resource.actions.includes(action);
const optionLabels = {
    student: 'Mahasiswa',
    moderator: 'Moderator',
    campus_admin: 'Pengelola kampus',
    site_admin: 'Administrator situs',
    active: 'Aktif',
    suspended: 'Dijeda',
    todo: 'Belum dimulai',
    in_progress: 'Sedang dikerjakan',
    review: 'Dalam tinjauan',
    blocked: 'Terhambat',
    done: 'Selesai',
    reviewing: 'Sedang ditinjau',
    resolved: 'Diselesaikan',
    dismissed: 'Ditutup',
};
function displayValue(spec, value) {
    if (spec.type === 'select') {
        const option = (spec.options || []).find((item) => typeof item === 'object' && item.value === value);
        return option?.label || optionLabels[value] || preview(value);
    }
    return preview(value);
}

function editData({ title, item = {}, specs, path, method, trigger, saved, nested = false, createLabel = 'Tambah data' }) {
    const editing = method === 'PATCH';
    const editable = specs.filter(
        (spec) => !spec.readonly && !(editing && (spec.immutable || spec.createOnly))
    );
    const names = editable.map((spec) =>
        nested
            ? { ...spec, key: 'value_' + spec.key, step: spec.type === 'number' ? 'any' : undefined }
            : spec
    );
    const initial = nested ? item.values || {} : item;
    editor({
        title,
        trigger,
        submit: editing ? 'Simpan perubahan' : createLabel,
        build(host) {
            if (editing)
                for (const spec of specs.filter((s) => s.readonly || s.immutable)) {
                    host.append(
                        el('p', { class: 'ad-hint' }, spec.label + ': ' + (preview(initial[spec.key]) || 'Belum diisi'))
                    );
                }
            for (const [index, spec] of editable.entries()) {
                const config = {
                    ...names[index],
                    required: spec.type === 'password' ? !editing : spec.required,
                };
                if (!nested && spec.type === 'select')
                    config.options = spec.options.map((item) =>
                        typeof item === 'string' ? { value: item, label: optionLabels[item] || item } : item
                    );
                const control = field(config, spec.type === 'password' ? '' : initial[spec.key]);
                host.append(control.node);
                if (spec.type === 'password')
                    host.append(el('p', { class: 'ad-hint' }, 'Minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.'));
            }
        },
        save(form) {
            const changes = values(form, names);
            const body = nested
                ? {
                      values: Object.fromEntries(
                          Object.entries(changes).map(([name, value]) => [name.slice(6), value])
                      ),
                  }
                : changes;
            return request(path, { method, body });
        },
        done: () => saved('Data tersimpan.'),
    });
}

export async function operational(section, saved) {
    if (section === 'pengguna' && params.get('daftar') === 'dikeluarkan') return removedMembers(saved);
    const metadata = await request('resources');
    const catalog = metadata.data || [];
    const resources = catalog.filter((resource) =>
        section === 'pengguna' ? resource.key === 'users' : resource.key !== 'users'
    );
    if (!resources.length)
        return el('p', { class: 'ad-empty' }, 'Akun ini belum memiliki akses ke data pengelolaan.');
    const resource = resources.find((item) => item.key === params.get('jenis')) || resources[0];
    const path = 'resources/' + key(resource.key);
    const result = await request(path + queryString());
    function edit(item, ctrl) {
        const existing = item != null;
        const url = path + (existing ? '/' + key(item.id ?? item.public_id) : '');
        editData({
            title: (existing ? 'Sunting ' : 'Tambah ') + resource.label.toLowerCase(),
            createLabel: resource.key === 'users' ? 'Tambah pengguna' : 'Tambah data',
            item: item || {},
            specs: existing && resource.key === 'users' ? resource.fields.filter(f => f.key !== 'status') : resource.fields,
            path: url,
            method: existing ? 'PATCH' : 'POST',
            trigger: ctrl,
            saved,
        });
    }
    const removeLabel = resource.key === 'projects' ? 'Arsipkan' : 'Hapus';
    const entries = result.data.map((item) => {
        const id = item.id ?? item.public_id;
        const title = item.name || item.title || item.subject || item.reason || item.body || 'Data ' + id;
        const description = [
            'ID ' + id,
            ...resource.fields
                .filter(
                    (f) =>
                        f.type !== 'password' &&
                        f.key !== 'id' &&
                        preview(item[f.key]) &&
                        preview(item[f.key]) !== title
                )
                .slice(0, 3)
                .map((f) => f.label + ': ' + displayValue(f, item[f.key]).slice(0, 100)),
        ].join(' · ');
        const actions = [];
        if (resource.key === 'users') actions.push(memberDetails(item, resource.fields, displayValue));
        const protectedAccount =
            resource.key === 'users' &&
            (item.role === 'site_admin' ||
                String(id) === document.getElementById('admin-console').dataset.userId);
        if (!protectedAccount && allowed(resource, 'update') && item.can_update !== false)
            actions.push(button('Sunting', (t) => edit(item, t)));
        if (resource.key === 'users' && !protectedAccount && item.can_update !== false && allowed(resource, 'update'))
            actions.push(membershipActions(item,saved));
        if (
            resource.key !== 'users' &&
            !protectedAccount &&
            allowed(resource, 'delete') &&
            item.can_delete !== false
        )
            actions.push(
                button(
                    removeLabel,
                    (trigger) => {
                        const note =
                            resource.key === 'projects'
                                  ? 'Proyek “' + title + '” akan diarsipkan.'
                                  : 'Data “' + title + '” akan dihapus.';
                        confirmAction({
                            title: removeLabel + ' data',
                            note,
                            trigger,
                            label: removeLabel,
                            perform: () => request(path + '/' + key(id), { method: 'DELETE' }),
                            done: () => saved('Perubahan tersimpan.'),
                        });
                    },
                    'ad-link'
                )
            );
        return row(
            title,
            description,
            actions,
            resource.key === 'users' && item.status === 'suspended' ? 'Akses dijeda' : null
        );
    });
    const main = el('div');
    if (section === 'pengguna') main.append(membershipTabs(false));
    if (section === 'data')
        main.append(
            el(
                'nav',
                { class: 'ad-tabs', 'aria-label': 'Jenis data' },
                resources.map((r) =>
                    el(
                        'a',
                        {
                            href: localUrl({ jenis: r.key, q: null, page: null }),
                            'aria-current': r.key === resource.key ? 'page' : null,
                        },
                        r.label
                    )
                )
            )
        );
    main.append(
        directory({
            heading: resource.label,
            placeholder: 'Cari ' + resource.label.toLowerCase(),
            page: result,
            entries,
            empty: 'Belum ada data pada bagian ini.',
            create: allowed(resource, 'create') ? (t) => edit(null, t) : null,
            createLabel: section === 'pengguna' ? 'Tambah pengguna' : 'Tambah data',
        })
    );
    return main;
}

export async function featureRecords(featureId, saved) {
    const resource = 'features/' + key(featureId);
    const path = resource + '/records';
    const [response, result] = await Promise.all([request(resource), request(path + queryString())]);
    const feature = response.data || response.feature || response;
    const specs = feature.fields || [];
    const edit = (item, trigger) =>
        editData({
            title: (item ? 'Sunting entri ' : 'Tambah entri ') + feature.title,
            item: item || {},
            specs,
            path: item ? path + '/' + key(recordId(item)) : path,
            method: item ? 'PATCH' : 'POST',
            trigger,
            saved,
            nested: true,
        });
    const entries = result.data.map((item) => {
        const summary = specs
            .map((f) => ({ label: f.label, value: preview(item.values?.[f.key]) }))
            .filter((f) => f.value);
        const title = summary[0]?.value || 'Entri ' + recordId(item);
        const subtitle = summary
            .slice(1)
            .map((f) => f.label + ': ' + f.value)
            .join(' · ');
        return row(title, subtitle, [
            button('Sunting', (t) => edit(item, t)),
            button(
                'Hapus',
                (trigger) =>
                    confirmAction({
                        title: 'Hapus entri',
                        note: 'Entri “' + title + '” akan dihapus dari ' + feature.title + '.',
                        trigger,
                        label: 'Hapus entri',
                        perform: () => request(path + '/' + key(recordId(item)), { method: 'DELETE' }),
                        done: () => saved('Entri dihapus.'),
                    }),
                'ad-link'
            ),
        ]);
    });
    return el(
        'div',
        {},
        el('a', { class: 'ad-link', href: '/admin/fitur' }, '← Kembali ke daftar fitur'),
        directory({
            heading: 'Entri ' + feature.title,
            page: result,
            entries,
            empty: 'Belum ada entri pada fitur ini.',
            create: (t) => edit(null, t),
            createLabel: 'Tambah entri',
            search: false,
        })
    );
}
