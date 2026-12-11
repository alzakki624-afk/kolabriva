import {
    service,
    esc,
    key,
    same,
    link,
    button,
    icon,
    avatar,
    tags,
    empty,
    heading,
    paging,
    field,
    area,
    select,
    csv,
    formDialog,
    currentPage,
    dialog,
    dateLabel,
    saveChanges,
} from './ui.js';

const audiences = {
    private: 'Hanya saya',
    tenant: 'Anggota kampus',
    connections: 'Teman terhubung',
    link: 'Pemegang tautan',
};
const shareInfo =
    '<p>Dengan tautan, siapa pun yang menerimanya dapat membaca judul, deskripsi, keahlian, dan status konfirmasi. Ubah visibilitas untuk mencabut akses.</p>';
export async function portfolio(ctx) {
    const records = await service.api('/api/portfolio?page=' + currentPage());
    ctx.records = records.data;
    const u = ctx.user;
    return (
        heading(
            'Portofolio',
            'Catatan kolaborasi, keahlian, dan bukti karyamu.',
            button('add-work', 'Tambah karya', 'plus', 'wk-button wk-primary'),
        ) +
        `<section class="wk-profile glass">${avatar(u)}<div><h2>${esc(u.name)}</h2><p>${esc([u.study_program, u.faculty].filter(Boolean).join(' · ') || 'Anggota Kolabriva')}</p><p>${esc(u.bio || 'Lengkapi profil agar calon rekan tim mengenalmu.')}</p>${tags(u.skills)}</div><div class="wk-toolbar">${button('preview-profile', 'Pratinjau profil', 'user')}${button('profile', 'Edit profil', 'edit')}</div></section><div class="wk-card-grid">${records.data.length ? records.data.map((r, i) => `<article class="wk-list-card glass"><header><span class="wk-card-symbol wk-tone-${i % 4}">${icon('layers')}</span><span class="wk-badge">${r.verification_status === 'verified' ? 'Diverifikasi pemilik' : 'Karya mandiri'}</span></header><h2>${esc(r.title)}</h2><p>${esc(r.description)}</p>${tags(r.skills)}<footer><small>${esc(audiences[r.visibility] || 'Hanya saya')}</small>${button('work-visibility', 'Atur visibilitas', '', 'wk-text', r.public_id)}${button('work-detail', 'Lihat karya', 'diagonal', 'wk-text', r.public_id)}</footer></article>`).join('') : empty('Belum ada karya', 'Tambahkan hasil pekerjaan atau selesaikan proyek bersama tim.', button('add-work', 'Tambah karya', 'plus'))}</div>` +
        paging(records, 'portfolio')
    );
}
export async function portfolioAction(action, ctx, value, trigger) {
    if (action === 'add-work')
        formDialog(
            'Tambah karya',
            field('Nama karya', 'title', 'required minlength="4" maxlength="180"') +
                area(
                    'Kontribusimu',
                    'description',
                    'required minlength="20" maxlength="4000" placeholder="Ceritakan hasil kerja dan peranmu (minimal 20 karakter)"',
                ) +
                field('Keahlian (pisahkan dengan koma)', 'skills', 'required') +
                field(
                    'Tautan bukti (opsional)',
                    'evidence_url',
                    'maxlength="2048" placeholder="https://…"',
                    '',
                    'url',
                ) +
                select('Visibilitas', 'visibility', audiences) +
                shareInfo,
            'Simpan karya',
            (data) =>
                saveChanges(
                    ctx,
                    '/api/portfolio',
                    'POST',
                    { ...data, skills: csv(data.skills) },
                    'Karya ditambahkan ke portofolio.',
                ),
            trigger,
        );
    else if (action === 'work-visibility') {
        const record = ctx.records.find((r) => same(r.public_id, value));
        formDialog(
            'Visibilitas karya',
            select('Siapa yang boleh melihat karya ini?', 'visibility', audiences, record.visibility) +
                shareInfo +
                (record.visibility === 'link'
                    ? '<label><input name="rotate" type="checkbox" value="1"> Ganti tautan dan cabut tautan lama</label>'
                    : ''),
            'Simpan visibilitas',
            (data) =>
                saveChanges(
                    ctx,
                    '/api/portfolio/' + key(value),
                    'PATCH',
                    data,
                    'Visibilitas karya disimpan.',
                ),
            trigger,
        );
    } else if (action === 'work-detail') {
        const work = ctx.records.find((r) => same(r.public_id, value));
        if (!work) return;
        const url = /^https?:\/\//i.test(work.evidence_url || '') ? work.evidence_url : null;
        const confirmation = work.verified_at
            ? '<p>Dikonfirmasi pemilik proyek pada ' + esc(dateLabel(work.verified_at)) + '.</p>'
            : '';
        const role = work.project_role === 'owner' ? 'Pemilik proyek' : 'Kontributor';
        const period =
            work.started_at && work.verified_at
                ? '<p>' +
                  role +
                  ' · ' +
                  esc(dateLabel(work.started_at)) +
                  ' - ' +
                  esc(dateLabel(work.verified_at)) +
                  '</p>'
                : '';
        const shareUrl = work.share_path ? new URL(work.share_path, location.origin).href : '';
        const modal = dialog(
            work.title,
            `<p class="wk-prose">${esc(work.description)}</p>${period}${confirmation}${tags(work.skills)}${url ? `<a class="wk-button" href="${esc(url)}" target="_blank" rel="noopener noreferrer">Buka bukti karya ${icon('diagonal')}</a>` : ''}${shareUrl ? field('Tautan publik karya', 'share', 'readonly', shareUrl) + '<button type="button" class="wk-button" data-copy-share>Salin tautan</button>' : ''}<button type="button" class="wk-text" data-correct-work>Ajukan koreksi</button>`,
            trigger,
        );
        modal.querySelector('[data-correct-work]').onclick = () =>
            formDialog(
                'Ajukan koreksi karya',
                area(
                    'Jelaskan data yang perlu dikoreksi dan alasannya',
                    'details',
                    'required minlength="10" maxlength="1500"',
                ),
                'Kirim permintaan koreksi',
                async (data) => {
                    await service.api('/api/reports', {
                        method: 'POST',
                        body: {
                            target_type: 'portfolio',
                            target_id: work.public_id,
                            reason: 'correction',
                            details: data.details,
                        },
                    });
                    service.closeDialog();
                    service.toast(
                        'Permintaan tersimpan. Pantau keputusan melalui Pengaturan → Laporan saya.',
                    );
                },
                trigger,
            );
        if (shareUrl)
            modal.querySelector('[data-copy-share]').onclick = async () => {
                try {
                    await navigator.clipboard.writeText(shareUrl);
                    service.toast('Tautan karya disalin.');
                } catch {
                    modal.querySelector('input[name=share]').select();
                }
            };
    }
}
