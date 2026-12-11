const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright-core');
const { verifyPreferenceSync } = require('./preferences.cjs');
const { checkNotificationSound } = require('./notification-sound.cjs');
const { verifyWorkspaceShell } = require('./workspace-shell.cjs');
const {
    verifyAuthOrder, verifyForgotPassword, verifyPublicPlaceholders, navigateWithSkeleton, verifyDashboardAccessibility,
    verifyDashboardKeyboard, verifyComposerPending, verifyPendingPreferences, verifyPortfolioValidation,
} = require('./interactions.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
    ? 'C:/Program Files/Google/Chrome/Application/chrome.exe'
    : '/usr/bin/google-chrome');
const widths = [320, 360, 390, 699, 700, 768, 900, 1024, 1099, 1100, 1280, 1440];

async function checkLayout(page, route) {
    if (route.startsWith('/app')) {
        await navigateWithSkeleton(page, base, route);
        assert.ok(await page.locator('#workspace').count(), 'Sesi dibutuhkan untuk ' + route);
        if (route === '/app') await verifyDashboardAccessibility(page);
    } else {
        const response = await page.goto(base + route);
        assert.equal(response.status(), 200, route);
    }
    await page.evaluate(() => document.fonts.ready);
    const font = await page.evaluate(() => ({
        loaded: [...document.fonts].some(face => face.family.includes('Plus Jakarta Sans') && face.status === 'loaded'),
        body: getComputedStyle(document.body).fontFamily,
    }));
    assert.ok(font.loaded && font.body.includes('Plus Jakarta Sans'), 'Plus Jakarta Sans pada ' + route);
    for (const width of widths) {
        await page.setViewportSize({width, height: width < 700 ? 844 : 900});
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
        const metrics = await page.evaluate(() => ({
            view: document.documentElement.clientWidth,
            content: document.documentElement.scrollWidth,
            missing: [...document.images].filter(img => img.loading !== 'lazy' && img.complete && !img.naturalWidth).map(img => img.src),
        }));
        assert.ok(metrics.content <= metrics.view + 1, `${route} lebar ${width} meluap ke ${metrics.content}`);
        assert.deepEqual(metrics.missing, [], route);
        if (process.env.PREVIEW_DIR && route === '/app' && [390, 1440].includes(width)) {
            await fs.mkdir(process.env.PREVIEW_DIR, {recursive: true});
            await page.screenshot({path: path.join(process.env.PREVIEW_DIR, 'dashboard-' + (width === 390 ? 'mobile' : 'desktop') + '.png'), animations: 'disabled'});
        }
    }
    console.log('Layout OK', route, widths.join(', '));
    if (route === '/app') {
        await verifyDashboardKeyboard(page);
        await verifyWorkspaceShell(page);
    }
    if (route === '/app/ai') {
        await verifyComposerPending(page, '#wk-chat-form', url => url.pathname === '/api/ai/chat');
    }
    if (route === '/app/settings') {
        await verifyPendingPreferences(page);
        await checkNotificationSound(page);
    }
    if (route.startsWith('/app/workspace?') && await page.locator('#wk-comment').count()) {
        await verifyComposerPending(page, '#wk-comment', url => /^\/api\/projects\/[^/]+\/comments$/.test(url.pathname));
    }
}

async function run() {
    const browser = await chromium.launch({executablePath, headless: true});
    try {
        const page = await browser.newPage({viewport: {width: 1440, height: 900}, reducedMotion: 'reduce'});
        page.setDefaultTimeout(60000);
        page.setDefaultNavigationTimeout(120000);
        await page.addInitScript(() => {
            window.completedChimes = 0;
            const createOscillator = BaseAudioContext.prototype.createOscillator;
            BaseAudioContext.prototype.createOscillator = function (...args) {
                const oscillator = createOscillator.apply(this, args);
                oscillator.addEventListener('ended', () => { window.completedChimes++; }, {once: true});
                return oscillator;
            };
        });
        const issues = [];
        page.on('pageerror', error => issues.push(error.message));
        page.on('response', response => {
            if (response.url().startsWith(base) && response.status() >= 500) issues.push(response.status() + ' ' + response.url());
        });
        for (const route of ['/', '/login', '/register', '/forgot-password', '/reset-password', '/privacy', '/terms', '/guidelines', '/help']) await checkLayout(page, route);
        await verifyPublicPlaceholders(page, base);
        await verifyPreferenceSync(browser, base);
        await verifyAuthOrder(page, base, '/login');
        await verifyAuthOrder(page, base, '/register');
        await verifyForgotPassword(page, base);
        await page.goto(base + '/login');
        const trigger = page.locator('[data-appearance]:visible').first();
        await trigger.click();
        const modal = page.locator('#shared-dialog');
        await modal.getByRole('button', {name: 'Gelap', exact: true}).click();
        const range = modal.getByRole('slider', {name: 'Blur latar'});
        await range.focus();
        await page.keyboard.press('End');
        assert.equal(await page.locator('html').evaluate(el => el.style.getPropertyValue('--glass-blur')), '40px');
        await modal.getByRole('button', {name: 'Terapkan'}).click();
        await trigger.click();
        await page.keyboard.press('Escape');
        assert.equal(await trigger.evaluate(el => document.activeElement === el), true);
        await page.reload();
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        await page.locator('[data-appearance]:visible').first().click();
        await modal.getByRole('button', {name: 'Pulihkan pengaturan awal'}).click();
        await modal.getByRole('button', {name: 'Terapkan'}).click();

        if (process.env.TEST_ACCOUNTS_FILE) {
            const [account] = JSON.parse(await fs.readFile(process.env.TEST_ACCOUNTS_FILE, 'utf8'));
            await page.locator('input[name=email]').fill(account.email);
            await page.locator('input[name=password]').fill(account.password);
            await page.getByRole('button', {name: /^Masuk/}).last().click();
            await page.waitForURL('**/app');
            const projects = await page.evaluate(() => window.Kolabriva.api('/api/projects/mine?tab=owned'));
            const project = projects.data?.[0]?.public_id;
            const workspace = project ? '/app/workspace?project=' + encodeURIComponent(project) : '/app/workspace';
            const routes = ['/app', '/app/explore', '/app/projects', '/app/workspace', workspace, '/app/people', '/app/ai', '/app/portfolio', '/app/notifications', '/app/settings', '/app/features'];
            for (const route of new Set(routes)) {
                await checkLayout(page, route);
            }
            await verifyPortfolioValidation(page, base);
            await checkLayout(page, '/account/closure');
        }
        assert.deepEqual(issues, [], 'Kesalahan browser atau server');
    } finally {
        await browser.close();
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; });
