const assert = require('node:assert/strict');

const sizes = [
    {name: 'mobile', width: 390, height: 844},
    {name: 'tablet', width: 900, height: 900},
    {name: 'desktop', width: 1440, height: 900},
];

async function settleLayout(page) {
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
}

async function checkNavigation(page, size) {
    const side = page.locator('#wk-side');
    const dock = page.locator('#wk-dock');
    const mobile = size.name === 'mobile';
    assert.equal(await side.isVisible(), !mobile, 'Rail/sidebar pada ' + size.width);
    assert.equal(await dock.isVisible(), mobile, 'Dock bawah pada ' + size.width);
    const nav = mobile ? dock : side;
    const geometry = await nav.boundingBox();
    if (mobile) {
        assert.ok(geometry.y + geometry.height >= size.height - 64 && geometry.width > geometry.height,
            'Dock ponsel menempel di bawah');
    } else {
        assert.ok(geometry.x < 64 && geometry.height > geometry.width, 'Navigasi samping di kiri');
        assert.ok(await side.locator('a[href="/app/ai"]').isVisible(), 'AI dapat dicapai langsung dari rail/sidebar');
    }
    assert.ok(await nav.locator('a[aria-current=page]').isVisible(), 'Halaman aktif memiliki aria-current');
    return Math.round(geometry.width);
}

async function checkStickyHeader(page, size, requestedScroll = 480) {
    const header = page.locator('.wk-shell');
    await page.evaluate(() => window.scrollTo(0, 0));
    await settleLayout(page);
    const initial = await header.boundingBox();
    const target = await page.evaluate(distance => {
        const reachable = Math.min(distance, document.scrollingElement.scrollHeight - innerHeight);
        window.scrollTo({top: reachable, behavior: 'instant'});
        return reachable;
    }, requestedScroll);
    await settleLayout(page);
    const atScroll = await header.boundingBox();
    const scroll = await page.evaluate(() => window.scrollY);
    assert.ok(Math.abs(scroll - target) <= 2, 'Jarak scroll aktual sesuai tinggi dokumen pada ' + size.width);
    assert.ok(atScroll && atScroll.y >= -1 && atScroll.y <= Math.max(24, initial.y + 1) &&
        atScroll.y + atScroll.height <= size.height, 'Header tetap terlihat saat digulir pada ' + size.width);
    const hit = await page.locator('#wk-search-toggle').evaluate(el => {
        const rect = el.getBoundingClientRect();
        return el.contains(document.elementFromPoint(rect.left + rect.width / 2, rect.top + rect.height / 2));
    });
    assert.ok(hit, 'Pencarian header tetap menerima input setelah scroll pada ' + size.width);
    return {scroll, top: Math.round(atScroll.y)};
}

async function ensureInViewport(panel, page) {
    const box = await panel.boundingBox();
    const size = page.viewportSize();
    assert.ok(box && box.x >= -1 && box.x + box.width <= size.width + 1 && box.y >= -1 &&
        box.y + box.height <= size.height + 1,
        (await panel.getAttribute('id')) + ' melebihi viewport ' + size.width + '×' + size.height + ': ' + JSON.stringify(box));
}

async function dismissOutside(page, panel) {
    const point = await page.evaluate(() => {
        for (const x of [8, innerWidth / 2, innerWidth - 8]) {
            for (const y of [innerHeight - 80, innerHeight - 120, innerHeight / 2]) {
                const target = document.elementFromPoint(x, y);
                if (target && !target.closest('header,nav,button,a,dialog,input,label,textarea,select')) return {x, y};
            }
        }
        return null;
    });
    assert.ok(point, 'Tersedia area di luar popover');
    await page.mouse.click(point.x, point.y);
    await panel.waitFor({state: 'hidden'});
}

