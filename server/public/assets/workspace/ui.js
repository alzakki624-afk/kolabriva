import { enabled, moduleLabel } from './modules.js';

export const service = window.Kolabriva;
export const esc = (value = '') =>
    String(value ?? '').replace(
        /[&<>"']/g,
        (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char],
    );
export const key = (value) => encodeURIComponent(String(value ?? ''));
export const same = (a, b) => a != null && b != null && String(a) === String(b);
export const query = new URLSearchParams(location.search);
export const sections = {
    overview: ['Ringkasan', 'home'],
    explore: ['Jelajahi proyek', 'compass'],
    projects: ['Proyek saya', 'folder'],
    people: ['Teman', 'people'],
    ai: ['Asisten AI', 'spark'],
    portfolio: ['Portofolio', 'layers'],
    notifications: ['Notifikasi', 'bell'],
    settings: ['Pengaturan', 'sliders'],
    features: ['Fitur kampus', 'grid'],
    workspace: ['Ruang proyek', 'folder'],
};
const paths = {
    home: 'M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z',
    grid: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    folder: 'M3 7V5a1 1 0 0 1 1-1h5l2 3h9a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z',
    people: 'M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M18 15a4 4 0 0 1 3 4v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0m4-3a4 4 0 0 1 0 7',
    spark: 'm13 2 1.9 6.1L21 10l-6.1 1.9L13 18l-1.9-6.1L5 10l6.1-1.9zM5 15l.9 2.1L8 18l-2.1.9L5 21l-.9-2.1L2 18l2.1-.9z',
    layers: 'm12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5',
    bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 8-3 10h18c0-2-3-3-3-10M10 21h4',
    sliders: 'M4 7h6m4 0h6M4 17h10m4 0h2M10 4v6m6 4v6',
    compass: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Zm-6-4-2.5 5.5L8 16l2.5-5.5Z',
    search: 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Zm-2 5 6 6',
    calendar: 'M4 5h16v16H4zM4 10h16M8 2v6m8-6v6',
    plus: 'M12 5v14M5 12h14',
    arrow: 'M5 12h14m-6-6 6 6-6 6',
    diagonal: 'M6 18 18 6M6 6h12v12',
    chevron: 'm9 5 7 7-7 7',
    down: 'm6 9 6 6 6-6',
    menu: 'M3 7h18M3 12h18M3 17h18',
    check: 'm3 12 6 6L21 6',
    clock: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM12 6v6l4 2',
    mail: 'M3 5h18v14H3zM3 6l9 7 9-7',
    logout: 'M10 3H4v18h6m5-15 6 6-6 6m6-6H9',
    book: 'M12 5C9 3 5 3 2 4v15c3-1 7-1 10 1 3-2 7-2 10-1V4c-3-1-7-1-10 1Zm0 0v15',
    edit: 'm4 16 10-10 4 4L8 20l-5 1zM16 4l2-2 4 4-2 2',
    link: 'M8 16l8-8m-3 0 3-3a4 4 0 0 1 6 6l-3 3m-8 2-3 3a4 4 0 0 1-6-6l3-3',
    chart: 'M3 19h18M6 15v-4m6 4V4m6 11V8',
    file: 'M5 2h9l5 5v15H5zM14 2v6h5M8 13h8m-8 4h6',
    trash: 'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
    user: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm4 14v-2a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5v2',
    send: 'M2 4 22 12 2 20l4-8Zm4 8h16',
    badge: 'm12 2 3 2 4 1 1 4 2 3-2 3-1 4-4 1-3 2-3-2-4-1-1-4-2-3 2-3 1-4 4-1Zm-5 10 3 3 6-6',
};
export function icon(name) {
    return `<svg class="wk-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="${paths[name] || paths.folder}"/></svg>`;
}
export function href(section, params = {}) {
    const search = new URLSearchParams(Object.entries(params).filter(([, v]) => v != null && v !== ''));
    return `/app${section === 'overview' ? '' : '/' + section}${search.size ? '?' + search : ''}`;
}
export function link(section, text, name = '', classes = 'wk-button', params = {}) {
    if (!enabled(section)) return '';
    return `<a class="${classes}" href="${esc(href(section, params))}">${name ? icon(name) : ''}${esc(text)}</a>`;
}
const actionModules = { create: 'projects', 'draft-response': 'projects', 'ai-tasks': 'ai', 'preview-profile': 'people' };
export function button(action, text, name = '', classes = 'wk-button', value = '') {
    if (!enabled(actionModules[action])) return '';
    return `<button type="button" class="${classes}" data-wk="${action}" data-value="${esc(value)}">${name ? icon(name) : ''}${esc(text)}</button>`;
}
export function iconButton(action, title, name) {
    return `<button type="button" data-wk="${action}" class="wk-round" aria-label="${esc(title)}" title="${esc(title)}">${icon(name)}</button>`;
}
export function node(markup) {
    const wrapper = document.createElement('div');
    wrapper.className = 'wk-dialog';
    wrapper.innerHTML = markup;
    return wrapper;
}
export function dialog(title, markup, trigger) {
    return service.dialog(title, node(markup), trigger);
}
export function initials(name) {
    return (name || '?')
        .trim()
        .split(/\s+/u)
        .slice(0, 2)
        .map((part) => Array.from(part)[0])
        .join('')
        .toLocaleUpperCase('id');
}
export function avatarContent(person) {
    let image = '';
    if (typeof person?.avatar_url === 'string' && person.avatar_url.trim()) {
        try {
            const url = new URL(person.avatar_url, location.origin);
            if (url.origin === location.origin && url.protocol === location.protocol) {
                image = `<img data-avatar-image src="${esc(url.href)}" alt="" decoding="async" draggable="false">`;
            }
        } catch {}
    }
    return esc(initials(person?.name)) + image;
}
export function avatar(person, index = 0) {
    return `<span class="wk-avatar wk-tone-${Number(index) % 4}" data-avatar-user="${esc(person?.id)}" aria-hidden="true">${avatarContent(person)}</span>`;
}
export function dateLabel(date, options = { day: 'numeric', month: 'short' }) {
    if (!date) return '';
    const parsed = new Date(String(date).length === 10 ? date + 'T12:00:00+07:00' : date);
    return Number.isNaN(parsed.getTime())
        ? ''
        : parsed.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta', ...options });
}
export const dateKey = (date) =>
    new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);
