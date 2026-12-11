import { enabled, moduleLabel } from './modules.js';
import {
    service,
    esc,
    query,
    href,
    link,
    button,
    icon,
    dateLabel,
    tags,
    empty,
    heading,
    paging,
    options,
    field,
    select,
    projectHref,
    currentPage,
    lists,
} from './ui.js';

function compensation(p) {
    if (p.compensation_type === 'unpaid') return 'Sukarela';
    const format = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
    const amount = [p.budget_min, p.budget_max]
        .filter((v) => v != null)
        .map((v) => format.format(v))
        .join(' hingga ');
    return (amount || 'Sesuai kesepakatan') + (p.compensation_type === 'hourly' ? ' per jam' : '');
}
function projectCard(p, index) {
    return `<article class="wk-list-card glass"><header><span class="wk-card-symbol wk-tone-${index % 4}">${icon(['folder', 'layers', 'book', 'compass'][index % 4])}</span><span class="wk-badge">${esc(lists.statuses[p.status] || { draft: 'Draf pribadi', cancelled: 'Dibatalkan' }[p.status] || p.status)}</span></header><small>${esc(p.owner?.name || lists.types[p.project_type])} · ${esc(lists.categories[p.category])}</small><h2><a href="${esc(projectHref(p.public_id))}">${esc(p.title)}</a></h2><p>${esc(p.summary)}</p>${tags(p.skills?.slice(0, 4))}<div class="wk-metadata"><span>${esc(lists.modes[p.location_mode])}</span><span>${esc(compensation(p))}</span>${p.deadline ? `<span>${icon('calendar')} ${esc(dateLabel(p.deadline))}</span>` : ''}</div><footer><span>${icon('people')} ${Number(p.members_count || 0)} / ${Number(p.member_limit)} anggota</span><a class="wk-round" href="${esc(projectHref(p.public_id))}" aria-label="Buka ${esc(p.title)}">${icon('diagonal')}</a></footer></article>`;
}
export async function projectList(section) {
    const mine = section === 'projects';
    const params = new URLSearchParams({ page: currentPage() });
    for (const name of mine
        ? ['tab']
        : ['q', 'category', 'type', 'mode', 'skill', 'status', 'deadline', 'sort']) {
        if (query.get(name)) params.set(name, query.get(name));
    }
    const result = await service.api(`/api/projects${mine ? '/mine' : ''}?${params}`);
    const groupTabs = {
        '': 'Semua',
        owned: 'Saya kelola',
        joined: 'Saya ikuti',
        pending: 'Menunggu',
        completed: 'Selesai',
    };
    const mineNav =
        '<nav class="wk-browse-tabs" aria-label="Filter proyek saya">' +
        Object.entries(groupTabs)
            .map(([tab, label]) =>
                link(
                    'projects',
                    label,
                    '',
                    (query.get('tab') || '') === tab ? 'wk-tab active' : 'wk-tab',
                    { tab },
                ),
            )
            .join('') +
        '</nav>';
    const advancedFilters =
        ['skill', 'mode', 'status', 'deadline'].some((name) => query.get(name)) ||
        (query.get('sort') && query.get('sort') !== 'latest');
    const filters = `<form class="wk-filters glass" action="/app/explore"><label class="wk-search">${icon('search')}<input type="search" name="q" value="${esc(query.get('q'))}" maxlength="80" placeholder="Judul atau ringkasan proyek" aria-label="Cari proyek"></label><select aria-label="Kategori proyek" name="category">${options({ '': 'Semua kategori', ...lists.categories }, query.get('category'))}</select><select name="type" aria-label="Jenis proyek">${options({ '': 'Semua jenis', ...lists.types }, query.get('type'))}</select><button class="wk-button" type="submit">Cari</button><details class="wk-filter-advanced"${advancedFilters ? ' open' : ''}><summary>Filter dan urutan</summary><div class="wk-filter-fields">${field('Keahlian', 'skill', 'maxlength="40"', query.get('skill'))}${select('Cara kerja', 'mode', { '': 'Semua cara kerja', ...lists.modes }, query.get('mode'))}${select('Status', 'status', { '': 'Semua proyek terbuka', ...lists.statuses }, query.get('status'))}${field('Tenggat maksimal', 'deadline', '', query.get('deadline'), 'date')}${select('Urutkan', 'sort', { latest: 'Terbaru', deadline: 'Tenggat terdekat', title: 'Judul A sampai Z' }, query.get('sort'))}</div>${link('explore', 'Hapus filter', '', 'wk-text')}</details></form>`;
    const create = button('create', 'Buat proyek', 'plus');
    const emptyTitle = mine ? 'Kamu belum bergabung dalam proyek' : 'Belum ada proyek yang cocok';
    const emptyHint = mine
        ? enabled('explore') ? 'Temukan tim yang sedang membuka kesempatan.' : 'Mulai proyekmu untuk mengundang tim.'
        : query.size ? 'Coba kata kunci atau filter lain.' : 'Proyek yang dibuka untuk anggota kampus akan muncul di sini.';
    const emptyAction = mine ? link('explore',moduleLabel('explore'),'compass') || create
        : query.size ? link('explore','Hapus filter') : create;
    return (
        heading(
            mine ? 'Proyek saya' : 'Jelajahi proyek',
            mine
                ? 'Kelola proyek yang kamu pimpin atau ikuti.'
                : 'Temukan peran yang cocok dengan keahlian dan minatmu.',
            button('create', 'Buat proyek', 'plus', 'wk-button wk-primary'),
        ) +
        (mine ? mineNav : filters) +
        `<div class="wk-card-grid">${result.data.length ? result.data.map(projectCard).join('') : empty(emptyTitle, emptyHint, emptyAction)}</div>` +
        paging(result, section, Object.fromEntries(params))
    );
}
