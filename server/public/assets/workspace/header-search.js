import { esc, href, icon, lists } from './ui.js';
import { enabled, moduleLabel } from './modules.js';

const minLength = 2;
const limit = 3;

function resultLink(label, target, symbol, detail = '', extraClass = '') {
    return `<a class="wk-result ${extraClass}" href="${esc(target)}">${icon(symbol)}<span>${esc(label)}${detail ? '<small>' + esc(detail) + '</small>' : ''}</span></a>`;
}

function group(title, content) {
    return `<section class="wk-result-group"><h3>${esc(title)}</h3>${content}</section>`;
}

function shortcuts() {
    const items = [['ai','Studio AI','spark'], ['explore','Jelajahi proyek','compass'], ['people','Temukan teman','people']];
    return group('Akses cepat', items.filter(([key]) => enabled(key)).map(([key,label,symbol]) =>
        resultLink(moduleLabel(key,label), href(key), symbol)).join(''));
}

export function initializeHeaderSearch({ field, results, status, api }) {
    let timer;
    let request;
    let currentQuery = 0;

    function cancel() {
        clearTimeout(timer);
        currentQuery++;
        request?.abort();
        request = null;
    }
    function paint(content, message = '') {
        if (results.contains(document.activeElement)) field.focus({preventScroll: true});
        results.innerHTML = content;
        status.textContent = message;
    }
    function update() {
        cancel();
        const value = field.value.trim();
        if (value.length < minLength) {
            paint(shortcuts(), value ? 'Ketik sedikitnya dua karakter.' : '');
            return;
        }
        const sequence = currentQuery;
        paint('<div class="wk-search-loading" aria-hidden="true"><i></i><i></i></div>', 'Sedang mencari…');
        timer = setTimeout(async () => {
            const controller = new AbortController();
            request = controller;
            const timeout = setTimeout(() => controller.abort(), 8000);
            const params = new URLSearchParams({q: value, per_page: String(limit)});
            const [projects, people] = await Promise.allSettled([
                enabled('explore') ? api('/api/projects?' + params, {signal: controller.signal}) : {data:[]},
                enabled('people') ? api('/api/people?' + params, {signal: controller.signal}) : [],
            ]).finally(() => clearTimeout(timeout));
            if (sequence !== currentQuery) return;
            const projectRows = projects.status === 'fulfilled' ? projects.value.data : [];
            const personRows = people.status === 'fulfilled' ? people.value : [];
            const groups = [];
            if (projectRows.length) groups.push(group(moduleLabel('explore','Proyek'), projectRows.slice(0, limit).map(p =>
                resultLink(p.title, href('workspace', {project: p.public_id}), 'folder', lists.categories[p.category] || 'Proyek kampus')
            ).join('')));
            if (personRows.length) groups.push(group(moduleLabel('people','Teman'), personRows.slice(0, limit).map(p =>
                `<button type="button" class="wk-result" data-person-result="${esc(p.id)}">${icon('user')}<span>${esc(p.name)}<small>${esc(p.profile?.study_program || p.study_program || 'Anggota kampus')}</small></span></button>`
            ).join('')));
            const count = projectRows.length + personRows.length;
            const message = [projects, people].some(item => item.status === 'rejected')
                ? 'Sebagian hasil belum dapat dimuat. Coba cari lagi.'
                : count ? `${count} hasil ditampilkan.` : 'Belum ada hasil. Coba nama atau kata kunci lain.';
            const all = (enabled('explore') ? resultLink(moduleLabel('explore','Semua hasil proyek'), href('explore', {q: value}), 'compass', '', 'wk-result-all') : '') +
                (enabled('people') ? resultLink(moduleLabel('people','Semua hasil teman'), href('people', {q: value}), 'people', '', 'wk-result-all') : '');
            paint(groups.join('') + '<footer>' + all + '</footer>', message);
        }, 250);
    }

    function onArrow(event) {
        if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        const choices = [...results.querySelectorAll('a[href], button')];
        if (!choices.length) return;
        const index = choices.indexOf(document.activeElement);
        const destination = event.key === 'ArrowDown'
            ? choices[(index + 1) % choices.length]
            : index === 0 ? field : choices[index < 0 ? choices.length - 1 : index - 1];
        event.preventDefault();
        destination.focus();
    }
    field.addEventListener('input', update);
    field.addEventListener('keydown', onArrow);
    results.addEventListener('keydown', onArrow);
    function reset() {
        cancel();
        field.value = '';
        results.replaceChildren();
        status.textContent = '';
    }
    return {update, reset};
}
