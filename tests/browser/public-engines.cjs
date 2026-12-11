const assert = require('node:assert/strict');
const { firefox, webkit } = require('playwright-core');
const { verifyMotifs } = require('./notification-sound.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';

async function verifyPublicEngine(name, engine) {
    const browser = await engine.launch({headless: true});
    try {
        const page = await browser.newPage({viewport: {width: 390, height: 844}, reducedMotion: 'reduce'});
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.addInitScript(() => {
            const play = HTMLMediaElement.prototype.play;
            HTMLMediaElement.prototype.play = function (...args) {
                window.testPlayback = {src: this.currentSrc || this.src, outcome: 'requested'};
                const pending = play.apply(this, args);
                pending.then(() => { window.testPlayback.outcome = 'started'; }, error => {
                    window.testPlayback.outcome = error.name;
                });
                return pending;
            };
        });
        await page.goto(base);
        const menu = page.locator('[data-public-menu]');
        await menu.focus();
        await page.keyboard.press('Enter');
        assert.equal(await menu.getAttribute('aria-expanded'), 'true');
        await page.keyboard.press('Escape');
        assert.ok(await menu.evaluate(node => node === document.activeElement));
        const tab = page.locator('[data-case=ai]');
        await tab.focus();
        await page.keyboard.press('End');
        assert.equal(await page.locator('[data-case=activity]').getAttribute('aria-selected'), 'true');

        await page.goto(base + '/register');
        for (const width of [390, 900, 1440]) {
            await page.setViewportSize({width, height: 900});
            const layout = await page.evaluate(() => {
                const ticket = document.querySelector('.pub-project-pass').getBoundingClientRect();
                const sheet = document.querySelector('.pub-auth-sheet').getBoundingClientRect();
                return { overflow: document.documentElement.scrollWidth > innerWidth, right: ticket.right,
                    bottom: ticket.bottom, top: ticket.top, x: sheet.left, y: sheet.top };
            });
            assert.equal(layout.overflow, false);
            assert.ok(width === 390 ? layout.top < layout.y && layout.bottom > layout.y
                : width === 900 ? layout.bottom <= layout.y + 1 : layout.right <= layout.x + 1);
        }
        const eye = page.locator('[data-eye]').first();
        await eye.focus();
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('input[name=password]').getAttribute('type'), 'text');
        assert.equal(await eye.getAttribute('aria-pressed'), 'true');
        await page.goto(base + '/forgot-password');
        await page.route('**/forgot-password', route => route.fulfill({status: 422, json: {
            message: 'Periksa kembali isian.', errors: { email: ['Periksa alamat surel ini.'] },
        }}));
        const email = page.locator('input[name=email]');
        await email.fill('uji@example.test');
        await page.locator('button.pub-submit').click();
        await page.locator('#error-email:visible').waitFor();
        assert.equal(await email.getAttribute('aria-invalid'), 'true');
        assert.ok(await email.evaluate(node => node === document.activeElement));

        const opener = page.locator('[data-appearance]').first();
        await opener.click();
        const panel = page.getByRole('dialog');
        await panel.getByRole('button', {name: 'Gelap', exact: true}).click();
        const blur = panel.getByRole('slider', {name: 'Blur latar'});
        await blur.focus();
        await page.keyboard.press('Home');
        assert.equal(await page.locator('html').evaluate(el => el.style.getPropertyValue('--glass-blur')), '0px');
        const toggle = panel.getByRole('checkbox', {name: 'Bunyi notifikasi'});
        await toggle.check();
        const tone = panel.getByRole('combobox', {name: 'Nada notifikasi'});
        await tone.selectOption('bloom');
        await panel.getByRole('button', {name: 'Dengarkan contoh'}).click();
        const capabilities = await page.evaluate(() => ({
            synth: Boolean(window.AudioContext || window.webkitAudioContext),
            recording: Boolean(window.Audio && new Audio().canPlayType('audio/wav')),
            offline: typeof OfflineAudioContext === 'function',
        }));
        const audioStatus = panel.locator('.pref-audio-status');
        await audioStatus.waitFor({timeout: 10000});
        if (capabilities.synth) assert.match(await audioStatus.innerText(), /Mekar diputar/);
        else if (capabilities.recording) {
            const attempt = await page.evaluate(() => window.testPlayback);
            assert.ok(attempt.src.endsWith('/assets/audio/bloom.wav'));
            assert.equal((await page.request.get(attempt.src)).status(), 200);
            capabilities.playback = attempt.outcome;
            if (attempt.outcome === 'started') assert.match(await audioStatus.innerText(), /Mekar diputar/);
            else assert.match(await audioStatus.innerText(), /Notifikasi tetap muncul di layar/);
        } else assert.match(await audioStatus.innerText(), /belum dapat memutar bunyi/);
        await panel.getByRole('button', {name: 'Terapkan'}).click();
        await panel.waitFor({state: 'hidden'});
        assert.ok(await opener.evaluate(node => node === document.activeElement));
        await page.unroute('**/forgot-password');
        await page.reload();
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        await opener.click();
        assert.equal(await tone.inputValue(), 'bloom');
        await tone.selectOption('pulse');
        await page.keyboard.press('Escape');
        await panel.waitFor({state: 'hidden'});
        await opener.click();
        assert.equal(await tone.inputValue(), 'bloom');
        await panel.getByRole('button', {name: 'Batal'}).click();
        if (capabilities.offline) await verifyMotifs(page);
        assert.deepEqual(errors, []);
        console.log(name, browser.version(), 'lulus: menu, tiga tata letak, sandi, kesalahan surel, fokus, kaca, simpan dan batal.', capabilities);
    } finally { await browser.close(); }
}

(async () => {
    for (const [name, engine] of Object.entries({firefox, webkit})) {
        if (!process.env.BROWSER_ENGINE || name === process.env.BROWSER_ENGINE) await verifyPublicEngine(name, engine);
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
