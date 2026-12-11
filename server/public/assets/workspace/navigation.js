import { avatarContent, initials, dateLabel, esc, href, icon, sections, service } from './ui.js';
import { initializeHeaderSearch } from './header-search.js';
import { enabled, enabledModules, moduleLabel } from './modules.js';

const labels = {overview: 'Beranda', ai: 'Studio AI'};
const closeIcon = '<svg class="wk-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65"><path d="M6 6l12 12M18 6 6 18"/></svg>';

export function initializeNavigation(section, onAction) {
    const header = document.querySelector('.wk-shell');
    const tools = document.querySelector('#wk-top');
    const active = section === 'workspace' ? 'projects' : section;

    function navItem(id, className, name) {
        if (!enabled(id)) return '';
        const [defaultLabel, symbol] = sections[id];
        const label = esc(moduleLabel(id, name || labels[id] || defaultLabel));
        return `<a href="${href(id)}" class="${className}${active === id ? ' active' : ''}"${active === id ? ' aria-current="page"' : ''} aria-label="${label}" title="${label}">${icon(symbol)}<span>${label}</span></a>`;
    }
    const menu = () => ['overview', ...enabledModules(), 'settings'].map(id => navItem(id, 'wk-menu-link')).join('');
    const side = document.querySelector('#wk-side');
    const dock = document.querySelector('#wk-dock');
    let lastMenu;
    function renderMenu() {
        const native = enabledModules();
        const primary = ['overview', ...native.slice(0, 5)];
        const secondary = [...native.slice(5), 'settings'];
        const signature = menu();
        if (signature === lastMenu) return;
        lastMenu = signature;
        side.innerHTML = `<a class="wk-side-brand" href="/app" aria-label="Kolabriva, beranda"><img src="${esc(service.assetUrl('mark.svg'))}" width="30" height="30" alt=""><span>Kolabriva</span></a>
            <div class="wk-side-group">${primary.map(id => navItem(id, 'wk-side-link')).join('')}
            ${enabled('projects') ? `<button class="wk-side-link" type="button" data-wk="create" aria-label="Buat proyek" title="Buat proyek">${icon('plus')}<span>Buat proyek</span></button>` : ''}</div>
            <div class="wk-side-group wk-side-bottom">${secondary.map(id => navItem(id, 'wk-side-link')).join('')}</div>`;
        const pinned = native.filter(id => ['explore', 'projects', 'people'].includes(id));
        const slots = [...pinned, ...native.filter(id => !pinned.includes(id))].slice(0, 3);
        const direct = ['overview', ...slots.filter(id => id !== 'projects')];
        dock.innerHTML = navItem('overview', 'wk-dock-link') + slots.map(id => id === 'projects'
            ? `<button type="button" class="wk-dock-link" data-wk="create" aria-label="Buat proyek">${icon('plus')}<span>Buat</span></button>`
            : navItem(id, 'wk-dock-link', id === 'explore' ? 'Jelajahi' : undefined)).join('') +
            `<button type="button" data-wk="menu" class="wk-dock-link${direct.includes(section) ? '' : ' active'}" aria-label="Menu ruang kerja">${icon('menu')}<span>Menu</span></button>`;
        dock.style.gridTemplateColumns = `repeat(${dock.childElementCount}, minmax(0, 1fr))`;
    }
    renderMenu();

    tools.innerHTML = `<div class="wk-widget wk-search-slot">
        <form class="wk-search-box glass glass-optical" role="search" aria-label="Cari di kampus" action="/app/explore">
            <button type="button" id="wk-search-toggle" class="wk-tool" aria-expanded="false" aria-controls="wk-search-results" aria-label="Cari di kampus" title="Cari di kampus">${icon('search')}</button>
            <input type="search" name="q" id="wk-search-field" aria-label="Cari proyek atau teman" placeholder="Proyek atau teman" maxlength="80" autocomplete="off" enterkeyhint="search" hidden>
        </form>
        <section class="wk-popover glass glass-optical" id="wk-search-results" aria-label="Hasil pencarian kampus" hidden>
            <p data-search-status role="status"></p><div data-search-content></div>
        </section></div>
        <div class="wk-widget">
            <button type="button" class="wk-tool glass glass-optical" id="wk-notices-toggle" aria-expanded="false" aria-haspopup="dialog" aria-controls="wk-notices-panel" aria-label="Notifikasi" title="Notifikasi">${icon('bell')}<i class="wk-unread" aria-hidden="true" hidden></i></button>
            <dialog class="wk-popover glass glass-optical" id="wk-notices-panel" aria-labelledby="wk-notices-heading" hidden>
                <header class="wk-dialog-head"><h2 id="wk-notices-heading">Notifikasi</h2><button class="dialog-close" type="button" data-header-close aria-label="Tutup notifikasi">${closeIcon}</button></header><div data-notices></div>
                <footer><a class="wk-utility-action" href="${href('notifications')}">${icon('bell')}<span>Lihat semua notifikasi</span></a></footer>
            </dialog></div>
        <div class="wk-widget">
            <button type="button" class="wk-tool glass glass-optical" id="wk-profile-toggle" aria-expanded="false" aria-haspopup="dialog" aria-controls="wk-profile-panel" title="Menu profil" aria-label="Menu profil"><span class="wk-initials" aria-hidden="true"></span></button>
            <dialog class="wk-popover glass glass-optical" id="wk-profile-panel" aria-labelledby="wk-profile-heading" hidden>
                <header class="wk-dialog-head"><h2 id="wk-profile-heading"></h2><button class="dialog-close" type="button" data-header-close aria-label="Tutup menu profil">${closeIcon}</button></header>
                <button type="button" class="wk-utility-action" data-header-action="profile">${icon('edit')}<span>Edit profil</span></button>
                <button type="button" class="wk-utility-action" data-header-action="avatar">${icon('user')}<span>Foto profil</span></button>
                <button type="button" class="wk-utility-action" data-header-action="appearance">${icon('sliders')}<span>Tampilan dan suara</span></button>
                <a class="wk-utility-action" href="${href('settings')}">${icon('user')}<span>Pengaturan akun</span></a>
                <a class="wk-utility-action" href="/admin" data-admin-entry hidden>${icon('grid')}<span>Ruang admin</span></a>
                <footer><button type="button" class="wk-utility-action" data-header-action="logout">${icon('logout')}<span>Keluar</span></button></footer>
            </dialog></div>`;

    const field = tools.querySelector('#wk-search-field');
    const widgets = Object.fromEntries(['search','notices','profile'].map(name => {
        const trigger = tools.querySelector(`#wk-${name}-toggle`);
        return [name, {trigger, panel: document.getElementById(trigger.getAttribute('aria-controls'))}];
    }));
    const search = initializeHeaderSearch({
        field, results: tools.querySelector('[data-search-content]'),
        status: tools.querySelector('[data-search-status]'), api: service.api,
    });
    let openName;
    function close(restore = false) {
        if (!openName) return;
        const previous = openName;
        openName = null;
        const {trigger, panel} = widgets[previous];
        if (panel instanceof HTMLDialogElement && panel.open) panel.close();
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (previous === 'search') {
            field.hidden = true;
            search.reset();
            trigger.innerHTML = icon('search');
            trigger.setAttribute('aria-label', 'Cari di kampus');
            trigger.title = 'Cari di kampus';
        }
        delete header.dataset.panel;
        if (restore) trigger.focus({preventScroll: true});
    }
    function sizePanel() {
        if (!openName) return;
        const viewport = window.visualViewport;
        const box = widgets[openName].trigger.getBoundingClientRect();
        const available = (viewport?.offsetTop || 0) + (viewport?.height || innerHeight) - box.bottom - 18;
        tools.style.setProperty('--panel-room', Math.max(70, available) + 'px');
        tools.style.setProperty('--tool-right', Math.max(12, document.documentElement.clientWidth - box.right) + 'px');
        tools.style.setProperty('--tool-top', (box.bottom + 8) + 'px');
    }
    for (const [name, {trigger, panel}] of Object.entries(widgets)) {
        trigger.addEventListener('click', () => {
            if (openName === name) return close(true);
            close();
            openName = name;
            header.dataset.panel = name;
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            if (name === 'search') {
                field.hidden = false;
                trigger.innerHTML = icon('arrow');
                trigger.setAttribute('aria-label', 'Tutup pencarian');
                trigger.title = 'Tutup pencarian';
                field.focus({preventScroll:true});
                search.update();
                sizePanel();
            } else {
                sizePanel();
                panel.showModal();
            }
        });
        if (panel instanceof HTMLDialogElement) {
            panel.addEventListener('cancel', event => { event.preventDefault(); close(true); });
            panel.querySelector('[data-header-close]').addEventListener('click', () => close(true));
            panel.addEventListener('click', event => {
                if (event.target !== panel) return;
                const box = panel.getBoundingClientRect();
                if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) close(true);
            });
        }
    }
    field.form.addEventListener('submit', event => {
        event.preventDefault();
        const value = field.value.trim();
        if (value) location.assign(href(enabled('explore') ? 'explore' : 'people', {q: value}));
        else field.focus();
    });
    document.addEventListener('pointerdown', event => {
        if (openName && !widgets[openName].trigger.closest('.wk-widget').contains(event.target)) close();
    });
    document.addEventListener('focusin', event => {
        if (openName && !widgets[openName].trigger.closest('.wk-widget').contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
        if (openName && event.key === 'Escape') {
            event.preventDefault();
            close(true);
        }
    });
    window.visualViewport?.addEventListener('resize', sizePanel);
    window.addEventListener('resize', sizePanel);
    tools.addEventListener('click', async event => {
        const choice = event.target.closest('[data-header-action], [data-person-result]');
        if (!choice || !openName) return;
        const {trigger} = widgets[openName];
        const action = choice.dataset.headerAction || 'person';
        close(true);
        try {
            if (action === 'appearance') await service.appearance(trigger);
            else await onAction(action, choice.dataset.personResult, trigger);
        } catch (error) { service.toast(error.message); }
    });

    let lastNotices;
    let lastAvatar;
    function update(ctx) {
        renderMenu();
        const canExplore = enabled('explore'), canFindPeople = enabled('people');
        widgets.search.trigger.closest('.wk-widget').hidden = !canExplore && !canFindPeople;
        widgets.notices.trigger.closest('.wk-widget').hidden = !enabled('notifications');
        field.placeholder = canExplore && canFindPeople ? 'Proyek atau teman' : canExplore ? 'Cari proyek' : 'Cari teman';
        field.setAttribute('aria-label', canExplore && canFindPeople ? 'Cari proyek atau teman' : field.placeholder);
        field.form.action = href(canExplore ? 'explore' : 'people');
        const noticesTitle = moduleLabel('notifications', 'Notifikasi');
        tools.querySelector('#wk-notices-heading').textContent = noticesTitle;
        tools.querySelector('#wk-notices-panel footer span').textContent = moduleLabel('notifications', 'Lihat semua notifikasi');
        widgets.notices.trigger.title = noticesTitle;
        tools.querySelector('[data-admin-entry]').hidden = !ctx.user?.can_administer;
        const name = ctx.user?.name || tools.dataset.name;
        const greeting = header.querySelector('.wk-greeting h1');
        if (greeting) greeting.textContent = 'Halo, ' + name.trim().split(/\s+/u)[0] + '!';
        tools.querySelector('#wk-profile-heading').textContent = name;
        const person = ctx.user || {name};
        const avatarMarkup = avatarContent(person);
        if (lastAvatar !== avatarMarkup) {
            tools.querySelector('.wk-initials').innerHTML = avatarMarkup;
            lastAvatar = avatarMarkup;
        }
        widgets.profile.trigger.setAttribute('aria-label', `Menu profil ${initials(name)}, ${name}`);
        const notices = ctx.notifications;
        const target = tools.querySelector('[data-notices]');
        if (!ctx.noticesLoaded || ctx.notificationError) {
            target.innerHTML = `<p>${esc(ctx.notificationError || 'Memuat notifikasi…')}</p>`;
            lastNotices = null;
            return;
        }
        if (notices === lastNotices) return;
        lastNotices = notices;
        const unread = notices.filter(n => !n.read_at).length;
        widgets.notices.trigger.querySelector('.wk-unread').hidden = unread === 0;
        widgets.notices.trigger.setAttribute('aria-label', unread ? `${noticesTitle}, ${unread} belum dibaca` : noticesTitle);
        target.innerHTML = notices.length ? notices.slice(0,3).map(n =>
            `<article class="wk-note-preview"><b>${esc(n.title)}</b><small>${esc(n.body || '')}</small><small>${esc(dateLabel(n.created_at))}</small></article>`
        ).join('') : '<p>Belum ada notifikasi.</p>';
    }
    return { menu, update };
}
