import { profileProgress } from './profile.js';
import { aiIntents } from './ai-intents.js';
import { enabled, enabledModules, moduleEntry, moduleLabel } from './modules.js';
import { featureImage, featureImageUrl } from './feature-image.js';
import {
    service,
    esc,
    icon,
    href,
    link,
    button,
    avatar,
    dateKey,
    dateLabel,
    empty,
    iconButton,
    projectHref,
    lists,
    options,
    panel,
} from './ui.js';

export async function getOverview(days, user, initialProjects) {
    const skill = user.skills?.[0];
    const [summary, projects, connections, suggestions] = await Promise.all([
        enabled('projects') ? service.api('/api/dashboard?days=' + days) : {upcoming:[],activity:[],totals:{}},
        enabled('explore') ? initialProjects ?? service.api('/api/projects?per_page=4').then(page => page.data || []) : [],
        enabled('people') ? service.api('/api/connections') : [],
        enabled('people') && skill ? service.api('/api/people?skill=' + encodeURIComponent(skill)) : [],
    ]);
    return { summary, projects, connections, suggestions };
}
function dashboardFollowUp(data, user) {
    const tasks = data.summary.upcoming_tasks || [];
    const agenda = data.summary.upcoming || [];
    const pending = Number(data.summary.pending_applications || 0);
    const items = [
        ...tasks.map((t) => ({
            title: t.title,
            date: t.due_at,
            id: t.project_public_id,
            label: 'Tugas',
        })),
        ...agenda.map((p) => ({ title: p.title, date: p.deadline, id: p.public_id, label: 'Proyek' })),
    ]
        .sort((a, b) => (a.date ? Date.parse(a.date) : Infinity) - (b.date ? Date.parse(b.date) : Infinity))
        .slice(0, 4);
    const next = items.length
        ? items
              .map(
                  (a) =>
                      `<a href="${esc(projectHref(a.id))}" class="wk-row">${icon('calendar')}<div><strong>${esc(a.title)}</strong><small>${a.label} · ${esc(dateLabel(a.date) || 'Tanpa tenggat')}</small></div>${icon('chevron')}</a>`,
              )
              .join('')
        : '<p>Belum ada tugas atau proyek dengan tenggat mendatang.</p>';
    const skill = user.skills?.[0];
    const suggestions = (data.suggestions || []).slice(0, 3);
    const people = suggestions.length
        ? suggestions
              .map(
                  (p, i) =>
                      `<a class="wk-row" href="${esc(href('people', { q: p.name }))}">${avatar(p, i)}<div><strong>${esc(p.name)}</strong><small>Keahlian bersama · ${esc(skill)}</small></div>${icon('chevron')}</a>`,
              )
              .join('')
        : '<p>Jelajahi anggota kampus untuk mencari teman proyek, belajar, atau riset.</p>';
    const agendaPanel = enabled('projects') ? panel('Agenda mendatang', next + (pending ? `<p>${pending} pengajuan menunggu keputusan di proyek yang kamu kelola.</p>` : ''), link('projects', moduleLabel('projects'), '', 'wk-text')) : '';
    const peoplePanel = enabled('people') ? panel('Teman kolaborasi', people, link('people', moduleLabel('people','Cari teman'), '', 'wk-text')) : '';
    return agendaPanel || peoplePanel ? `<div class="wk-follow-up">${agendaPanel}${peoplePanel}</div>` : '';
}
function weekDays(selected, upcoming) {
    const today = new Date(dateKey(new Date()) + 'T12:00:00+07:00');
    const first = new Date(today);
    first.setUTCDate(today.getUTCDate() - ((today.getUTCDay() + 6) % 7));
    return Array.from({ length: 7 }, (_, offset) => {
        const day = new Date(first);
        day.setUTCDate(first.getUTCDate() + offset);
        const key = dateKey(day);
        const label = dateLabel(day, { weekday: 'short' });
        const number = day.getUTCDate();
        const full = dateLabel(day, { day: 'numeric', month: 'long', year: 'numeric' });
        const due = upcoming.some((p) => String(p.deadline).slice(0, 10) === key);
        return `<button type="button" class="wk-day${due ? ' has-deadline' : ''}" data-wk="day" data-value="${key}" aria-pressed="${selected === key}" aria-description="${esc(full)}${due ? ', ada tenggat' : ''}"><span>${esc(label)}</span> <b>${number}</b></button>`;
    }).join('');
}

function sectionHead(title, action = '') {
    return `<header class="wk-home-section-head"><h2>${esc(title)}</h2>${action}</header>`;
}

