const defaults = new Map([
    ['ai', 'Studio AI'], ['explore', 'Jelajahi proyek'], ['projects', 'Proyek saya'],
    ['people', 'Teman'], ['portfolio', 'Portofolio'], ['features', 'Fitur kampus'],
    ['notifications', 'Notifikasi'],
]);

const host = document.getElementById('workspace');
const administrator = host?.dataset.moduleAdmin === '1';
let entries;

function setCatalog(rows) {
    entries = new Map(Object.values(rows).filter(row => defaults.has(row.key)).map(row => [row.key, row]));
}
if (host?.hasAttribute('data-module-catalog')) setCatalog(JSON.parse(host.dataset.moduleCatalog));

export async function loadModules(api) {
    if (!entries) setCatalog((await api('/api/modules')).data);
}
export function enabled(key) {
    if (key === 'workspace') return enabled('explore') || enabled('projects');
    return !defaults.has(key) || administrator || (entries ? entries.get(key)?.enabled === true : true);
}
export function moduleLabel(key, fallback = defaults.get(key)) {
    const title = entries?.get(key)?.title;
    return title && title !== defaults.get(key) ? title : fallback;
}
export function moduleDescription(key, fallback = '') {
    return entries?.get(key)?.description ?? fallback;
}
export function moduleEntry(key) {
    return entries?.get(key);
}
export function enabledModules() {
    if (!entries) return [...defaults.keys()];
    return [...entries.values()]
        .filter(row => enabled(row.key))
        .sort((a,b) => a.position - b.position || a.key.localeCompare(b.key))
        .map(row => row.key);
}
