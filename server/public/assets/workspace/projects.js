import { createProject } from './project-editor.js';
import { stageDialog } from './project-lifecycle.js';
import { openTaskPlanner } from './ai-tasks.js';
import {
    service,
    esc,
    key,
    same,
    href,
    button,
    avatar,
    empty,
    field,
    area,
    select,
    formDialog,
    dialog,
} from './ui.js';

const endpoints = (id) => '/api/projects/' + key(id);

export async function projectAction(action, ctx, value, trigger) {
    const { project: p, refresh } = ctx;
    const api = (path) => endpoints(p.public_id) + path;
    const save = async (path, body, message) => {
        await service.api(path, { method: 'POST', body });
        service.closeDialog();
        service.toast(message);
        await refresh();
    };
    if (action === 'create') return createProject(trigger);
    if (action === 'edit-draft') return createProject(trigger, p.description || '', p);
    if (action === 'stage') return stageDialog(p, refresh, trigger);
    if (action === 'ai-tasks') return openTaskPlanner(p, refresh, trigger);
    if (action === 'share') {
        try {
            await navigator.clipboard.writeText(location.href);
            service.toast('Tautan proyek disalin.');
        } catch {
            dialog('Bagikan proyek', field('Tautan proyek', 'url', 'readonly', location.href), trigger);
        }
    } else if (action === 'apply') {
        formDialog(
            'Ajukan diri ke proyek',
            area('Pesan untuk pemilik proyek (opsional)', 'message', 'maxlength="1500"'),
            'Kirim pengajuan',
            (data) => save(api('/apply'), data, 'Pengajuan dikirim ke pemilik proyek.'),
            trigger,
        );
    } else if (action === 'task') {
        const assignees = Object.fromEntries(
            p.members
                .filter((m) => m.member_status === 'active')
                .map((m) => [m.user_id, m.user?.name || 'Anggota']),
        );
        formDialog(
            'Tambah tugas',
            field('Nama tugas', 'title', 'required minlength="3" maxlength="180"') +
                area('Rincian (opsional)', 'details', 'maxlength="3000"') +
                select('Ditugaskan kepada', 'assigned_to', { '': 'Belum ditugaskan', ...assignees }, '') +
                field('Tenggat (opsional)', 'due_at', '', '', 'date'),
            'Simpan tugas',
            (data) => save(api('/tasks'), data, 'Tugas ditambahkan ke papan.'),
            trigger,
        );
    } else if (action === 'complete') {
        formDialog(
            'Selesaikan proyek',
            `<p>${p.tasks.filter((t) => t.status === 'done').length} dari ${p.tasks.length} tugas selesai. ${p.members.filter((m) => m.member_status === 'active').length} anggota aktif akan mendapat rekam kontribusi untuk <strong>${esc(p.title)}</strong>. Papan tugas akan ditutup.</p>`,
            'Konfirmasi penyelesaian',
            () => save(api('/complete'), {}, 'Kontribusi tim sudah masuk ke portofolio.'),
            trigger,
        );
    } else if (action === 'decline-app' || action === 'decline-invite') {
        const invite = action === 'decline-invite';
        const endpoint = invite
            ? endpoints(value) + '/decline-invitation'
            : '/api/applications/' + key(value) + '/decline';
        formDialog(
            invite ? 'Tolak undangan proyek?' : 'Tolak pengajuan kandidat?',
            '<p>Keputusan akan disampaikan lewat notifikasi.</p>',
            invite ? 'Tolak undangan' : 'Tolak pengajuan',
            () => save(endpoint, {}, 'Keputusan disimpan.'),
            trigger,
        );
    } else if (action === 'accept-app')
        await save('/api/applications/' + key(value) + '/accept', {}, 'Pengajuan diterima.');
    else if (action === 'accept-invite')
        await save(endpoints(value) + '/accept-invitation', {}, 'Kamu telah bergabung ke proyek.');
    else if (action === 'matches') {
        const results = await service.api(api('/candidates'));
        const ready = results.filter((c) => !p.members.some((m) => same(m.user_id, c.user_id)));
        dialog(
            'Kandidat untuk proyekmu',
            ready.length
                ? ready
                      .map(
                          (c) =>
                              `<div class="wk-row">${avatar(c.profile)}<div><strong>${esc(c.profile?.name)}</strong><small>${Math.round(Number(c.score))}% cocok · ${esc((c.matched_skills || []).join(', '))}</small></div>${button('invite', 'Undang', '', 'wk-text', c.user_id)}</div>`,
                      )
                      .join('')
                : empty(
                      'Belum ada kandidat',
                      'Kandidat muncul ketika mahasiswa lain melengkapi profil yang sesuai.',
                  ),
            trigger,
        );
    } else if (action === 'invite')
        await save(api('/invite'), { user_id: Number(value) }, 'Undangan proyek dikirim.');
}