async function checkUtilityDialog(page, toggleId, panelId, pathname) {
    const toggle = page.locator(toggleId);
    const panel = page.locator(panelId);
    await toggle.focus();
    await page.keyboard.press('Enter');
    await panel.waitFor();
    await ensureInViewport(panel, page);
    assert.ok(await panel.evaluate(el => el.matches('dialog:modal')), 'Utilitas membuka dialog native ' + panelId);
    assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
    assert.ok(await panel.locator('a[href="' + pathname + '"]').first().isVisible(),
        'Rute penuh tersedia dalam ' + panelId);
    const trigger = await toggle.boundingBox();
    const popup = await panel.boundingBox();
    if (page.viewportSize().width >= 700) {
        assert.ok(popup.y >= trigger.y && popup.y - trigger.y - trigger.height <= 52,
            'Dialog membuka dekat pemicu dalam header');
    } else {
        assert.ok(page.viewportSize().height - popup.y - popup.height <= 24 && popup.width >= page.viewportSize().width * .85,
            'Dialog tampil sebagai lembar bawah pada ponsel');
    }
    await page.keyboard.press('Tab');
    assert.ok(await panel.evaluate(el => el.contains(document.activeElement)), 'Kontrol dialog dapat dicapai dengan Tab');
    await page.locator('#wk-content').evaluate(el => el.focus());
    assert.ok(await panel.evaluate(el => el.contains(document.activeElement)), 'Fokus tetap di dialog saat terbuka');
    await page.keyboard.press('Escape');
    await panel.waitFor({state: 'hidden'});
    assert.ok(await toggle.evaluate(el => el === document.activeElement), 'Escape mengembalikan fokus ke ' + toggleId);
    await toggle.click();
    const box = await panel.boundingBox();
    assert.ok(box.y >= 3, 'Backdrop dapat dijangkau di atas dialog');
    await page.mouse.click(Math.min(page.viewportSize().width - 1, box.x + 4), box.y - 2);
    await panel.waitFor({state: 'hidden'});
    assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
    assert.ok(await toggle.evaluate(el => el === document.activeElement), 'Backdrop mengembalikan fokus ke ' + toggleId);
}

async function checkSearch(page, query, projectId) {
    const trigger = page.locator('#wk-search-toggle');
    const field = page.locator('#wk-search-field');
    const results = page.locator('#wk-search-results');
    const collapsed = await trigger.boundingBox();
    await trigger.focus();
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.activeElement?.id === 'wk-search-field');
    const opened = await field.boundingBox();
    assert.ok(opened.width >= collapsed.width + 40 && await field.evaluate(el => Boolean(el.closest('.wk-shell'))),
        'Kolom pencarian melebar di dalam header');
    await ensureInViewport(results, page);
    assert.equal(await page.locator('dialog[open]').count(), 0, 'Pencarian tetap di dalam header tanpa modal');
    assert.ok(await results.locator('a[href="/app/ai"]').isVisible(), 'Akses langsung ke AI pada pencarian kosong');
    const calls = ['/api/projects', '/api/people'].map(path => page.waitForResponse(response => {
        const url = new URL(response.url());
        return url.pathname === path && url.searchParams.get('q') === query;
    }));
    await field.fill(query);
    assert.ok((await Promise.all(calls)).every(response => response.ok()), 'Hasil proyek dan orang dapat dimuat');
    const matching = results.locator('a[href*="' + projectId + '"]').first();
    await matching.waitFor();
    assert.ok((await matching.innerText()).toLowerCase().includes(query.toLowerCase()), 'Judul proyek terlihat pada hasil');
    const target = new URL(await matching.getAttribute('href'), page.url());
    assert.equal(target.searchParams.get('project'), projectId, 'Hasil membuka ruang proyek yang dicari');
    await page.keyboard.press('ArrowDown');
    assert.ok(await results.evaluate(el => el.contains(document.activeElement)), 'Panah bawah memfokuskan hasil');
    await page.keyboard.press('Escape');
    await results.waitFor({state: 'hidden'});
    assert.ok(await trigger.evaluate(el => el === document.activeElement));
    await trigger.click();
    await dismissOutside(page, results);
}