function studioCard() {
    const module = moduleEntry('ai');
    const picture = featureImageUrl(module);
    const presets = aiIntents
        .map(
            (item) =>
                `<a href="${esc(href('ai', { mulai: item.id }))}#wk-chat-form">${icon(item.icon)}${esc(item.label)}</a>`,
        )
        .join('');
    return `<section class="wk-ai-card" data-dashboard-section="ai">
        <header><span class="wk-ai-mark">${icon('spark')}</span><h2>${esc(moduleLabel('ai'))}</h2></header>
        <div class="wk-ai-art"><img src="${esc(picture || service.assetUrl('media/studio-prism.webp'))}" width="360" height="360" alt="${esc(picture ? module.image_alt_text : '')}" fetchpriority="high"></div>
        <div class="wk-ai-action"><p>Ubah ide awalmu menjadi rencana kerja tim.</p><a class="wk-ai-open" href="${href('ai')}">Buka ${esc(moduleLabel('ai'))} ${icon('arrow')}</a></div>
        <div class="wk-ai-presets">${presets}</div>
    </section>`;
}

function discoveryCard(connections) {
    const shortcuts = [
        link('projects', moduleLabel('projects'), 'folder', 'wk-shortcut'),
        link('projects', 'Pengajuan saya', 'clock', 'wk-shortcut', { tab: 'pending' }),
        link('portfolio', moduleLabel('portfolio'), 'layers', 'wk-shortcut'),
        link('notifications', moduleLabel('notifications'), 'bell', 'wk-shortcut'),
        enabledModules().length < 7 ? link('features', moduleLabel('features'), 'grid', 'wk-shortcut') : '',
    ].join('');
    const people = enabled('people'), explore = enabled('explore');
    if (!people && !explore && !shortcuts) return '';
    return `<section class="wk-discover" data-dashboard-section="discover">
        ${sectionHead('Jelajah kampus', button('create', 'Buat proyek', 'plus', 'wk-text'))}
        ${people || explore ? `<div class="wk-discover-list">
            ${people ? `<a class="wk-discover-card wk-discover-people" href="${href('people')}">${featureImage(moduleEntry('people'), 'wk-discover-cover', true)}<span class="wk-discover-meta">${icon('people')} ${connections ? `${connections} koneksi` : 'Direktori kampus'}</span><div><h3>${esc(moduleLabel('people','Temukan teman'))}</h3>${icon('diagonal')}</div></a>` : ''}
            ${explore ? `<a class="wk-discover-card wk-discover-projects" href="${href('explore')}">${featureImage(moduleEntry('explore'), 'wk-discover-cover', true)}<span class="wk-discover-meta">${icon('compass')} Kolaborasi</span><div><h3>${esc(moduleLabel('explore'))}</h3>${icon('diagonal')}</div></a>` : ''}
        </div>` : ''}
        ${shortcuts ? `<div class="wk-shortcuts">${shortcuts}</div>` : ''}
    </section>`;
}

function activityBars(activity) {
    const counts = activity.map((entry) => Math.max(0, Number(entry.count) || 0));
    const highest = Math.max(1, ...counts);
    if (!counts.some(Boolean))
        return `<div class="wk-activity-quiet">${icon('chart')}<span>Belum ada tugas atau komentar pada periode ini.</span></div>`;
    const bars = activity
        .map(
            (entry, i) =>
                `<span aria-hidden="true" title="${esc(dateLabel(entry.date))} · ${counts[i]}" style="--wk-bar-height:${(counts[i] / highest) * 100}%"></span>`,
        )
        .join('');
    const first = dateLabel(activity[0].date);
    const last = dateLabel(activity.at(-1).date);
    return `<div class="wk-activity-chart" role="img" aria-label="${esc(`Tugas dan komentar dari ${first} hingga ${last}. Jumlah per hari: ${counts.join(', ')}.`)}"><div>${bars}</div><small aria-hidden="true"><span>${esc(first)}</span><span>${esc(last)}</span></small></div>`;
}

