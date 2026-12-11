import {
    service,
    esc,
    key,
    same,
    query,
    link,
    button,
    icon,
    avatar,
    tags,
    empty,
    heading,
    field,
    select,
    formDialog,
    dialog,
    saveChanges,
} from './ui.js';
import { profileGoals } from './profile.js';
import { reportButton } from './trust.js';

export const connectionPeer = (c, user) => (same(c.requester_id, user.id) ? c.addressee : c.requester);
import { enabled } from './modules.js';

export function connectionControls(person, connections, user) {
    const c = connections.find((item) => same(connectionPeer(item, user)?.id, person.id));
    if (!c) return button('connect', 'Tambah teman', 'plus', 'wk-button', person.id);
    if (c.status === 'accepted') return button('remove', 'Hapus pertemanan', '', 'wk-text', c.id);
    if (same(c.addressee_id, user.id))
        return (
            button('accept-friend', 'Terima', 'check', 'wk-button wk-primary', c.id) +
            button('dismiss', 'Abaikan', '', 'wk-text', c.id)
        );
    return button('dismiss', 'Batalkan permintaan', '', 'wk-text', c.id);
}
export async function people(ctx) {
    const params = new URLSearchParams();
    for (const fieldName of ['q', 'skill', 'faculty', 'study_program', 'interest', 'min_hours'])
        if (query.get(fieldName)) params.set(fieldName, query.get(fieldName));
    const [results, connections] = await Promise.all([
        service.api('/api/people?' + params),
        service.api('/api/connections'),
    ]);
    ctx.people = results;
    ctx.connections = connections;
    const tab = query.get('tab') || 'discover';
    const filtered =
        tab === 'discover'
            ? results
            : connections
                  .filter((c) => (tab === 'friends' ? c.status === 'accepted' : c.status === 'pending'))
                  .map((c) => connectionPeer(c, ctx.user))
                  .filter(Boolean);
    const tabs = { discover: 'Jelajahi', friends: 'Teman saya', requests: 'Permintaan' };
    const advancedFilters = ['skill', 'faculty', 'study_program', 'min_hours', 'interest'].some((name) =>
        query.get(name),
    );
    const directory = `<nav class="wk-tabs" aria-label="Daftar teman">${Object.entries(tabs)
        .map(([name, label]) =>
            link('people', label, '', tab === name ? 'wk-tab active' : 'wk-tab', { tab: name }),
        )
        .join(
            '',
        )}</nav>${tab === 'discover' ? `<form class="wk-filters glass" action="/app/people"><label class="wk-search">${icon('search')}<input type="search" name="q" maxlength="80" placeholder="Nama, keahlian, minat, atau program studi" value="${esc(query.get('q'))}" aria-label="Cari teman"></label><button class="wk-button">Cari teman</button><details class="wk-filter-advanced"${advancedFilters ? ' open' : ''}><summary>Filter teman</summary><div class="wk-filter-fields">${field('Keahlian', 'skill', 'maxlength="40"', query.get('skill'))}${field('Fakultas', 'faculty', 'maxlength="140"', query.get('faculty'))}${field('Program studi', 'study_program', 'maxlength="140"', query.get('study_program'))}${field('Waktu tersedia minimal (jam per minggu)', 'min_hours', 'min="0" max="168"', query.get('min_hours'), 'number')}${select('Tujuan kolaborasi', 'interest', { '': 'Semua tujuan', ...Object.fromEntries(profileGoals.map((g) => [g, g])) }, query.get('interest'))}</div>${link('people', 'Hapus filter', '', 'wk-text')}</details></form>` : ''}`;
    return (
        heading('Teman kampus', 'Temukan teman satu minat atau rekan lintas program studi.') +
        directory +
        `<div class="wk-card-grid">${filtered.length ? filtered.map((p, i) => `<article class="wk-list-card wk-person glass"><header>${avatar(p, i)}${button('person', 'Lihat profil', '', 'wk-text', p.id)}</header><h2>${esc(p.name)}</h2><small>${esc([p.study_program, p.faculty].filter(Boolean).join(' · ') || 'Anggota kampus')}</small><p>${esc(p.bio || 'Belum menambahkan perkenalan.')}</p>${tags((p.skills || []).slice(0, 5))}<footer>${connectionControls(p, connections, ctx.user)}</footer></article>`).join('') : empty(tab === 'discover' ? 'Belum menemukan teman yang cocok' : tab === 'friends' ? 'Belum ada teman' : 'Belum ada permintaan', tab === 'discover' ? 'Coba nama atau keahlian lain. Kamu juga bisa melengkapi profil agar lebih mudah ditemukan.' : 'Mulai dari daftar anggota kampus.', tab === 'discover' ? button('profile', 'Lengkapi profil', 'edit') : link('people', 'Jelajahi teman', 'people'))}</div>`
    );
}
export async function peopleAction(action, ctx, value, trigger) {
    if (action === 'person' || action === 'preview-profile') {
        const preview = action === 'preview-profile';
        if (preview && ctx.user.visibility === 'private')
            return dialog(
                'Pratinjau profil',
                empty(
                    'Profil kamu privat',
                    'Anggota kampus tidak dapat menemukan profil ini di direktori.',
                    button('profile', 'Ubah visibilitas', 'edit'),
                ),
                trigger,
            );
        const p = await service.api('/api/people/' + key(preview ? ctx.user.id : value));
        const works = (p.portfolio || [])
            .map((record) => {
                const evidence = /^https?:\/\//i.test(record.evidence_url || '')
                    ? record.evidence_url
                    : null;
                return `<article class="wk-report-row"><strong>${esc(record.title)}</strong><small>${record.verification_status === 'verified' ? 'Dikonfirmasi pemilik proyek' : 'Karya mandiri'}</small><p>${esc(record.description)}</p>${tags(record.skills)}${evidence ? `<a class="wk-text" href="${esc(evidence)}" target="_blank" rel="noopener noreferrer">Buka bukti karya ${icon('diagonal')}</a>` : ''}</article>`;
            })
            .join('');
        dialog(
            preview ? 'Pratinjau profil kampus' : p.name,
            `<div class="wk-person-dialog">${avatar(p)}${preview ? `<h3>${esc(p.name)}</h3>` : ''}<p>${esc([p.study_program, p.faculty].filter(Boolean).join(' · '))}</p><p>${esc(p.bio)}</p>${tags([...(p.skills || []), ...(p.interests || [])])}${preview ? '' : `<div class="wk-toolbar">${connectionControls(p, ctx.connections || [], ctx.user)}</div>`}${enabled('portfolio') ? '<h3>Karya yang dibagikan</h3>' + (works || '<p>Belum ada karya yang dibagikan.</p>') : ''}${preview ? '' : `<div class="wk-toolbar">${reportButton('user', p.id)}${button('block', 'Blokir akun', '', 'wk-text', p.id)}</div>`}</div>`,
            trigger,
        );
    } else if (action === 'connect')
        await saveChanges(
            ctx,
            '/api/people/' + key(value) + '/connect',
            'POST',
            {},
            'Permintaan pertemanan dikirim.',
        );
    else if (action === 'accept-friend')
        await saveChanges(
            ctx,
            '/api/connections/' + key(value) + '/accept',
            'POST',
            {},
            'Permintaan pertemanan diterima.',
        );
    else if (action === 'dismiss')
        await saveChanges(
            ctx,
            '/api/connections/' + key(value),
            'DELETE',
            undefined,
            'Permintaan dihapus.',
        );
    else if (action === 'remove')
        formDialog(
            'Hapus pertemanan?',
            '<p>Kamu bisa mengirim permintaan pertemanan kembali melalui direktori.</p>',
            'Hapus pertemanan',
            () =>
                saveChanges(
                    ctx,
                    '/api/connections/' + key(value),
                    'DELETE',
                    undefined,
                    'Pertemanan dihapus.',
                ),
            trigger,
        );
}