async function verifyWorkspaceShell(page) {
    const projects = await page.evaluate(() => window.Kolabriva.api('/api/projects?per_page=1'));
    const project = projects.data?.[0];
    assert.ok(project?.public_id && project.title.length >= 2, 'Fixture memerlukan proyek yang dapat dicari');
    const measures = {};
    for (const size of sizes) {
        await page.setViewportSize({width: size.width, height: size.height});
        await settleLayout(page);
        measures[size.name] = await checkNavigation(page, size);
        const sticky = await checkStickyHeader(page, size);
        assert.ok(sticky.scroll >= 180, 'Dasbor berisi data dapat digulir pada ' + size.width);
        await checkSearch(page, project.title, project.public_id);
        await checkUtilityDialog(page, '#wk-notices-toggle', '#wk-notices-panel', '/app/notifications');
        await checkUtilityDialog(page, '#wk-profile-toggle', '#wk-profile-panel', '/app/settings');
        console.log('Header saat scroll', size.width, sticky.scroll, 'y=' + sticky.top, 'nav=' + measures[size.name]);
    }
    assert.ok(measures.desktop >= measures.tablet + 64, 'Sidebar berlabel desktop lebih lebar dari rail tablet');
    const search = page.locator('#wk-search-toggle');
    const field = page.locator('#wk-search-field');
    await search.click();
    await field.fill(project.title);
    const projectLink = page.locator('#wk-search-results a[href*="' + project.public_id + '"]').first();
    await projectLink.focus();
    await page.keyboard.press('Enter');
    await page.waitForURL(url => url.pathname === '/app/workspace' && url.searchParams.get('project') === project.public_id);
    await page.locator('#wk-content[aria-busy=false]').waitFor();
    const people = await page.evaluate(() => window.Kolabriva.api('/api/people?per_page=1'));
    const person = people[0];
    assert.ok(person?.id && person.name.length >= 2, 'Fixture memerlukan profil yang dapat dicari');
    await search.click();
    await field.fill(person.name);
    const personResult = page.locator('#wk-search-results [data-person-result="' + person.id + '"]');
    await personResult.focus();
    await page.keyboard.press('Enter');
    const profile = page.locator('#shared-dialog:modal');
    await profile.waitFor();
    assert.ok((await profile.innerText()).includes(person.name));
    await page.keyboard.press('Escape');
    await profile.waitFor({state: 'hidden'});
    assert.ok(await search.evaluate(el => el === document.activeElement), 'Fokus kembali dari profil hasil pencarian');
    for (const [name, path] of [['notices', '/app/notifications'], ['profile','/app/settings']]) {
        await page.locator('#wk-' + name + '-toggle').click();
        await page.locator('#wk-' + name + '-panel a[href="' + path + '"]').first().click();
        await page.waitForURL(url => url.pathname === path);
        await page.locator('#wk-content[aria-busy=false]').waitFor();
    }
    await page.locator('#wk-search-toggle').click();
    await field.fill(project.title);
    await field.press('Enter');
    await page.waitForURL(url => url.pathname === '/app/explore' && url.searchParams.get('q') === project.title);
    await page.locator('#wk-content[aria-busy=false]').waitFor();
    await page.locator('#wk-side a[href="/app/ai"]').click();
    await page.waitForURL(url => url.pathname === '/app/ai');
    await page.locator('#wk-chat-form textarea').waitFor();
    await page.locator('#wk-side a[href="/app"][aria-label="Beranda"]').click();
    const preset = page.locator('[data-dashboard-section=ai] a[href*="mulai=kerangka"]');
    let sent = 0;
    const guard = async route => {
        sent++;
        await route.fulfill({status: 422, json: {message: 'Uji draf'}});
    };
    await page.route('**/api/ai/chat', guard);
    try {
        await preset.click();
        await page.waitForURL(url => url.pathname === '/app/ai' && url.searchParams.get('mulai') === 'kerangka');
        const draft = page.locator('#wk-chat-form textarea');
        await draft.waitFor();
        assert.match(await draft.inputValue(), /kerangka/i);
        assert.ok(await draft.isEditable());
        assert.equal(sent, 0, 'Preset menghasilkan draf untuk ditinjau sebelum pengiriman ke AI');
    } finally {
        await page.unroute('**/api/ai/chat', guard);
    }
}

module.exports = {sizes, checkStickyHeader, verifyWorkspaceShell};
