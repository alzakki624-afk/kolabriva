const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright-core');

const base = process.env.BASE_URL || 'http://localhost:8080';

async function login(page, account) {
    await page.goto(base + '/login');
    await page.locator('input[name=email]').fill(account.email);
    await page.locator('input[name=password]').fill(account.password);
    await page.getByRole('button', { name: /^Masuk/ }).last().click();
    await page.waitForURL('**/app');
    await page.locator('#wk-profile-toggle').waitFor();
}

async function selectPhoto(page, color) {
    const image = await page.evaluate(sky => {
        const canvas = document.createElement('canvas');
        canvas.width = 520;
        canvas.height = 360;
        const context = canvas.getContext('2d');
        context.fillStyle = sky;
        context.fillRect(0, 0, 520, 360);
        context.fillStyle = '#ffdb97';
        context.beginPath();
        context.arc(330, 110, 44, 0, Math.PI * 2);
        context.fill();
        for (const [y, color] of [[165, '#477887'], [239, '#183f55']]) {
            context.fillStyle = color;
            context.beginPath();
            context.moveTo(0, y + 35);
            context.bezierCurveTo(200, y - 75, 245, y + 90, 520, y - 18);
            context.lineTo(520, 360);
            context.lineTo(0, 360);
            context.fill();
        }
        return canvas.toDataURL('image/png').split(',')[1];
    }, color);
    await page.locator('[name=avatar]').setInputFiles({
        name: 'lanskap-uji.png', mimeType: 'image/png', buffer: Buffer.from(image, 'base64'),
    });
    await page.locator('[data-avatar-preview] canvas').waitFor();
}

async function openEditor(page) {
    await page.locator('#wk-profile-toggle').click();
    await page.locator('[data-header-action="avatar"]').click();
    await page.locator('[name=avatar]').waitFor({ state: 'attached' });
}

async function savePhoto(page, method) {
    const pending = page.waitForResponse(response =>
        new URL(response.url()).pathname === '/api/profile/avatar' && response.request().method() === method);
    await page.locator('[data-avatar-save]').click();
    const response = await pending;
    assert.ok(response.ok(), 'Penyimpanan foto mengembalikan ' + response.status());
    await page.locator('[data-avatar-save]').waitFor({ state: 'hidden' });
    return (await response.json()).avatar_url;
}

async function checkPhoto(owner, peer) {
    const initial = await owner.evaluate(() => window.Kolabriva.api('/api/user'));
    assert.ok(!initial.avatar_url, 'Gunakan fixture kosong agar foto yang sudah ada terjaga.');
    if (process.env.PREVIEW_DIR) {
        await fs.mkdir(process.env.PREVIEW_DIR, { recursive: true });
        await owner.locator('#wk-profile-toggle').click();
        await owner.locator('[data-header-action="avatar"]').waitFor();
        await owner.screenshot({ path: path.join(process.env.PREVIEW_DIR, 'menu-profil-mobile.png'), animations: 'disabled' });
        await owner.keyboard.press('Escape');
    }
    await openEditor(owner);
    await owner.locator('[name=avatar]').setInputFiles({name: 'catatan.txt', mimeType: 'text/plain', buffer: Buffer.from('uji')});
    await owner.locator('[name=avatar][aria-invalid=true]').waitFor({ state: 'attached' });
    await selectPhoto(owner, '#badbe1');
    await owner.locator('[data-avatar-cancel]').click();
    assert.ok(!(await owner.evaluate(() => window.Kolabriva.api('/api/user'))).avatar_url);

    await selectPhoto(owner, '#badbe1');
    if (process.env.PREVIEW_DIR) {
        await owner.screenshot({ path: path.join(process.env.PREVIEW_DIR, 'foto-profil-mobile.png'), animations: 'disabled' });
    }
    const first = await savePhoto(owner, 'POST');
    const headerPhoto = owner.locator('#wk-profile-toggle img[data-avatar-image]');
    await headerPhoto.evaluate(image => image.decode());
    assert.equal(await headerPhoto.evaluate(image => image.naturalWidth), 384);

    const readPhoto = url => peer.request.get(new URL(url, base).href, {headers: {Referer: base + '/app'}});
    const peerPhoto = await readPhoto(first);
    assert.equal(peerPhoto.status(), 200);
    assert.match(peerPhoto.headers()['content-type'], /^image\/jpeg/);
    assert.match(peerPhoto.headers()['cache-control'], /no-store/);
    const otherMember = await peer.evaluate(id => window.Kolabriva.api('/api/people/' + id), initial.id);
    assert.ok(JSON.stringify(otherMember).includes(first), 'Profil kampus memuat URL foto yang disimpan.');

    await owner.reload();
    await owner.locator('#wk-profile-toggle img[data-avatar-image]').evaluate(image => image.decode());
    await openEditor(owner);
    await selectPhoto(owner, '#86b6db');
    const second = await savePhoto(owner, 'POST');
    assert.notEqual(second, first);
    assert.equal((await readPhoto(first)).status(), 404);
    await owner.locator('[data-avatar-remove]').click();
    assert.equal(await savePhoto(owner, 'DELETE'), null);
    await headerPhoto.waitFor({ state: 'detached' });
    assert.equal((await readPhoto(second)).status(), 404);
}

async function run() {
    const accounts = JSON.parse(await fs.readFile(process.env.TEST_ACCOUNTS_FILE, 'utf8')).slice(0, 2);
    assert.ok(accounts.length === 2 && accounts.every(account => /@studio-uji-[a-z0-9]+\.example\.test$/.test(account.email)),
        'Siapkan dua akun sintetis dengan tests/load/prepare.php.');
    const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
        ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome');
    const browser = await chromium.launch({ executablePath, headless: true });
    try {
        const owner = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
        const peer = await browser.newPage();
        await login(owner, accounts[0]);
        await login(peer, accounts[1]);
        await checkPhoto(owner, peer);
        console.log('Foto profil tersinkron di dua sesi. Pratinjau, batal, unggah, ganti, hapus, dan akses URL lama lulus.');
    } finally {
        await browser.close();
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; });
