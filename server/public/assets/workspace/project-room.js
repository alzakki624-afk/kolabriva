import { planningNotes } from './ai-tasks.js';
import { lifecyclePanel } from './project-lifecycle.js';
import { reportButton } from './trust.js';
import { enabled, moduleLabel } from './modules.js';
import {
    service,
    esc,
    key,
    same,
    query,
    href,
    link,
    button,
    avatar,
    dateLabel,
    tags,
    empty,
    heading,
    panel,
    options,
    field,
    select,
    lists,
} from './ui.js';

export async function projectDetail(user) {
    const id = query.get('project');
    if (!id)
        return {
            html:
                heading('Ruang proyek') +
                empty(
                    'Pilih proyek terlebih dahulu',
                    'Buka salah satu proyek untuk melihat ruang kerjanya.',
                    enabled('projects') ? link('projects', moduleLabel('projects'), 'folder') : link('explore',moduleLabel('explore'),'compass'),
                ),
        };
    const p = await service.api('/api/projects/' + key(id));
    const members = p.members || [],
        tasks = p.tasks || [],
        comments = p.comments || [];
    const owner = same(p.owner_id, user.id);
    const membership =
        p.my_membership?.member_status ||
        (typeof p.my_membership === 'string'
            ? p.my_membership
            : members.find((m) => same(m.user_id, user.id))?.member_status);
    const member = (owner || membership === 'active') && enabled('projects');
    const closed = !['open', 'in_progress'].includes(p.status);
    const available =
        ['open', 'in_progress'].includes(p.status) && Number(p.members_count || 0) < p.member_limit;
    const taskDone = tasks.filter((t) => t.status === 'done').length;
    const apply =
        enabled('explore') && !owner && !member && !p.my_application && !membership && p.status === 'open' && available;
    const invite = enabled('projects') && membership === 'invited';
    const applicants = (p.applications || []).filter((a) => a.status === 'pending');
    const budget = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
    const amount = [p.budget_min, p.budget_max]
        .filter((v) => v != null)
        .map((v) => budget.format(v))
        .join(' hingga ');
    const actions = `${apply ? button('apply', 'Ajukan diri', 'plus', 'wk-button wk-primary') : ''}${invite ? button('accept-invite', 'Terima undangan', 'check', 'wk-button wk-primary', p.public_id) + button('decline-invite', 'Tolak undangan', '', 'wk-text', p.public_id) : ''}${p.my_application && !member && !invite ? `<span class="wk-badge">${p.my_application.status === 'declined' || p.my_application.status === 'rejected' ? 'Pengajuan ditolak' : 'Pengajuan menunggu keputusan'}</span>` : ''}${button('share', 'Bagikan', 'link')}${!owner ? reportButton('project', p.public_id) : ''}`;
    const brief = panel(
        'Rincian proyek',
        `<span class="wk-badge">${esc(lists.statuses[p.status] || { draft: 'Draf pribadi', cancelled: 'Dibatalkan' }[p.status])}</span><p class="wk-prose">${esc(p.description)}</p>${p.project_type === 'paid' ? '<p>Pembayaran disepakati dengan pemilik proyek di luar Kolabriva.</p>' : ''}${tags(p.skills)}<dl class="wk-details"><div><dt>Pemilik</dt><dd>${esc(p.owner?.name || 'Pemilik proyek')}</dd></div><div><dt>Cara kerja</dt><dd>${esc([lists.modes[p.location_mode], p.location_label].filter(Boolean).join(' · '))}</dd></div><div><dt>Tenggat</dt><dd>${esc(dateLabel(p.deadline) || 'Belum ditentukan')}</dd></div><div><dt>Kompensasi</dt><dd>${esc(p.compensation_type === 'unpaid' ? 'Sukarela' : (amount || 'Sesuai kesepakatan') + (p.compensation_type === 'hourly' ? ' per jam' : ''))}</dd></div></dl>`,
    );
    const board = member
        ? panel(
              'Papan tugas',
              `<div class="wk-task-progress"><progress max="${tasks.length || 1}" value="${taskDone}"></progress><span>${taskDone} / ${tasks.length} selesai</span></div>${tasks.length ? tasks.map((t) => `<div class="wk-row"><div><strong>${esc(t.title)}</strong>${t.details ? `<p>${esc(t.details)}</p>` : ''}${planningNotes(t, tasks)}<small>${esc([members.find((m) => same(m.user_id, t.assigned_to))?.user?.name, dateLabel(t.due_at)].filter(Boolean).join(' · '))}</small></div><label class="wk-task-status"><span class="wk-sr">Status ${esc(t.title)}</span><select data-task="${esc(t.id)}" data-previous="${esc(t.status)}" ${closed ? 'disabled' : ''}>${options(lists.tasks, t.status)}</select></label></div>`).join('') : empty('Belum ada tugas', 'Bagi pekerjaan menjadi tugas yang lebih kecil.')}`,
              closed
                  ? ''
                  : '<div class="wk-tags">' +
                        button('task', 'Tambah tugas', 'plus', 'wk-text') +
                        (owner ? button('ai-tasks', 'Usulan AI', 'spark', 'wk-text') : '') +
                        '</div>',
          )
        : '';
    const discussion = member
        ? panel(
              'Diskusi tim',
              `<div class="wk-comments">${comments.length ? comments.map((c) => `<div class="wk-comment">${avatar(c.user)}<div><strong>${esc(c.user?.name)}</strong><small>${esc(dateLabel(c.created_at))}</small><p>${esc(c.body)}</p>${same(c.user_id, user.id) ? '' : reportButton('comment', c.id)}</div></div>`).join('') : empty('Belum ada diskusi', 'Kirim pembaruan untuk tim di ruang ini.')}</div>${closed ? '' : '<form class="wk-inline-form" id="wk-comment"><label class="wk-field">Pesan untuk tim<textarea name="body" rows="2" required maxlength="3000"></textarea></label><button class="wk-button wk-primary">Kirim</button></form>'}`,
          )
        : '';
    const team = panel(
        'Tim proyek',
        `<p>${Number(p.members_count || 0)} dari ${Number(p.member_limit)} tempat terisi</p>${members
            .filter((m) => m.member_status === 'active')
            .map(
                (m) =>
                    `<div class="wk-row">${avatar(m.user)}<div><strong>${esc(m.user?.name)}</strong><small>${esc(m.role === 'owner' ? 'Pemilik' : 'Anggota')}</small></div></div>`,
            )
            .join('')}`,
    );
    const manage =
        enabled('projects') && owner && !closed
            ? panel(
                  'Rekrut anggota',
                  `<div class="wk-vstack"><h3>Kandidat sesuai keahlian</h3>${button('matches', 'Cari kandidat', 'people')}<h3>Permintaan bergabung</h3>${applicants.length ? applicants.map((a) => `<div class="wk-row"><div><strong>${esc(a.user?.name)}</strong><p>${esc(a.message)}</p></div>${button('accept-app', 'Terima', '', 'wk-button', a.public_id)}${button('decline-app', 'Tolak', '', 'wk-text', a.public_id)}</div>`).join('') : '<p>Belum ada pengajuan yang menunggu.</p>'}</div>`,
              ) +
              panel(
                  'Penyelesaian',
                  `<p>${taskDone < tasks.length ? 'Selesaikan semua tugas sebelum menutup proyek.' : 'Konfirmasi hasil tim untuk mencatat kontribusi anggota aktif di portofolio.'}</p><button class="wk-button" data-wk="complete" ${taskDone < tasks.length || p.workflow_stage === 'revision_requested' ? 'disabled' : ''}>Selesaikan proyek</button>`,
              )
            : '';
    const html =
        heading(p.title, p.summary, `<div class="wk-toolbar">${actions}</div>`) +
        `<nav class="wk-browse-tabs" aria-label="Bagian proyek"><a class="wk-tab" href="#brief">Ringkasan</a>${member ? '<a class="wk-tab" href="#tasks">Tugas</a><a class="wk-tab" href="#discussion">Diskusi</a>' : ''}<a class="wk-tab" href="#team">Tim</a></nav><div class="wk-detail-layout"><div class="wk-vstack"><div class="wk-anchor" id="brief">${brief}${lifecyclePanel(p, owner)}</div>${member ? `<div class="wk-anchor" id="tasks">${board}</div><div class="wk-anchor" id="discussion">${discussion}</div>` : ''}</div><aside class="wk-vstack"><div class="wk-anchor" id="team">${team}</div>${manage}</aside></div>`;
    return { html, project: p };
}
