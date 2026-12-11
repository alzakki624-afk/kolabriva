const assert = require('node:assert/strict');
const {recordDashboardLoading, verifyDashboardLoaded} = require('./dashboard-geometry.cjs');

async function verifyAuthOrder(page, base, route) {
    await page.goto(base + route);
    const form = page.locator('[data-auth-form]');
    const selectors = route === '/register'
        ? ['[name=invite_code]', '[name=terms_accepted]', '[name=name]', '[name=email]', '[name=password]', '[name=password_confirmation]']
        : ['[name=email]', '[name=password]', '[name=remember]'];
    selectors.push('button[type=submit]', '[data-google]');
    for (const width of [390, 900, 1440]) {
        await page.setViewportSize({width, height: 900});
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
        const controls = await form.evaluate((form, selectors) => {
            const nodes = selectors.map(s => form.querySelector(s));
            return nodes.map((node, i) => ({
                visible: node?.getBoundingClientRect().height > 0,
                follows: i === 0 || Boolean(nodes[i - 1].compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING),
                top: node.getBoundingClientRect().top,
            }));
        }, selectors);
        assert.ok(controls.every((c, i) => c.visible && c.follows && (i === 0 || c.top >= controls[i - 1].top - 1)),
            route + ' urutan visual dan DOM formulir pada ' + width);
        await form.locator(selectors[0]).focus();
        const visited = [];
        for (let i = 0; i < 35 && visited.length < selectors.length; i++) {
            const index = await form.evaluate((form, selectors) => selectors.findIndex(s => form.querySelector(s) === document.activeElement), selectors);
            if (index >= 0) visited.push(index);
            if (visited.length < selectors.length) await page.keyboard.press('Tab');
        }
        assert.deepEqual(visited, selectors.map((_, i) => i), route + ' urutan Tab pada ' + width);
        const sheet = await page.locator('.pub-auth-sheet').boundingBox();
        const artwork = await page.locator('.pub-project-pass').boundingBox();
        assert.ok(artwork && sheet, route + ' memuat ilustrasi dan formulir');
        if (width < 1024) {
            assert.ok(artwork.y < sheet.y - 32 && artwork.x < sheet.x + sheet.width &&
                artwork.x + artwork.width > sheet.x, route + ' ilustrasi di atas formulir pada ' + width);
            if (width < 640) assert.ok(artwork.y + artwork.height > sheet.y, route + ' ilustrasi bertumpuk di balik kaca');
        } else {
            assert.ok(artwork.x + artwork.width <= sheet.x + 1, route + ' ilustrasi di kiri formulir desktop');
        }
        const password = form.locator('[name=password]');
        const eye = form.locator('[data-eye]').first();
        await password.focus();
        await page.keyboard.press('Tab');
        assert.ok(await eye.evaluate(el => el === document.activeElement));
        await page.keyboard.press('Space');
        assert.equal(await password.getAttribute('type'), 'text');
        assert.equal(await eye.getAttribute('aria-pressed'), 'true');
        await page.keyboard.press('Enter');
        assert.equal(await password.getAttribute('type'), 'password');
        assert.equal(await eye.getAttribute('aria-pressed'), 'false');
    }
}

// Hold a real browser request until the pending state has been inspected. Mutating calls are fulfilled locally.
async function pauseRequest(page, pattern, method, inspect, response) {
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    let count = 0;
    const pending = new Set();
    let routeError;
    const handler = route => {
        const handled = (async () => {
            if (route.request().method() !== method) return route.continue();
            count++;
            await gate;
            if (response) await route.fulfill(response);
            else await route.continue();
        })().catch(error => { routeError ||= error; });
        pending.add(handled);
        return handled.finally(() => pending.delete(handled));
    };
    await page.route(pattern, handler);
    try {
        await inspect(() => release());
        assert.equal(count, 1, 'Jumlah permintaan ' + method + ' ' + pattern);
    } finally {
        release();
        await Promise.all([...pending]);
        await page.unroute(pattern, handler);
    }
    if (routeError) throw routeError;
}