export function overview(data, user, days, selectedDate) {
    const { totals, activity, upcoming } = data.summary;
    const today = dateKey(new Date());
    const selected = upcoming.filter((p) => String(p.deadline).slice(0, 10) === selectedDate);
    const nextProject = upcoming[0];
    const selection = selected.length
        ? selected
              .map(
                  (p) => `<a href="${esc(projectHref(p.public_id))}">${esc(p.title)} ${icon('diagonal')}</a>`,
              )
              .join('')
        : selectedDate !== today
          ? 'Tidak ada tenggat pada tanggal ini.'
          : nextProject
            ? `<a class="wk-next-due" href="${esc(projectHref(nextProject.public_id))}"><span><small>Tenggat berikutnya · ${esc(dateLabel(nextProject.deadline))}</small><strong>${esc(nextProject.title)}</strong></span>${icon('chevron')}</a>`
            : 'Belum ada tenggat mendatang.';
    const feature = nextProject
        ? data.projects.find((project) => project.public_id === nextProject.public_id) || nextProject
        : data.projects[0];
    const list = enabled('explore') ? 'explore' : 'projects';
    const focusLink = feature ? projectHref(feature.public_id) : href(list);
    const focusMeta = feature?.deadline
        ? `${icon('calendar')} Tenggat ${esc(dateLabel(feature.deadline))}`
        : feature?.members_count != null
          ? `${icon('people')} ${Number(feature.members_count)} anggota`
          : `${icon('people')} Komunitas kampus`;
    const connections = data.connections.filter((item) => item.status === 'accepted').length;
    const active = Number(totals.active_projects);
    const completed = Number(totals.completed_projects);
    const progress = active + completed ? Math.round((100 * completed) / (active + completed)) : 0;
    const totalActivity = activity.reduce((sum, item) => sum + Number(item.count), 0);
    const period = `<label class="wk-period">${icon('calendar')}<select id="wk-period" aria-label="Periode aktivitas">${options({ 7: '7 hari terakhir', 14: '14 hari terakhir', 30: '30 hari terakhir' }, days)}</select></label>`;
    const recent = data.projects.length
        ? data.projects
              .map(
                  (p, i) =>
                      `<a class="wk-recent-item glass" href="${esc(projectHref(p.public_id))}"><span class="wk-recent-icon wk-tone-${i % 4}">${icon(['layers', 'compass', 'book', 'folder'][i % 4])}</span><div><small>${esc(lists.categories[p.category] || 'Kolaborasi')}</small><h3>${esc(p.title)}</h3><span>${esc(p.owner?.name || 'Tim kampus')}</span></div>${icon('diagonal')}</a>`,
              )
              .join('')
        : empty(
              'Belum ada proyek terbuka',
              'Ajak teman bergabung dengan menerbitkan ide proyekmu.',
              button('create', 'Buat proyek', 'plus'),
          );
    const modules = enabledModules();
    if (!modules.length) return empty('Belum ada modul kampus yang aktif','Profil dan pengaturan akun tetap dapat kamu kelola.',link('settings','Buka pengaturan','sliders')) + profileProgress(user);
    return `<div class="wk-home"${modules.length < 7 ? ' data-reflow' : ''}>
        ${enabled('ai') ? studioCard() : ''}
        ${enabled('projects') ? `<section class="wk-agenda" data-dashboard-section="agenda">${sectionHead('Agenda proyek', `<div class="wk-inline-tools">${iconButton('agenda', 'Lihat agenda', 'calendar')}<button class="wk-round" type="button" data-appearance aria-label="Tampilan dan suara" title="Tampilan dan suara">${icon('sliders')}</button></div>`)}<div class="wk-days" role="group" aria-label="Pilih tanggal agenda">${weekDays(selectedDate, upcoming)}</div>${selection ? `<div class="wk-selection" aria-live="polite">${selection}</div>` : ''}</section>` : ''}
        ${enabled('workspace') ? `<article class="wk-focus" data-dashboard-section="focus"><img src="${esc(service.assetUrl('media/campus-atrium.webp'))}" class="wk-focus-photo" alt="" fetchpriority="high">
            <div class="wk-focus-top"><p>Fokus proyek</p>${feature?.category ? `<span>${esc(lists.categories[feature.category] || 'Kolaborasi')}</span>` : ''}</div>
            <div class="wk-focus-content"><h2>${esc(feature?.title || 'Mulai kolaborasi pertamamu')}</h2><span class="wk-focus-meta">${focusMeta}</span></div>
            <a class="wk-focus-link" href="${esc(focusLink)}"><span>${icon('arrow')}</span>${feature ? 'Buka proyek' : esc(moduleLabel(list))}</a>
        </article>` : ''}
        ${discoveryCard(connections)}
        ${enabled('explore') ? `<section data-dashboard-section="projects">${sectionHead('Proyek terbaru', link('explore', 'Jelajahi semua', 'arrow', 'wk-text'))}<div class="wk-recent">${recent}</div></section>` : ''}
        ${enabled('projects') ? `<section class="wk-metrics glass" data-dashboard-section="activity">${sectionHead('Aktivitas saya', period)}${activityBars(activity)}<dl><div><dt>Proyek aktif</dt><dd>${active}</dd></div><div><dt>Proyek selesai</dt><dd>${completed}</dd></div><div><dt>Tugas dan komentar</dt><dd>${totalActivity}</dd></div><div><dt>Proyek tuntas</dt><dd>${progress}%</dd></div></dl></section>` : ''}
        ${dashboardFollowUp(data, user)}${profileProgress(user)}
    </div>`;
}
