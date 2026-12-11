const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const {randomUUID} = require('node:crypto');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';

async function run() {
    const fixture = JSON.parse(await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE,'utf8'));
    assert.ok(fixture.length >= 3 && fixture.slice(0,3).every(a => /@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const admin = await loginApi(base,fixture[2]);
    const member = await loginApi(base,fixture[0]);
    const other = await loginApi(base,fixture[1]);
    let browser, feature;
    try {
        assert.equal((await member.call('GET','/api/admin/features')).status(),403);
        const slug = 'forum-uji-' + randomUUID().slice(0,8);
        const data = {slug,title:'Jurnal kegiatan uji',description:'Catatan pribadi untuk persiapan kegiatan kampus.',position:4,
            fields:[{key:'judul',label:'Kegiatan',type:'text',required:true},{key:'lokasi',label:'Lokasi',type:'text',required:false},
                {key:'catatan',label:'Catatan',type:'textarea',required:false},{key:'setuju',label:'Sertakan dalam diskusi',type:'checkbox',required:false}],
            status:'draft'};
        const created = await admin.call('POST','/api/admin/features',data);
        assert.equal(created.status(),201);
        feature = (await created.json()).public_id;
        assert.equal((await member.call('GET','/api/features/' + slug)).status(),404);
        assert.equal((await admin.call('PATCH','/api/admin/features/' + feature,{status:'published'})).status(),200);
        const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
            ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome');
        browser = await chromium.launch({executablePath,headless:true});
        const context = await browser.newContext({storageState:await member.session.storageState(),viewport:{width:390,height:844},reducedMotion:'reduce'});
        const page = await context.newPage();
        await page.goto(base + '/app/features');
        await page.locator('a[href="/app/features/'+slug+'"]').click();
        await page.getByRole('button',{name:'Tambah catatan'}).click();
        for (const width of [320, 390, 900, 1440]) {
            await page.setViewportSize({width,height:844});
            const bounds = await page.locator('#shared-dialog form [name]').evaluateAll(inputs => inputs.map(input => {
                const label = input.closest('label').getBoundingClientRect();
                const control = input.getBoundingClientRect();
                return input.type === 'checkbox' ? label.height >= 44
                    : control.height >= 44 && Math.abs(control.width - label.width) < 1 && control.top > label.top + 10;
            }));
            assert.ok(bounds.every(Boolean), 'Ukuran dan posisi label serta kontrol pada ' + width);
        }
        await page.setViewportSize({width:390,height:844});
        await page.getByLabel('Kegiatan',{exact:true}).fill('Lokakarya anyaman');
        await page.getByLabel('Lokasi',{exact:true}).fill('Studio kampus');
        await page.getByRole('button',{name:'Simpan catatan'}).click();
        await page.getByText('Lokakarya anyaman',{exact:true}).waitFor();
        const endpoint = '/api/features/'+slug+'/records';
        assert.equal((await (await other.call('GET',endpoint)).json()).data.length,0);
        await page.getByRole('button',{name:'Edit',exact:true}).click();
        await page.getByLabel('Lokasi',{exact:true}).fill('');
        await page.getByRole('button',{name:'Simpan catatan'}).click();
        await page.locator('#shared-dialog').waitFor({state:'hidden'});
        const records = await (await admin.call('GET','/api/admin/features/'+feature+'/records')).json();
        assert.equal(records.data.length,1);
        assert.ok(!records.data[0].values.lokasi);
        await page.getByRole('button',{name:'Hapus',exact:true}).click();
        await page.getByRole('button',{name:'Hapus catatan',exact:true}).click();
        await page.getByText('Belum ada catatan',{exact:true}).waitFor();
        assert.equal((await admin.call('PATCH','/api/admin/features/'+feature,{status:'hidden'})).status(),200);
        assert.equal((await member.call('GET',endpoint)).status(),404);
        await page.reload();
        await page.getByRole('heading',{name:'Fitur tidak tersedia'}).waitFor();
        await page.getByRole('link',{name:'Lihat fitur kampus',exact:true}).click();
        await page.waitForURL('**/app/features');
        console.log('Fitur kampus: draf, publikasi, formulir ponsel, privasi, edit, penghapusan dan penarikan lulus.');
    } finally {
        if (browser) await browser.close();
        if (feature) {
            const route = '/api/admin/features/'+feature;
            const created = await (await admin.call('GET',route+'/records')).json();
            for (const record of created.data) await admin.call('DELETE',route+'/records/'+record.public_id);
            assert.equal((await admin.call('DELETE',route)).status(),204);
        }
        await Promise.all([admin.session.dispose(),member.session.dispose(),other.session.dispose()]);
    }
}

run().catch(error=>{console.error(error);process.exitCode=1});