export function tags(values = []) {
    return `<div class="wk-tags">${(values || []).map((tag) => `<span>${esc(tag)}</span>`).join('')}</div>`;
}
export function empty(title, message, action = '') {
    return `<div class="wk-empty"><b>${esc(title)}</b><p>${esc(message)}</p>${action}</div>`;
}
export function heading(title, sub = '', action = '', parent = 'overview') {
    const breadcrumb = parent === 'overview' ? 'Ruang kerja' : moduleLabel(parent, sections[parent][0]);
    return `<header class="wk-heading"><div>${link(parent, breadcrumb, sections[parent][1], 'wk-crumb')}<h1>${esc(title)}</h1>${sub ? `<p>${esc(sub)}</p>` : ''}</div>${action}</header>`;
}
export const panel = (title, content, action = '') =>
    `<section class="wk-panel glass"><header class="wk-panel-head"><h2>${esc(title)}</h2>${action}</header>${content}</section>`;
export function paging(page, section, params = {}) {
    if (!page || page.last_page < 2) return '';
    return `<nav class="wk-pagination" aria-label="Halaman">${page.current_page > 1 ? link(section, 'Sebelumnya', '', 'wk-button', { ...params, page: page.current_page - 1 }) : ''}<span>Halaman ${Number(page.current_page)} dari ${Number(page.last_page)}</span>${page.current_page < page.last_page ? link(section, 'Berikutnya', '', 'wk-button', { ...params, page: page.current_page + 1 }) : ''}</nav>`;
}
export function options(map, value = '') {
    return Object.entries(map)
        .map(
            ([k, v]) =>
                `<option value="${esc(k)}"${same(k, value) ? ' selected' : ''}>${esc(v)}</option>`,
        )
        .join('');
}
export function field(title, name, attrs = '', val = '', type = 'text') {
    return `<label class="wk-field">${esc(title)}<input type="${type}" name="${name}" value="${esc(val)}" ${attrs}></label>`;
}
export function area(title, name, attrs = '', val = '') {
    return `<label class="wk-field">${esc(title)}<textarea name="${name}" rows="3" ${attrs}>${esc(val)}</textarea></label>`;
}
export function select(title, name, map, value) {
    return `<label class="wk-field">${esc(title)}<select name="${name}">${options(map, value)}</select></label>`;
}
export const csv = (text) => [
    ...new Set(
        String(text || '')
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean),
    ),
];
export function formDialog(title, content, submitText, onSubmit, trigger) {
    const wrap = node(
        `<form class="wk-form">${content}<div role="alert" tabindex="-1" class="wk-error"></div><button class="wk-button wk-primary" type="submit">${esc(submitText)}</button></form><div role="status" class="wk-form-status"></div>`,
    );
    const form = wrap.querySelector('form');
    const status = wrap.querySelector('.wk-form-status');
    const errorBox = form.querySelector('[role=alert]');
    const fieldErrors = new Map();
    form.onsubmit = async (event) => {
        event.preventDefault();
        const submit = form.querySelector('[type=submit]');
        if (submit.disabled) return;
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
        status.textContent = 'Sedang memproses…';
        submit.textContent = 'Memproses…';
        for (const [input, message] of fieldErrors) {
            input.removeAttribute('aria-invalid');
            const rest = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== message.id);
            if (rest.length) input.setAttribute('aria-describedby', rest.join(' '));
            else input.removeAttribute('aria-describedby');
            message.remove();
        }
        fieldErrors.clear();
        errorBox.textContent = '';
        try {
            await onSubmit(Object.fromEntries(new FormData(form)), form);
        } catch (e) {
            const unmapped = [];
            for (const [name, messages] of Object.entries(e.errors || {})) {
                const input = form.elements.namedItem(name) ?? form.elements.namedItem(name.split('.')[0]);
                const text = Array.isArray(messages) ? messages.join(' ') : String(messages);
                if (!(input instanceof HTMLElement)) {
                    unmapped.push(text);
                    continue;
                }
                if (fieldErrors.has(input)) continue;
                const message = document.createElement('small');
                message.className = 'wk-error';
                message.id = 'wk-validation-' + fieldErrors.size;
                message.textContent = text;
                input.after(message);
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), message.id].filter(Boolean).join(' '));
                fieldErrors.set(input, message);
            }
            errorBox.textContent = unmapped.join(' ') || (fieldErrors.size ? 'Periksa isian yang ditandai.' : e.message);
            (fieldErrors.keys().next().value ?? errorBox).focus();
        } finally {
            form.removeAttribute('aria-busy');
            status.textContent = '';
            submit.disabled = false;
            submit.textContent = submitText;
        }
    };
    service.dialog(title, wrap, trigger);
    return form;
}
export const projectHref = (id) => href('workspace', { project: id });
export const currentPage = () => Math.max(1, parseInt(query.get('page'), 10) || 1);
export const lists = {
    categories: {
        design: 'Desain',
        technology: 'Teknologi',
        business: 'Bisnis',
        media: 'Media',
        research: 'Riset',
        event: 'Acara',
        education: 'Pendidikan',
        other: 'Lainnya',
    },
    types: {
        collaboration: 'Kolaborasi',
        paid: 'Berbayar',
        organization: 'Organisasi',
        research: 'Penelitian',
    },
    modes: { remote: 'Daring', hybrid: 'Hibrida', on_site: 'Di lokasi' },
    statuses: { open: 'Membuka tim', in_progress: 'Berjalan', completed: 'Selesai' },
    tasks: {
        todo: 'Belum mulai',
        in_progress: 'Dikerjakan',
        review: 'Ditinjau',
        blocked: 'Terhambat',
        done: 'Selesai',
    },
};

export async function saveChanges(ctx, url, method, body, message) {
    await service.api(url, { method, body });
    service.closeDialog();
    service.toast(message);
    await ctx.refresh();
}
