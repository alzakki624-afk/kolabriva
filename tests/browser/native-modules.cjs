const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const endpoint = '/api/admin/modules/ai';

async function run() {
    const accounts = JSON.parse(await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE,'utf8'));
    assert.ok(accounts.length >= 3 && accounts.slice(0,3).every(a => /@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const admin = await loginApi(base,accounts[2]);
    const member = await loginApi(base,accounts[0]);
    const prior = await (await admin.call('GET',endpoint)).json();
    assert.equal(prior.state,'active','Gunakan fixture sintetis dengan Studio AI aktif.');
    assert.ok(!prior.image_url,'Gunakan fixture sintetis dengan sampul kosong.');
    let browser;
    try {
        browser = await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH ||
            (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome')});
        const page = await browser.newPage({storageState:await admin.session.storageState(),
            reducedMotion:'reduce',viewport:{width:390,height:844}});
        const dialog = page.locator('#shared-dialog');
        const row = name => page.locator('li.ad-row').filter({has:page.getByText(name,{exact:true})});
        async function submit(name) {
            await dialog.getByRole('button',{name,exact:true}).click();
            await dialog.waitFor({state:'hidden'});
        }
        async function action(name, label) {
            const item = row(name);
            await item.locator('summary').click();
            await item.getByRole('button',{name:label,exact:true}).click();
            await submit(label);
        }
        await page.goto(base+'/admin/fitur',{waitUntil:'domcontentloaded',timeout:90000});
        await page.getByRole('link',{name:'Modul bawaan',exact:true}).click();
        await row(prior.title).waitFor();
        if (process.env.ADMIN_PREVIEW_DIR) {
            await page.screenshot({path:path.join(process.env.ADMIN_PREVIEW_DIR,'modul-bawaan-admin.png')});
        }
        await row(prior.title).getByRole('button',{name:'Sunting'}).click();
        const title = 'Lokakarya ide';
        await dialog.getByLabel('Nama modul').fill(title);
        await dialog.getByLabel('Urutan navigasi').fill('3');
        await dialog.getByLabel('Unggah atau ganti gambar').setInputFiles(
            path.resolve(__dirname,'../../server/public/assets/media/studio-prism.webp'));
        const alt = 'Prisma kaca di Studio AI.';
        await dialog.getByLabel('Teks alternatif gambar').fill(alt);
        await submit('Simpan perubahan');
        await row(title).waitFor();
        const published = (await (await member.call('GET','/api/modules')).json()).data.find(m=>m.key==='ai');
        assert.equal(published.title,title);
        assert.equal(published.position,3);
        assert.equal(published.image_alt_text,alt);
        assert.ok(published.image_url);
        assert.equal((await member.call('GET',published.image_url)).status(),200);
        await action(title,'Jeda modul');
        await row(title).getByText(/Dijeda/).waitFor();
        assert.equal((await member.call('GET','/app/ai')).status(),404);
        assert.equal((await member.call('GET','/api/ai/conversations')).status(),404);
        assert.equal((await member.call('GET',published.image_url)).status(),404);
        assert.equal((await admin.call('GET','/app/ai')).status(),200);
        await action(title,'Hapus dari kampus');
        await row(title).getByRole('button',{name:'Tambahkan modul'}).click();
        await submit('Tambahkan modul');
        await row(title).getByRole('button',{name:'Sunting'}).waitFor();
        assert.equal((await member.call('GET','/app/ai')).status(),200);
        assert.equal((await member.call('GET','/api/ai/conversations')).status(),200);
        await row(title).getByRole('button',{name:'Sunting'}).click();
        await dialog.getByRole('img',{name:alt}).waitFor();
        await dialog.getByRole('button',{name:'Hapus dari formulir'}).click();
        await submit('Simpan perubahan');
        const cleared = await (await admin.call('GET',endpoint)).json();
        assert.equal(cleared.image_url,null);
        assert.equal((await member.call('GET',published.image_url)).status(),404);
        console.log('Admin dapat menyunting modul beserta sampulnya, menjeda, menghapus dan menambahkannya kembali. Akses gambar mengikuti status modul.');
    } finally {
        await browser?.close();
        const current = await (await admin.call('GET',endpoint)).json();
        if (current.state === 'removed') assert.equal((await admin.call('POST',endpoint)).status(),201);
        const {title,description,position,state} = prior;
        assert.equal((await admin.call('PATCH',endpoint,{title,description,position,state,image_action:'remove'})).status(),200);
        await Promise.all([admin.session.dispose(),member.session.dispose()]);
    }
}

run().catch(error => {console.error(error);process.exitCode=1});