async function verifyPlaceholder(page, selector, description, minimumPieces = 3) {
    const placeholder = page.locator(selector);
    await placeholder.waitFor({state: 'visible'});
    const metrics = await placeholder.evaluate(el => {
        const pieces = [...el.querySelectorAll('*')].filter(node => {
            const r = node.getBoundingClientRect();
            return r.width > 8 && r.height > 3;
        }).length;
        const rotation = document.getAnimations().some(animation =>
            /spin|rotate/i.test(animation.animationName || '') ||
            animation.effect?.getKeyframes().some(frame => /rotate(?:X|Y|Z|3d)?\(/i.test(frame.transform || '')));
        return {pieces, rotation, overflow: document.documentElement.scrollWidth - innerWidth};
    });
    assert.ok(metrics.pieces >= minimumPieces, description + ' menampilkan bentuk konten yang sedang dimuat');
    assert.equal(metrics.rotation, false, description + ' tidak menggunakan indikator berputar');
    assert.ok(metrics.overflow <= 1, description + ' skeleton meluap');
    return placeholder;
}

async function verifyPublicPlaceholders(page, base) {
    await page.emulateMedia({reducedMotion: 'no-preference'});
    try {
        await page.goto(base);
        const hero = await page.locator('.pub-hero-photo').evaluate(img => img.currentSrc || img.src);
        await pauseRequest(page, hero, 'GET', async release => {
            const imageRequested = page.waitForRequest(req => req.url() === hero);
            await page.goto(base, {waitUntil: 'domcontentloaded'});
            await imageRequested;
            const skeleton = await verifyPlaceholder(page, '[data-skeleton=landing]', 'Landing', 2);
            assert.equal(await skeleton.getAttribute('aria-hidden'), 'true');
            assert.ok(await page.getByRole('heading', {level: 1}).isVisible());
            release();
            await skeleton.waitFor({state: 'hidden'});
        });
        for (const width of [390, 900, 1440]) {
            await page.setViewportSize({width, height: 900});
            await page.evaluate(() => window.scrollTo(0, 400));
            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
            const header = await page.locator('.pub-header').boundingBox();
            assert.ok(header && header.y >= -1 && header.y <= 24, 'Header publik tetap terlihat pada ' + width);
            const toggle = page.locator('[data-public-menu]');
            if (width < 1024) {
                const menu = page.locator('#public-navigation');
                await toggle.focus();
                await page.keyboard.press('Enter');
                await menu.waitFor();
                await page.keyboard.press('Tab');
                assert.ok(await menu.evaluate(el => el.contains(document.activeElement)));
                await page.keyboard.press('Escape');
                await menu.waitFor({state: 'hidden'});
                assert.ok(await toggle.evaluate(el => el === document.activeElement));
            } else {
                assert.ok(await page.locator('.pub-primary-links a[href="#jelajahi"]').first().isVisible());
            }
        }
        const id = 'dc91eb72-0665-4305-a84e-87da0a3c8c9f';
        await pauseRequest(page, '**/api/public/portfolio/' + id, 'POST', async release => {
            await page.goto(base + '/karya/' + id + '#' + 'a'.repeat(64), {waitUntil: 'domcontentloaded'});
            const skeleton = await verifyPlaceholder(page, '[data-skeleton=portfolio-share]', 'Karya publik');
            release();
            await skeleton.waitFor({state: 'hidden'});
            await page.getByRole('heading', {name: 'Karya browser sintetis'}).waitFor();
        }, {json: {title: 'Karya browser sintetis', description: 'Deskripsi uji', skills: ['Desain'], verification_status: 'unverified'}});
    } finally {
        await page.emulateMedia({reducedMotion: 'reduce'});
    }
}

async function verifyForgotPassword(page, base) {
    await page.goto(base + '/forgot-password');
    const form = page.locator('[data-auth-form=forgot]');
    const email = form.locator('[name=email]');
    const submit = form.locator('[type=submit]');
    await email.fill('qa@example.test');
    await pauseRequest(page, '**/forgot-password', 'POST', async release => {
        const sent = page.waitForRequest(req => req.url().endsWith('/forgot-password') && req.method() === 'POST');
        await submit.click();
        await sent;
        assert.equal(await form.getAttribute('aria-busy'), 'true');
        assert.ok(await submit.isDisabled());
        assert.ok((await form.locator('[role=status]').innerText()).trim());
        await form.evaluate(el => el.requestSubmit());
        release();
        await page.waitForFunction(() => document.querySelector('[name=email]').getAttribute('aria-invalid') === 'true');
        assert.ok(await email.evaluate(el => el === document.activeElement));
        assert.ok((await form.locator('[role=alert]').innerText()).trim());
        assert.ok(await submit.isEnabled());
    }, {status: 422, json: {message: 'Periksa email.', errors: {email: ['Alamat surel perlu diperiksa.']}}});
}

async function navigateWithSkeleton(page, base, route) {
    const section = new URL(route, base).pathname.split('/')[2] || 'overview';
    const apiPath = section === 'overview' ? '/api/dashboard' : '/api/user';
    await page.emulateMedia({reducedMotion: 'no-preference'});
    try {
        await pauseRequest(page, url => url.pathname === apiPath, 'GET', async release => {
            const called = page.waitForRequest(req => new URL(req.url()).pathname === apiPath);
            const navigation = await page.goto(base + route, {waitUntil: 'domcontentloaded'});
            assert.equal(navigation.status(), 200, route);
            assert.ok((await navigation.text()).includes('data-skeleton="' + section + '"'), section + ' tidak memiliki skeleton awal');
            await called;
            await verifyPlaceholder(page, '#wk-content[aria-busy=true] [data-skeleton="' + section + '"]', section);
            const previous = page.viewportSize();
            const snapshots = section === 'overview' ? await recordDashboardLoading(page) : [];
            release();
            await page.locator('#wk-content[aria-busy=false]').waitFor();
            assert.equal(await page.locator('#wk-content [data-skeleton]').count(), 0, section);
            if (snapshots.length) {
                const duplicate = await page.evaluate(() => performance.getEntriesByType('resource').some(({name}) => {
                    const url = new URL(name);
                    return url.pathname === '/api/projects' && url.searchParams.get('per_page') === '4';
                }));
                assert.equal(duplicate, false, 'Daftar proyek awal menggunakan snapshot dasbor tanpa permintaan kedua');
                await verifyDashboardLoaded(page, snapshots);
                await page.setViewportSize(previous);
            }
        });
    } finally {
        await page.emulateMedia({reducedMotion: 'reduce'});
    }
}

async function verifyDashboardAccessibility(page) {
    for (const width of [390, 900, 1440]) {
        await page.setViewportSize({width, height: 900});
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
        const period = await page.locator('#wk-period').boundingBox();
        assert.ok(period && period.width >= 44 && period.height >= 44, 'Area tekan periode aktivitas pada ' + width);
        assert.equal(await page.getByRole('heading', {level: 1}).count(), 1);
        assert.equal(await page.getByRole('main').count(), 1);
        const ai = page.locator('#wk-content [data-dashboard-section=ai]');
        assert.ok(await ai.locator('h2').isVisible(), 'Judul AI dapat diakses pada ' + width);
        assert.ok(await ai.locator('a[href^="/app/ai"]').first().isVisible(), 'Aksi utama AI pada ' + width);
        assert.equal(await page.locator('#wk-content [data-dashboard-section]').first().getAttribute('data-dashboard-section'), 'ai');
    }
}

async function verifyDashboardKeyboard(page) {
    const today = page.locator('[data-wk=day][aria-pressed=true]');
    const initial = await today.getAttribute('data-value');
    const other = await page.locator('[data-wk=day][aria-pressed=false]').first().getAttribute('data-value');
    for (const date of [other, initial]) {
        const day = page.locator('[data-wk=day][data-value="' + date + '"]');
        await day.focus();
        await page.keyboard.press('Space');
        assert.equal(await today.getAttribute('data-value'), date, 'Tanggal dipilih melalui keyboard');
        assert.ok(await day.evaluate(el => el === document.activeElement));
    }
    const agenda = page.locator('[data-wk=agenda]');
    await agenda.focus();
    await page.keyboard.press('Enter');
    await page.locator('#shared-dialog[open]').waitFor();
    await page.keyboard.press('Escape');
    assert.ok(await agenda.evaluate(el => el === document.activeElement));
    const period = page.locator('#wk-period');
    await agenda.press('Enter');
    await page.locator('#shared-dialog[open]').waitFor();
    // Move on from the agenda before the browser dispatches its queued close event.
    await period.evaluate(async control => {
        const dialog = document.querySelector('#shared-dialog');
        const closed = new Promise(resolve => dialog.addEventListener('close', resolve, {once: true}));
        window.Kolabriva.closeDialog();
        control.focus();
        await closed;
    });
    assert.ok(await period.evaluate(el => el === document.activeElement), 'Dialog yang ditutup mempertahankan fokus berikutnya');
    await pauseRequest(page, url => url.pathname === '/api/dashboard' && url.searchParams.get('days') === '14',
        'GET', async release => {
            const requested = page.waitForRequest(req => new URL(req.url()).searchParams.get('days') === '14');
            await page.keyboard.press('ArrowDown');
            await requested;
            assert.equal(await page.locator('#wk-content').getAttribute('aria-busy'), 'true');
            release();
            await page.locator('#wk-content[aria-busy=false]').waitFor();
            assert.equal(await period.inputValue(), '14');
            assert.ok(await period.evaluate(el => el === document.activeElement), 'Fokus periode setelah data baru tampil');
        });
}

async function verifyPendingPreferences(page) {
    const trigger = page.locator('#wk-content [data-appearance]').first();
    const modal = page.locator('#shared-dialog');
    await trigger.click();
    await pauseRequest(page, '**/api/preferences', 'PUT', async release => {
        const sent = page.waitForRequest(req => req.url().endsWith('/api/preferences') && req.method() === 'PUT');
        await modal.locator('[data-save]').click();
        await sent;
        assert.ok(await modal.locator('[data-save]').isDisabled());
        await page.keyboard.press('Escape');
        const bounds = await modal.boundingBox();
        const outside = bounds.x >= 2 ? {x: bounds.x - 2, y: bounds.y + 4} : {x: 2, y: Math.max(1, bounds.y - 2)};
        await page.mouse.click(outside.x, outside.y);
        assert.ok(await modal.isVisible(), 'Dialog tetap terbuka selama PUT tertunda');
        release();
        await modal.waitFor({state: 'hidden'});
        assert.ok(await trigger.evaluate(el => el === document.activeElement));
    }, {json: {message: 'Tersimpan'}});
}

async function verifyComposerPending(page, formSelector, endpoint) {
    const form = page.locator(formSelector);
    const draft = form.locator('textarea');
    const submit = form.getByRole('button').last();
    const message = 'Draf pengujian browser.';
    await draft.fill(message);
    await submit.focus();
    await pauseRequest(page, endpoint, 'POST', async release => {
        const sent = page.waitForRequest(req => req.method() === 'POST' && endpoint(new URL(req.url())));
        await page.keyboard.press('Enter');
        await sent;
        assert.equal(await form.getAttribute('aria-busy'), 'true');
        assert.ok(await draft.evaluate(el => el.readOnly));
        assert.ok(await submit.isDisabled());
        await form.evaluate(el => el.requestSubmit());
        release();
        await page.waitForFunction(selector => !document.querySelector(selector + ' textarea').readOnly, formSelector);
        assert.equal(await draft.inputValue(), message, 'Draf tetap tersedia sesudah permintaan gagal');
        assert.ok(await submit.isEnabled());
        assert.notEqual(await form.getAttribute('aria-busy'), 'true');
    }, {status: 422, json: {message: 'Draf perlu diperiksa.'}});
}

async function verifyPortfolioValidation(page, base) {
    await page.goto(base + '/app/portfolio');
    const trigger = page.locator('[data-wk=add-work]').first();
    await trigger.click();
    const modal = page.locator('#shared-dialog');
    const form = modal.locator('form');
    const title = form.locator('[name=title]');
    await title.fill('Karya uji');
    await form.locator('[name=description]').fill('Contoh kontribusi untuk pengujian formulir dalam browser.');
    await form.locator('[name=skills]').fill('Desain');
    await pauseRequest(page, '**/api/portfolio', 'POST', async release => {
        const sent = page.waitForRequest(req => req.url().endsWith('/api/portfolio') && req.method() === 'POST');
        await form.locator('[type=submit]').click();
        await sent;
        assert.equal(await form.getAttribute('aria-busy'), 'true');
        assert.ok(await form.locator('[type=submit]').isDisabled());
        assert.ok((await modal.locator('[role=status]').innerText()).trim());
        await form.evaluate(el => el.requestSubmit());
        await page.keyboard.press('Escape');
        assert.ok(await modal.isVisible());
        release();
        await page.waitForFunction(() => document.activeElement?.name === 'title');
        assert.equal(await title.getAttribute('aria-invalid'), 'true');
        assert.ok(await title.evaluate(el => el.getAttribute('aria-describedby').split(/\s+/)
            .some(id => document.getElementById(id)?.textContent.includes('Periksa nama karya'))));
    }, {status: 422, json: {errors: {title: ['Periksa nama karya.']}}});
    await page.keyboard.press('Escape');
    assert.ok(await trigger.evaluate(el => el === document.activeElement));
}

module.exports = {verifyAuthOrder, verifyForgotPassword, verifyPublicPlaceholders, navigateWithSkeleton, verifyDashboardAccessibility,
    verifyDashboardKeyboard, verifyComposerPending, verifyPendingPreferences, verifyPortfolioValidation};
