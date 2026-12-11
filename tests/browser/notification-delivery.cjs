const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const { chromium } = require('playwright-core');
const { loginApi } = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const tones = [
    ['crystal', 'sine', [784, 1175, 1568]],
    ['pulse', 'triangle', [392, 392, 587]],
    ['bloom', 'sine', [523, 659, 784]],
];

async function run() {
    assert.ok(process.env.TEST_SOUND_ACCOUNTS_FILE, 'Gunakan akun sintetis khusus uji notifikasi.');
    const users = JSON.parse((await fs.readFile(process.env.TEST_SOUND_ACCOUNTS_FILE, 'utf8')).replace(/^\uFEFF/,''));
    assert.ok(users.length >= 3 && users.slice(0,3).every(account => /@studio-uji-[a-z0-9]+\.example\.test$/.test(account.email)),
        'Gunakan satu kampus sintetis untuk pengujian.');
    const sender = await loginApi(base, users[1]);
    const receiver = await loginApi(base, users[2]);
    let browser, ownedConnection, previous, fallback;
    async function disconnect() {
        if (!ownedConnection) return;
        assert.equal((await sender.call('DELETE', '/api/connections/' + ownedConnection)).status(), 204);
        ownedConnection = null;
    }
    try {
        const from = (await (await sender.call('GET', '/api/user')).json()).id;
        const to = (await (await receiver.call('GET', '/api/user')).json()).id;
        assert.ok(from && to && from!==to);
        previous = (await (await receiver.call('GET', '/api/preferences')).json()).preferences;
        browser = await chromium.launch({headless:true, executablePath: process.env.CHROME_PATH ||
            (process.platform==='win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome')});
        const context = await browser.newContext({storageState:await receiver.session.storageState(),reducedMotion:'reduce'});
        await context.addInitScript(()=>{
            window.heardNotes = [];
            const create = AudioContext.prototype.createOscillator;
            AudioContext.prototype.createOscillator = function (...args) {
                const voice = create.apply(this,args);
                voice.addEventListener('ended',()=>window.heardNotes.push([voice.type,Math.round(voice.frequency.value)]),{once:true});
                return voice;
            };
        });
        const page = await context.newPage();
        page.setDefaultNavigationTimeout(90000);
        await page.goto(base+'/app/settings',{waitUntil:'domcontentloaded'});
        const trigger = page.locator('#wk-content [data-appearance]').first();
        const panel = page.getByRole('dialog');
        await trigger.waitFor();
        fallback = await page.evaluate(()=>window.KolabrivaAppearance.defaults);
        async function poll() {
            const response = page.waitForResponse(r=>new URL(r.url()).pathname==='/api/notifications');
            await page.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));
            assert.equal((await response).status(),200);
        }
        async function invite() {
            const result = await sender.call('POST','/api/people/'+to+'/connect');
            assert.equal(result.status(),201,'Uji memerlukan sepasang akun sintetis yang belum terhubung.');
            const rows = await (await sender.call('GET','/api/connections')).json();
            const created = rows.find(item=>String(item.requester_id)===String(from) && String(item.addressee_id)===String(to) && item.status==='pending');
            assert.ok(created); ownedConnection = created.id;
            await poll();
        }
        await poll();
        for (const [tone, wave, frequencies] of tones) {
            await trigger.click();
            await panel.getByRole('checkbox',{name:'Bunyi notifikasi'}).check();
            await panel.getByRole('combobox',{name:'Nada notifikasi'}).selectOption(tone);
            const volume = panel.getByRole('slider',{name:'Volume notifikasi'});
            await volume.focus();
            await page.keyboard.press('Home');
            await page.keyboard.press('PageUp');
            const expected = frequencies.map(hz=>[wave,hz]);
            const before = await page.evaluate(()=>window.heardNotes.length);
            await panel.getByRole('button',{name:'Dengarkan contoh'}).click();
            await page.waitForFunction(n=>window.heardNotes.length===n+3,before);
            assert.deepEqual(await page.evaluate(()=>window.heardNotes.slice(-3)),expected);
            await panel.getByRole('button',{name:'Terapkan'}).click(); await panel.waitFor({state:'hidden'});
            assert.equal((await (await receiver.call('GET','/api/preferences')).json()).preferences.notification_tone,tone);
            await page.reload({waitUntil:'domcontentloaded'});
            await trigger.click(); await panel.getByRole('button',{name:'Batal'}).click();
            await poll();
            await invite();
            await page.waitForFunction(()=>window.heardNotes.length===3);
            assert.deepEqual(await page.evaluate(()=>window.heardNotes),expected);
            await poll();
            await page.waitForTimeout(950);
            assert.equal(await page.evaluate(()=>window.heardNotes.length),3);
            await disconnect();
        }
        await trigger.click();
        await panel.getByRole('checkbox',{name:'Bunyi notifikasi'}).uncheck();
        await panel.getByRole('button',{name:'Terapkan'}).click(); await panel.waitFor({state:'hidden'});
        await invite();
        await page.waitForTimeout(950);
        assert.equal(await page.evaluate(()=>window.heardNotes.length),3);
        assert.match(await page.locator('#toast-region').innerText(),/notifikasi baru/i);
        console.log('Tiga nada berbeda dipratinjau, tersimpan setelah muat ulang, dan diputar satu kali per permintaan teman. Mode bisu mempertahankan pemberitahuan visual.');
    } finally {
        await disconnect();
        if (previous || fallback) assert.equal((await receiver.call('PUT','/api/preferences',previous || fallback)).status(),200);
        await browser?.close();
        await sender.session.dispose();
        await receiver.session.dispose();
    }
}
run().catch(error=>{console.error(error.message);process.exitCode=1;});
