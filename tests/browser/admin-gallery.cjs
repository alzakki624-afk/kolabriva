const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const {randomUUID} = require('node:crypto');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');
const {checkPixels} = require('./support/gallery-pixels.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const file = name => path.resolve(__dirname,'../../server/public/assets/media',name+'.webp');
const marker = randomUUID();

async function run() {
    const accounts = JSON.parse((await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE,'utf8')).replace(/^\uFEFF/,''));
    assert.ok(accounts.length>=3 && accounts.slice(0,3).every(a=>/@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const admin = await loginApi(base,accounts[2]);
    const member = await loginApi(base,accounts[1]);
    const person = await (await member.call('GET','/api/user')).json();
    const prefix = '/api/admin/';
    const gallery = prefix + 'media';
    const membership = prefix+'memberships/'+person.id;
    const resource = prefix+'resources/users/'+person.id;
    const owned = [];
    let browser, draft, createdMember, memberRemoved = false, memberSuspended = false;
    try {
        assert.equal((await member.call('GET',gallery)).status(),403);
        browser = await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH ||
            (process.platform==='win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome')});
        const page = await browser.newPage({storageState:await admin.session.storageState(),viewport:{width:1440,height:900},reducedMotion:'reduce'});
        page.setDefaultNavigationTimeout(90000);
        const main = page.locator('#admin-content');
        const modal = page.getByRole('dialog');
        const go = async suffix => {
            assert.equal((await page.goto(base+'/admin/'+suffix,{waitUntil:'domcontentloaded'})).status(),200);
            await main.locator('h2').first().waitFor();
        };
        const submit = async caption => {
            await modal.getByRole('button',{name:caption,exact:true}).click();
            await modal.waitFor({state:'hidden'});
        };
        async function fixturePhoto(title, name) {
            const csrf = (await admin.session.storageState()).cookies.find(cookie => cookie.name === 'XSRF-TOKEN');
            const response = await admin.session.post(gallery,{
                headers:{'X-XSRF-TOKEN':decodeURIComponent(csrf.value)},
                multipart:{title,description:marker,image:{name:name+'.webp',mimeType:'image/webp',buffer:await fs.readFile(file(name))}},
            });
            assert.equal(response.status(),201);
            owned.push((await response.json()).public_id);
        }
        await fixturePhoto('Atrium kampus', 'campus-atrium');
        await fixturePhoto('Prisma Studio AI', 'studio-prism');
        await go('gambar');
        await main.getByRole('button',{name:'Tambah gambar'}).click();
        await modal.getByLabel('Judul gambar').fill('Lokakarya desain');
        await modal.getByLabel('Teks alternatif').fill('Mahasiswa meninjau poster kegiatan studio.');
        await modal.getByLabel('Keterangan').fill(marker);
        await modal.getByLabel('Berkas gambar').setInputFiles(file('campus-workshop'));
        const uploaded = page.waitForResponse(r=>new URL(r.url()).pathname===gallery && r.request().method()==='POST');
        await submit('Simpan di galeri');
        const response = await uploaded;
        assert.equal(response.status(),201);
        const image = await response.json(); owned.push(image.public_id);
        const card = main.locator('.ad-gallery-tile').filter({has:page.getByRole('heading',{name:'Lokakarya desain'})}).first();
        await page.locator('#toast-region').waitFor({state:'hidden'});
        for (const [view,width,height] of [['mobile',390,844],['tablet',900,900],['desktop',1440,900]]) {
            await page.setViewportSize({width,height});
            await card.locator('img').evaluate(node=>node.decode());
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width);
            assert.ok(await main.locator('.ad-gallery-tile').count()>=3);
            if (process.env.ADMIN_PREVIEW_DIR && view!=='tablet')
                await page.screenshot({path:path.join(process.env.ADMIN_PREVIEW_DIR,'galeri-'+view+'.png'),animations:'disabled'});
        }
        await card.getByRole('button',{name:'Lihat gambar Lokakarya desain'}).click();
        await modal.getByRole('img',{name:'Mahasiswa meninjau poster kegiatan studio.'}).waitFor();
        await page.keyboard.press('Escape');
        await card.getByRole('button',{name:'Sunting'}).click();
        await modal.getByLabel('Judul gambar').fill('Lokakarya tim kreatif');
        await modal.getByLabel('Teks alternatif').fill('Tim menata ulang poster.');
        await submit('Simpan perubahan');
        const revised = main.locator('.ad-gallery-tile').filter({has:page.getByRole('heading',{name:'Lokakarya tim kreatif'})}).first();
        await revised.getByRole('button',{name:'Ganti berkas'}).click();
        await modal.getByLabel('Berkas pengganti').setInputFiles(file('campus-studio'));
        await submit('Ganti berkas');
        const current = await (await admin.call('GET',gallery+'/'+image.public_id)).json();
        assert.notEqual(current.image_url,image.image_url);
        const content = await admin.call('POST',prefix+'content',{kind:'section',slot:'galeri-'+marker,title:'Galeri tim '+marker,status:'draft',position:0});
        assert.equal(content.status(),201);
        draft = prefix+'content/'+(await content.json()).public_id;
        await go('konten?q='+marker);
        const row = main.locator('.ad-row').filter({hasText:marker});
        await row.locator('summary').click();
        await row.getByRole('button',{name:'Gambar',exact:true}).click();
        await modal.getByLabel('Sumber gambar').selectOption('library');
        await modal.getByLabel('Pencarian galeri').fill('Lokakarya tim kreatif');
        await modal.getByRole('button',{name:'Cari gambar'}).click();
        await modal.getByRole('button',{name:'Lokakarya tim kreatif'}).first().click();
        await submit('Simpan gambar');
        const attached = await (await admin.call('GET',draft)).json();
        assert.equal(attached.image_alt_text,'Tim menata ulang poster.');
        const snapshot = await (await admin.call('GET',attached.image_url)).body();
        await go('gambar?q='+encodeURIComponent(marker));
        await checkPixels({page,modal,tile:revised,item:current,base,admin,replacement:file('campus-atrium')});
        assert.deepEqual(await (await admin.call('GET',attached.image_url)).body(),snapshot);
        await revised.getByRole('button',{name:'Hapus'}).click(); await submit('Batal');
        await revised.getByRole('button',{name:'Hapus'}).click(); await submit('Hapus gambar');
        assert.equal((await admin.call('GET',gallery+'/'+image.public_id)).status(),404);
        assert.deepEqual(await (await admin.call('GET',attached.image_url)).body(),snapshot);

        const email = 'uji-galeri-'+marker+'@'+accounts[2].email.split('@')[1];
        await go('pengguna?q='+encodeURIComponent(email));
        await main.getByRole('button',{name:'Tambah pengguna'}).click();
        await modal.locator('[name=name]').fill('Anggota uji galeri');
        await modal.locator('[name=email]').fill(email);
        await modal.locator('[name=password]').fill('Aa7!'+randomUUID());
        await modal.locator('[name=role]').selectOption('student');
        await modal.locator('[name=status]').selectOption('active');
        await submit('Tambah pengguna');
        const added = (await (await admin.call('GET',prefix+'resources/users?q='+encodeURIComponent(email))).json()).data;
        assert.equal(added.length,1);
        createdMember = added[0].id;
        const account = main.locator('.ad-row').filter({hasText:email});
        await account.getByRole('button',{name:'Sunting'}).click();
        assert.equal(await modal.locator('[name=password]').count(),0);
        await modal.locator('[name=name]').fill('Anggota studio galeri');
        await submit('Simpan perubahan');
        await account.getByText('Anggota studio galeri',{exact:true}).waitFor();
        await account.locator('summary').click();
        await account.getByRole('button',{name:'Keluarkan dari kampus'}).click();
        await submit('Keluarkan dari kampus');
        await account.waitFor({state:'detached'});
        createdMember = null;
        await go('pengguna?q='+encodeURIComponent(person.email));
        const memberRow = main.locator('.ad-row').filter({hasText:person.email});
        const extra = async label => {
            const menu = memberRow.locator('details');
            if (!(await menu.evaluate(node=>node.open))) await menu.locator('summary').click();
            await menu.getByRole('button',{name:label,exact:true}).click();
        };
        await memberRow.getByRole('button',{name:'Lihat'}).click();
        await modal.getByText(person.email,{exact:true}).waitFor();
        await page.keyboard.press('Escape');
        await extra('Jeda akses'); await submit('Jeda akses'); memberSuspended = true;
        await memberRow.getByText('Akses dijeda',{exact:true}).waitFor();
        await extra('Keluarkan dari kampus'); await submit('Batal');
        await extra('Keluarkan dari kampus'); await submit('Keluarkan dari kampus'); memberRemoved = true;
        await memberRow.waitFor({state:'detached'});
        await main.getByRole('link',{name:'Dikeluarkan',exact:true}).click();
        await memberRow.getByRole('button',{name:'Pulihkan keanggotaan'}).click();
        await submit('Pulihkan keanggotaan'); memberRemoved = false;
        await memberRow.waitFor({state:'detached'});
        await go('pengguna?q='+encodeURIComponent(person.email));
        await memberRow.getByText('Akses dijeda',{exact:true}).waitFor();
        await extra('Aktifkan akses'); await submit('Aktifkan akses'); memberSuspended = false;
        assert.equal((await member.call('GET','/api/campus/content')).status(),200);
        console.log('Galeri, metadata, penggantian berkas, pencarian, pemilihan dari CMS, salinan setelah hapus, dan siklus keanggotaan lulus.');
    } finally {
        if (memberRemoved) await admin.call('POST',membership+'/restore');
        if (memberSuspended) await admin.call('PATCH',resource,{status:'active'});
        if (createdMember) await admin.call('DELETE',prefix+'memberships/'+createdMember);
        if (draft) await admin.call('DELETE',draft);
        for (const id of owned) await admin.call('DELETE',gallery+'/'+id);
        await browser?.close();
        await Promise.all([member.session.dispose(),admin.session.dispose()]);
    }
}
run().catch(error=>{console.error(error.message);process.exitCode=1;});
