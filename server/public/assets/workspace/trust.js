import {
    service,
    esc,
    key,
    projectHref,
    button,
    area,
    select,
    empty,
    dialog,
    panel,
    formDialog,
} from './ui.js';

const reasons = {
    correction: 'Koreksi portofolio',
    spam: 'Pesan sampah',
    scam: 'Penipuan',
    harassment: 'Pelecehan',
    privacy: 'Privasi',
    other: 'Lainnya',
};
const states = {
    received: 'Diterima',
    open: 'Diterima',
    submitted: 'Diterima',
    pending: 'Diterima',
    reviewing: 'Sedang ditinjau',
    resolved: 'Ditangani',
    dismissed: 'Ditutup',
};
export function reportButton(type, id) {
    return button('report', 'Laporkan', '', 'wk-text', type + '|' + id);
}
export function safetySettings(user) {
    return panel(
        'Privasi dan bantuan',
        `<div class="wk-vstack">${button('blocks', 'Daftar blokir', 'people')}${button('my-reports', 'Laporan saya', 'file')}${user.can_moderate ? button('moderation', 'Antrean moderasi', 'folder') : ''}</div>`,
    );
}
export const trustActions = new Set([
    'report',
    'block',
    'unblock',
    'blocks',
    'my-reports',
    'moderation',
    'review-report',
]);
export async function trustAction(action, ctx, value, trigger) {
    const complete = async (url, method, body, message) => {
        await service.api(url, { method, body });
        service.closeDialog();
        service.toast(message);
        await ctx.refresh();
    };
    if (action === 'report') {
        const [target_type, target_id] = value.split('|');
        formDialog(
            'Laporkan konten',
            select('Alasan', 'reason', Object.fromEntries(Object.entries(reasons).filter(([reason]) => reason !== 'correction'))) +
                area('Informasi untuk peninjau (opsional)', 'details', 'maxlength="1500"'),
            'Kirim laporan',
            async (data) => {
                const result = await service.api('/api/reports', {
                    method: 'POST',
                    body: { ...data, target_type, target_id },
                });
                dialog(
                    'Laporan diterima',
                    `<p>Nomor laporan</p><strong>${esc(result.public_id)}</strong><p>Pantau perkembangan melalui menu Laporan saya di Pengaturan.</p>`,
                    trigger,
                );
            },
            trigger,
        );
    } else if (action === 'block')
        formDialog(
            'Blokir akun ini?',
            '<p>Akun yang diblokir tidak dapat mengirim permintaan teman dan dikecualikan dari rekomendasi langsung. Kamu dapat membatalkannya di Pengaturan.</p>',
            'Blokir akun',
            () => complete('/api/people/' + key(value) + '/block', 'POST', {}, 'Akun diblokir.'),
            trigger,
        );
    else if (action === 'unblock')
        await complete(
            '/api/people/' + key(value) + '/block',
            'DELETE',
            undefined,
            'Blokir dibatalkan.',
        );
    else if (action === 'blocks') {
        const rows = await service.api('/api/blocks');
        dialog(
            'Akun yang diblokir',
            rows.length
                ? rows
                      .map(
                          (p) =>
                              `<div class="wk-row"><div><strong>${esc(p.name)}</strong></div>${button('unblock', 'Buka blokir', '', 'wk-text', p.id)}</div>`,
                      )
                      .join('')
                : empty('Belum ada akun diblokir', 'Kamu bisa memblokir pengguna melalui profilnya.'),
            trigger,
        );
    } else if (action === 'review-report') {
        formDialog(
            'Perbarui laporan',
            select('Status', 'status', {
                reviewing: 'Sedang ditinjau',
                resolved: 'Ditangani',
                dismissed: 'Tutup laporan',
            }) + area('Alasan keputusan', 'note', 'required minlength="5" maxlength="1000"'),
            'Simpan keputusan',
            (data) =>
                complete('/api/moderation/reports/' + key(value), 'PATCH', data, 'Keputusan disimpan.'),
            trigger,
        );
    } else {
        const moderator = action === 'moderation';
        const page = Math.max(1, parseInt(value, 10) || 1);
        const result = await service.api(
            '/api/' + (moderator ? 'moderation/reports' : 'reports') + '?page=' + page,
        );
        const items = result.data || result;
        dialog(
            moderator ? 'Antrean moderasi' : 'Laporan saya',
            (items.length
                ? items
                      .map(
                          (r) =>
                              `<article class="wk-report-row"><h3>${esc(reasons[r.reason] || r.reason)}</h3><small>${esc(states[r.status] || r.status)} · ${esc(r.public_id)}</small><p>${esc(r.details)}</p>${r.note ? `<p>${esc(r.note)}</p>` : ''}${moderator ? `<p>${esc({ project: 'Proyek', user: 'Pengguna', comment: 'Komentar' }[r.target_type] || r.target_type)} · ${esc(r.target_id)}</p>` : ''}${moderator && r.target_type === 'project' ? `<a class="wk-text" href="${esc(projectHref(r.target_id))}">Buka proyek</a>` : ''}${moderator && ['received', 'reviewing'].includes(r.status) && Number(r.reporter_id) !== Number(ctx.user.id) ? button('review-report', 'Tinjau laporan', 'edit', 'wk-text', r.public_id) : ''}</article>`,
                      )
                      .join('')
                : empty('Belum ada laporan', 'Laporan yang dikirim akan muncul di sini.')) +
                (result.last_page > 1
                    ? '<div class="wk-toolbar">' +
                      (page > 1 ? button(action, 'Sebelumnya', '', 'wk-button', page - 1) : '') +
                      (page < result.last_page
                          ? button(action, 'Berikutnya', '', 'wk-button', page + 1)
                          : '') +
                      '</div>'
                    : ''),
            trigger,
        );
    }
}
