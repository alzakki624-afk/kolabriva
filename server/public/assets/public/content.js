const destinations = {
    'landing-scenarios': '#jelajahi',
    'landing-workflow': '#cara-kerja',
    'landing-audience': '#pengguna',
};

function make(tag, text, className) {
    const el = document.createElement(tag);
    if (text) el.textContent = text;
    if (className) el.className = className;
    return el;
}

function localPath(value) {
    if (typeof value !== 'string' || !value.startsWith('/')) return null;
    try {
        const url = new URL(value, location.origin);
        return url.origin === location.origin ? url.pathname + url.search + url.hash : null;
    } catch { return null; }
}

function link(item) {
    const href = localPath(item.href);
    if (!href) return null;
    const anchor = make('a', item.label || item.title);
    anchor.href = href;
    return anchor;
}

function image(item) {
    const url = localPath(item.image_url);
    if (!url) return null;
    const img = make('img', '', 'pub-content-photo');
    img.alt = item.image_alt_text || '';
    img.loading = 'lazy';
    img.src = url;
    return img;
}

function applyHero(item) {
    const hero = document.querySelector('.pub-hero');
    if (item.title) hero.querySelector('h1').textContent = item.title;
    if (item.body) {
        const copy = hero.querySelector('.pub-hero-description');
        copy.textContent = item.body;
        copy.classList.add('pub-campus-copy');
    }
    const cta = hero.querySelector('.pub-hero-cta');
    if (localPath(item.href)) cta.href = localPath(item.href);
    if (item.label) {
        const arrow = cta.querySelector('[aria-hidden]');
        cta.replaceChildren(item.label);
        if (arrow) cta.append(arrow);
    }
    if (localPath(item.image_url)) hero.querySelector('.pub-hero-photo').src = localPath(item.image_url);
}

function applyContent(items) {
    const main = document.querySelector('#konten');
    const additions = make('section', '', 'pub-campus-updates');
    additions.setAttribute('aria-label', 'Informasi kampus');
    const menu = make('details', '', 'pub-campus-menu');
    menu.append(make('summary', 'Dari kampus'));
    const links = make('div', '', 'glass');
    menu.append(links);
    for (const item of items) {
        if (item.kind === 'hero') {
            applyHero(item);
        } else if (item.kind === 'navigation') {
            const anchor = link(item);
            if (!anchor) continue;
            links.append(anchor);
            document.querySelector('#public-navigation').append(anchor.cloneNode(true));
        } else if (item.kind === 'section') {
            if (item.slot === 'auth-illustration' || item.slot.startsWith('workspace-')) continue;
            const selector = Object.hasOwn(destinations, item.slot) ? destinations[item.slot] : null;
            const target = selector && main.querySelector(selector + ' .pub-section-heading');
            const container = target || make('article', '', 'pub-content-card glass glass-optical');
            const title = target ? target.querySelector('h2') : make('h2');
            if (item.title) title.textContent = item.title;
            if (!target) container.append(title);
            if (item.body) {
                const body = container.querySelector('p') || make('p');
                body.textContent = item.body;
                body.classList.add('pub-campus-copy');
                if (!body.isConnected && !body.parentElement) container.append(body);
            }
            const photo = image(item);
            const action = link(item);
            if (photo) (target ? target.parentElement : container).append(photo);
            if (action) container.append(action);
            if (!target) additions.append(container);
        }
    }
    if (links.childElementCount) document.querySelector('.pub-primary-links').append(menu);
    if (additions.childElementCount) main.append(additions);
}

// The original landing remains usable while the published campus content is retrieved.
const landing = document.querySelector('.pub-landing');
const authScene = document.querySelector('.pub-auth-scene');
if (landing || authScene) {
    fetch('/api/public/content', {headers: {Accept:'application/json'}, credentials:'omit'})
        .then(response => response.ok ? response.json() : null)
        .then(result => {
            if (!Array.isArray(result?.data)) return;
            if (landing) return applyContent(result.data);
            const slot = result.data.find(item => item.kind === 'section' && item.slot === 'auth-illustration');
            if (!slot) return;
            const url = localPath(slot.image_url);
            if (url) for (const el of authScene.querySelectorAll('.pub-planner-art,.pub-pass-cover img')) {
                el.src = url;
                el.dataset.campusImage = '';
            }
            if (slot.title) authScene.querySelector('.pub-pass-details strong').textContent = slot.title;
            if (slot.body) authScene.querySelector('.pub-pass-details small').textContent = slot.body;
        })
        .catch(() => {});
}
