const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const {chromium} = require('playwright-core');

const base = process.env.BASE_URL || 'http://localhost:8080';
const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
    ? 'C:/Program Files/Google/Chrome/Application/chrome.exe'
    : '/usr/bin/google-chrome');
const {sizes} = require('./workspace-shell.cjs');
const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const report = [];

async function auditState(page, path, theme, width, state = 'page') {
    const result = await page.evaluate(async tags => {
        const result = await window.axe.run(document, {runOnly: {type: 'tag', values: tags}});
        const entry = rule => ({
            id: rule.id, impact: rule.impact, count: rule.nodes.length,
            examples: rule.nodes.slice(0, 4).map(n => ({target: n.target, reason: n.failureSummary})),
        });
        return {
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            violations: result.violations.map(entry), incomplete: result.incomplete.map(entry),
            colorContrastPasses: result.passes.find(r => r.id === 'color-contrast')?.nodes.length ?? 0,
        };
    }, tags);
    report.push({path: path.split('?')[0], theme, width, state, ...result});
    console.log(path.split('?')[0], theme, width, state,
        'violations=' + result.violations.map(item =>
            item.id + '(' + item.examples.map(example => example.target.join(' ')).join(',') + ')').join(','),
        'incomplete=' + result.incomplete.map(item => item.id + '(' + item.count + ')').join(','));
}

async function inspect(page, path, theme, source) {
    await page.goto(base + path, {waitUntil: 'domcontentloaded'});
    if (path.startsWith('/app')) await page.locator('#wk-content[aria-busy=false]').waitFor();
    await page.waitForFunction(value => document.documentElement.dataset.theme === value, theme);
    await page.evaluate(() => document.fonts.ready);
    await page.evaluate(source);
    for (const {width, height} of sizes) {
        await page.setViewportSize({width, height});
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
        await auditState(page, path, theme, width);
        if (path === '/app') {
            for (const [name, panel] of [['search','results'], ['notices','panel'], ['profile','panel']]) {
                await page.locator('#wk-' + name + '-toggle').click();
                const popup = page.locator('#wk-' + name + '-' + panel);
                await popup.waitFor();
                await auditState(page, path, theme, width, name);
                await page.keyboard.press('Escape');
                await popup.waitFor({state: 'hidden'});
            }
            for (const action of ['avatar', 'appearance']) {
                await page.locator('#wk-profile-toggle').click();
                await page.locator('[data-header-action="' + action + '"]').click();
                const editor = page.locator('#shared-dialog');
                await editor.waitFor();
                if (action === 'appearance') {
                    await editor.getByRole('checkbox', {name: 'Bunyi notifikasi'}).check();
                    await editor.locator('[name=notification_tone]').scrollIntoViewIfNeeded();
                }
                await auditState(page, path, theme, width, action === 'avatar' ? 'profile-photo' : 'notification-tone');
                await page.keyboard.press('Escape');
                await editor.waitFor({state: 'hidden'});
            }
        }
    }
}

async function auditTheme(browser, theme, source, account) {
    const context = await browser.newContext({colorScheme: theme, reducedMotion: 'reduce'});
    try {
        await context.addInitScript(theme => localStorage.setItem('kolabriva.appearance.v2',
            JSON.stringify({theme, reducedMotion: true})), theme);
        // Rendering both themes must preserve the fixture account's actual preferences.
        await context.route('**/api/preferences', route => route.request().method() === 'GET'
            ? route.fulfill({json: {preferences: {theme, reducedMotion: true}}}) : route.continue());
        const page = await context.newPage();
        page.setDefaultTimeout(60000);
        page.setDefaultNavigationTimeout(120000);
        const publicPages = ['/', '/login', '/register', '/forgot-password', '/reset-password', '/privacy', '/terms', '/guidelines', '/help'];
        for (const path of publicPages) await inspect(page, path, theme, source);
        if (!account) return;
        await page.goto(base + '/login');
        await page.locator('[name=email]').fill(account.email);
        await page.locator('[name=password]').fill(account.password);
        await page.locator('form button[type=submit]').click();
        await page.waitForURL('**/app');
        const mine = await page.evaluate(() => window.Kolabriva.api('/api/projects/mine?tab=owned'));
        const project = mine.data?.[0]?.public_id;
        const workspace = project ? '/app/workspace?project=' + encodeURIComponent(project) : '/app/workspace';
        for (const path of ['/app', '/app/explore', '/app/projects', workspace, '/app/people', '/app/ai',
            '/app/portfolio', '/app/notifications', '/app/settings', '/email/verify', '/account/closure']) {
            await inspect(page, path, theme, source);
        }
    } finally {
        await context.close();
    }
}

async function run() {
    const source = await fs.readFile(require.resolve('axe-core/axe.min.js'), 'utf8');
    let account;
    if (process.env.TEST_ACCOUNTS_FILE) {
        const fixtures = JSON.parse(await fs.readFile(process.env.TEST_ACCOUNTS_FILE, 'utf8'));
        // Prefer a second fixture so parallel UI checks do not share an API rate limit.
        account = fixtures[1] || fixtures[0];
        assert.ok(account, 'Berkas akun uji kosong');
    }
    const browser = await chromium.launch({executablePath, headless: true});
    try {
        for (const theme of ['light', 'dark']) await auditTheme(browser, theme, source, account);
    } finally {
        await browser.close();
        if (process.env.QA_REPORT) await fs.writeFile(process.env.QA_REPORT, JSON.stringify(report, null, 2));
    }
    const problems = report.filter(row => row.overflow > 1 || row.violations.length);
    assert.deepEqual(problems.map(({path, theme, width, state}) => [path, theme, width, state]), [], 'Tampilan yang perlu diperbaiki');
}

run().catch(error => { console.error(error); process.exitCode = 1; });
