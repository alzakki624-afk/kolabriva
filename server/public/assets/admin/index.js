import {
    confirmAction,
    content,
    el,
    formatDate,
    list,
    params,
    request,
    row,
    service,
    showFailure,
} from './ui.js';
import { publishing } from './publishing.js';
import { gallery } from './gallery.js';
import { featureRecords, operational } from './resources.js';

const section = document.getElementById('admin-console').dataset.section;
const formatter = new Intl.NumberFormat('id-ID');
const labels = {
    users: ['Pengguna', '/admin/pengguna'],
    projects: ['Proyek', '/admin/data?jenis=projects'],
    content: ['Konten situs', '/admin/konten'],
    features: ['Fitur kampus', '/admin/fitur'],
    reports: ['Laporan', '/admin/data?jenis=reports'],
};
function eventName(event) {
    const common = {
        'auth.login': 'Akun masuk',
        'auth.password_reset': 'Kata sandi diperbarui',
        'auth.google_login': 'Akun masuk melalui Google',
        'account.closure_requested': 'Penutupan akun diajukan',
        'cms.image.replaced': 'Gambar konten diperbarui',
        'cms.image.removed': 'Gambar konten dihapus',
        'media.created': 'Gambar ditambahkan ke galeri',
        'media.updated': 'Keterangan gambar diperbarui',
        'media.image.replaced': 'Berkas gambar diganti',
        'media.deleted': 'Gambar dihapus dari galeri',
        'admin.membership.removed': 'Anggota dikeluarkan dari kampus',
        'admin.membership.restored': 'Keanggotaan dipulihkan',
    };
    if (Object.hasOwn(common, event)) return common[event];
    const words = String(event || '').split(/[.\s_:-]+/);
    const names = {
        cms: 'Konten',
        content: 'Konten',
        feature: 'Fitur',
        user: 'Pengguna',
        users: 'Pengguna',
        project: 'Proyek',
        projects: 'Proyek',
        record: 'Entri',
        avatar: 'Foto',
        task: 'Tugas',
        tasks: 'Tugas',
        comments: 'Komentar',
        reports: 'Laporan',
        portfolio: 'Portofolio',
        invitation: 'Undangan',
        application: 'Lamaran',
        accepted: 'diterima',
        declined: 'ditolak',
        rejected: 'ditolak',
        verified: 'diverifikasi',
        created: 'ditambahkan',
        updated: 'disunting',
        published: 'diterbitkan',
        hidden: 'disembunyikan',
        deleted: 'dihapus',
        uploaded: 'diunggah',
        suspended: 'dijeda',
        archived: 'diarsipkan',
        completed: 'diselesaikan',
    };
    return words
        .filter((word) => word !== 'admin')
        .map((word) => names[word] || word)
        .join(' ');
}
async function overview() {
    const data = await request('dashboard');
    const deck = el('div', { class: 'ad-cards' });
    for (const [key, [name, href]] of Object.entries(labels)) {
        deck.append(
            el(
                'a',
                { class: 'ad-stat', href },
                el('strong', {}, formatter.format(data.totals[key] ?? 0)),
                name
            )
        );
    }
    const activity = el(
        'section',
        { class: 'ad-panel' },
        el('h2', {}, 'Aktivitas terbaru'),
        list(
            (data.audit || []).map((event) =>
                row(
                    eventName(event.event),
                    [event.subject ? 'ID ' + String(event.subject) : '', formatDate(event.created_at)]
                        .filter(Boolean)
                        .join(' · ')
                )
            ),
            'Belum ada aktivitas pengelolaan yang tercatat.'
        )
    );
    return [deck, activity];
}
let revision = 0;
async function render(focus = false) {
    const ownRevision = ++revision;
    content.setAttribute('aria-busy', 'true');
    content.inert = true;
    try {
        let page;
        if (section === 'ringkasan') page = await overview();
        else if (section === 'gambar') page = await gallery(saved);
        else if (section === 'fitur' && params.has('rekaman'))
            page = await featureRecords(params.get('rekaman'), saved);
        else if (section === 'konten' || section === 'fitur') page = await publishing(section, saved);
        else page = await operational(section, saved);
        if (ownRevision !== revision) return;
        content.replaceChildren(...(Array.isArray(page) ? page : [page]));
        content.inert = false;
        if (focus) {
            const heading = content.querySelector('h2');
            if (heading) {
                heading.tabIndex = -1;
                heading.focus({ preventScroll: true });
            }
        }
    } catch (error) {
        if (ownRevision === revision) showFailure(error, () => render(true));
    } finally {
        if (ownRevision === revision) {
            content.inert = false;
            content.removeAttribute('aria-busy');
        }
    }
}
async function saved(message) {
    service.toast(message);
    await render(true);
}
const accountMenu = document.querySelector('.ad-account-menu');
document.addEventListener('pointerdown', (event) => {
    if (accountMenu.open && !accountMenu.contains(event.target)) accountMenu.open = false;
});
accountMenu.addEventListener('keydown', (event) => {
    if (accountMenu.open && event.key === 'Escape') {
        accountMenu.open = false;
        accountMenu.querySelector('summary').focus();
    }
});
document.querySelector('[data-ad-logout]').addEventListener('click', (event) =>
    confirmAction({
        title: 'Keluar dari akun?',
        note: 'Sesi pengelola pada peramban ini akan diakhiri.',
        trigger: event.currentTarget,
        label: 'Keluar',
        perform: () => service.api('/logout', { method: 'POST' }),
        done: () => location.replace('/login'),
    })
);
void render();
