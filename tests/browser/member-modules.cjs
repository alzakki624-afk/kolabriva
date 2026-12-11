const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';

async function run() {
    const users = JSON.parse(await fs.readFile(process.env.TEST_MODULE_ACCOUNTS_FILE, 'utf8'));
    assert.ok(users.slice(0, 3).every(user => /@studio-uji-[a-z0-9]+\.example\.test$/.test(user.email)));
    const member = await loginApi(base, users[0]);
    const admin = await loginApi(base, users[2]);
    const original = (await (await member.call('GET', '/api/modules')).json()).data;
    assert.equal(original.length, 7);
    assert.ok(original.every(row => row.state === 'active'), 'Gunakan tenant uji baru dengan semua modul aktif');
    const save = async (key, fields) => assert.equal((await admin.call('PATCH', '/api/admin/modules/' + key, fields)).status(), 200);
    const browser = await chromium.launch({
        executablePath: process.env.CHROME_PATH || (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome'),
        headless: true,
    });
    try {
        for (const row of original.filter(row => row.key !== 'people')) await save(row.key, {state:'hidden'});
        const title = 'Rekan belajar & riset';
        await save('people', {title, position:1, description:'Cari teman untuk belajar bersama.'});
        const context = await browser.newContext({storageState: await member.session.storageState(), reducedMotion:'reduce'});
        const page = await context.newPage();
        page.setDefaultTimeout(60000);
        const deniedRequests = [];
        page.on('response', res => {
            if (new URL(res.url()).pathname.startsWith('/api/') && res.status() >= 400) deniedRequests.push([res.status(), new URL(res.url()).pathname]);
        });
        const goto = async path => {
            const response = await page.goto(base + path);
            assert.equal(response.status(), 200);
            await page.locator('#wk-content[aria-busy=false]').waitFor();
        };
        await goto('/app');
        assert.equal(await page.locator('#wk-content [data-dashboard-section=ai]').count(), 0);
        assert.equal(await page.locator('#wk-content [data-wk=create]').count(), 0);
        assert.equal(await page.locator('.wk-discover-people h3').textContent(), title);
        assert.equal(await page.locator('#wk-notices-toggle').isVisible(), false);
        for (const width of [320, 390, 900, 1440]) {
            await page.setViewportSize({width,height:844});
            const nav = page.locator(width < 700 ? '#wk-dock' : '#wk-side');
            assert.ok(await nav.getByRole('link',{name:title, exact:true}).isVisible());
            assert.equal(await nav.locator('a[href="/app/explore"], a[href="/app/ai"]').count(), 0);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        }
        await page.setViewportSize({width:390,height:844});
        await page.locator('#wk-dock [data-wk=menu]').click();
        const menu = page.locator('.wk-menu');
        assert.deepEqual(await menu.locator('a').allTextContents(), ['Beranda',title,'Pengaturan']);
        await page.keyboard.press('Escape');
        await page.locator('#wk-search-toggle').click();
        const look = page.waitForResponse(response => new URL(response.url()).pathname === '/api/people');
        await page.locator('#wk-search-field').fill('Dimas');
        await look;
        await page.locator('#wk-search-results [data-person-result]').first().waitFor();
        assert.equal(await page.locator('#wk-search-results a[href^="/app/explore"]').count(), 0);
        await page.locator('#wk-search-field').press('Enter');
        await page.waitForURL('**/app/people?q=Dimas');
        await page.locator('#wk-content h1').filter({hasText:title}).waitFor();
        assert.equal(await page.locator('.wk-heading p').textContent(), 'Cari teman untuk belajar bersama.');
        assert.equal((await member.session.get('/app/ai')).status(), 404);
        assert.equal((await admin.session.get('/app/ai')).status(), 200);
        await save('people', {state:'hidden'});
        await goto('/app');
        assert.ok(await page.getByText('Belum ada modul kampus yang aktif').isVisible());
        assert.ok(await page.locator('#wk-content a[href="/app/settings"]').isVisible());
        assert.equal(await page.locator('#wk-search-toggle').isVisible(), false);
        await save('explore', {state:'active'});
        await goto('/app/explore');
        assert.equal(await page.locator('#wk-content [data-wk=create]').count(), 0);
        const detail = page.locator('#wk-content a[href^="/app/workspace?project="]').first();
        await detail.click();
        await page.locator('#wk-content[aria-busy=false] #brief').waitFor();
        assert.equal(await page.locator('[data-wk=stage], [data-wk=task], [data-wk=complete]').count(), 0);
        await save('projects', {state:'active'});
        await save('explore', {state:'hidden'});
        await goto('/app');
        assert.ok(await page.locator('#wk-content [data-dashboard-section=agenda]').isVisible());
        assert.equal(await page.locator('#wk-content [data-dashboard-section=projects], #wk-content a[href="/app/explore"]').count(), 0);
        await goto('/app/projects');
        assert.ok(await page.locator('#wk-content [data-wk=create]').first().isVisible());
        assert.deepEqual(deniedRequests, []);
        console.log('Katalog anggota lulus di 320, 390, 900, 1440 px: label, menu, pencarian tunggal, semua modul tersembunyi dan akses admin.');
    } finally {
        for (const {key,title,description,state,position} of original) await save(key,{title,description,state,position});
        await browser.close();
        await Promise.all([member.session.dispose(),admin.session.dispose()]);
    }
}

run().catch(error => {console.error(error); process.exitCode = 1;});
