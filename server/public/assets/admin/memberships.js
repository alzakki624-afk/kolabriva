import {
    button,
    confirmAction,
    directory,
    el,
    formatDate,
    key,
    localUrl,
    moreActions,
    queryString,
    request,
    row,
    service,
} from './ui.js';

export function membershipTabs(removed) {
    return el(
        'nav',
        { class: 'ad-tabs', 'aria-label': 'Daftar keanggotaan' },
        el(
            'a',
            {
                href: localUrl({ daftar: null, q: null, page: null }),
                'aria-current': removed ? null : 'page',
            },
            'Anggota kampus'
        ),
        el(
            'a',
            {
                href: localUrl({ daftar: 'dikeluarkan', q: null, page: null }),
                'aria-current': removed ? 'page' : null,
            },
            'Dikeluarkan'
        )
    );
}
export async function removedMembers(saved) {
    const page = await request('memberships/removed' + queryString());
    return el(
        'div',
        {},
        membershipTabs(true),
        directory({
            heading: 'Keanggotaan yang dikeluarkan',
            placeholder: 'Nama atau alamat surel',
            page,
            entries: page.data.map((item) =>
                row(item.name, item.email + ' · ' + formatDate(item.removed_at), [
                    button('Pulihkan keanggotaan', (trigger) =>
                        confirmAction({
                            title: 'Pulihkan keanggotaan?',
                            trigger,
                            label: 'Pulihkan keanggotaan',
                            note:
                                '“' +
                                item.name +
                                '” akan kembali ke daftar anggota kampus dengan status ' +
                                (item.previous_status === 'suspended' ? 'dijeda.' : 'aktif.'),
                            perform: () =>
                                request('memberships/' + key(item.id) + '/restore', { method: 'POST' }),
                            done: () => saved('Keanggotaan dipulihkan.'),
                        })
                    ),
                ])
            ),
            empty: 'Belum ada keanggotaan yang dikeluarkan.',
        })
    );
}
export function memberDetails(item, fields, display) {
    return button('Lihat', (trigger) => {
        const details = el('dl');
        for (const field of fields) {
            if (field.type === 'password') continue;
            details.append(
                el('dt', {}, field.label),
                el('dd', {}, display(field, item[field.key]) || 'Belum diisi')
            );
        }
        service.dialog(item.name, el('div', { class: 'ad-gallery-detail' }, details), trigger);
    });
}
export function membershipActions(item, saved) {
    const suspended = item.status === 'suspended';
    const label = suspended ? 'Aktifkan akses' : 'Jeda akses';
    const who = '“' + item.name + '”';
    return moreActions(item.name, [
        button(
            label,
            (trigger) =>
                confirmAction({
                    title: label + ' kampus?',
                    trigger,
                    label,
                    note: suspended
                        ? who + ' akan dapat menggunakan ruang kampus kembali.'
                        : 'Akses ' + who + ' akan dijeda. Keanggotaannya tetap tercatat di daftar anggota.',
                    perform: () =>
                        request('resources/users/' + key(item.id), {
                            method: 'PATCH',
                            body: { status: suspended ? 'active' : 'suspended' },
                        }),
                    done: () => saved(suspended ? 'Akses kampus diaktifkan.' : 'Akses kampus dijeda.'),
                }),
            'ad-link'
        ),
        button(
            'Keluarkan dari kampus',
            (trigger) =>
                confirmAction({
                    title: 'Keluarkan anggota dari kampus?',
                    trigger,
                    label: 'Keluarkan dari kampus',
                    note:
                        'Keanggotaan ' +
                        who +
                        ' akan dipindahkan ke daftar Dikeluarkan. Pengelola dapat memulihkannya dari daftar tersebut.',
                    perform: () => request('memberships/' + key(item.id), { method: 'DELETE' }),
                    done: () => saved('Anggota dikeluarkan dari kampus.'),
                }),
            'ad-link'
        ),
    ]);
}
