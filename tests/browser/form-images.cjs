const assert = require('node:assert/strict');
const {randomUUID} = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const imageFile = name => path.join(__dirname, '../../server/public/assets/media', name + '.webp');

async function visibleImage(image, alt) {
    await image.waitFor();
    assert.equal(await image.getAttribute('alt'), alt);
    await image.evaluate(async el => {
        await el.decode();
        if (!el.naturalWidth) throw Error('Berkas gambar belum termuat');
    });
}

async function run() {
    const accounts = JSON.parse(await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE,'utf8'));
    assert.ok(accounts.slice(0,3).every(a => /@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const admin = await loginApi(base, accounts[2]);
    const member = await loginApi(base, accounts[0]);
    const browser = await chromium.launch({headless:true, executablePath:process.env.CHROME_PATH ||
        (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome')});
    const marker = randomUUID().slice(0,8);
    const owned = new Set();
    const galleryTitle = 'Atrium kampus ' + marker;
    try {
        const csrf = (await admin.session.storageState()).cookies.find(cookie => cookie.name === 'XSRF-TOKEN');
        const upload = await admin.session.post('/api/admin/media', {
            headers:{'X-XSRF-TOKEN':decodeURIComponent(csrf.value)},
            multipart:{title:galleryTitle, alt_text:'Pertemuan di atrium kampus.',
                image:{name:'atrium.webp',mimeType:'image/webp',buffer:await fs.readFile(imageFile('campus-atrium'))}},
        });
        assert.equal(upload.status(),201);
        owned.add('/api/admin/media/' + (await upload.json()).public_id);
        const page = await browser.newPage({storageState:await admin.session.storageState(),reducedMotion:'reduce',viewport:{width:390,height:844}});
        const publicPage = await browser.newPage({storageState:await member.session.storageState(),reducedMotion:'reduce',viewport:{width:390,height:844}});
        page.setDefaultTimeout(60000);
        publicPage.setDefaultTimeout(60000);
        const modal = page.locator('#shared-dialog');
        const attachment = modal.locator('.ad-attachment');
        const save = async label => {
            await modal.getByRole('button',{name:label,exact:true}).click();
            await modal.waitFor({state:'hidden'});
        };
        for (const kind of ['content','features']) {
            const feature = kind === 'features';
            const name = feature ? 'fitur' : 'konten';
            const index = '/api/admin/' + kind;
            const title = feature ? 'Jurnal lokakarya desain' : 'Kabar dari studio desain';
            const slug = 'studio-foto-' + marker;
            const firstAlt = 'Tim berdiskusi di lokakarya kampus.';
            const secondAlt = 'Suasana atrium tempat tim berkumpul.';
            await page.goto(base + '/admin/' + (feature ? 'fitur' : 'konten'));
            await page.getByRole('button',{name:'Buat '+name,exact:true}).click();
            if (feature) {
                await modal.getByLabel('Nama fitur').fill(title);
                await modal.getByLabel('Nama pada alamat halaman').fill(slug);
                await modal.getByLabel('Petunjuk bagi anggota').fill('Simpan kegiatan tim dan rencana lokakarya berikutnya.');
                await modal.getByRole('button',{name:'Tambah isian'}).click();
                await modal.getByLabel('Label isian').fill('Nama kegiatan');
                await modal.getByLabel('Kunci isian').fill('kegiatan');
            } else {
                await modal.getByRole('combobox',{name:'Komponen',exact:true}).selectOption('section');
                await modal.getByLabel('Lokasi komponen').fill(slug);
                await modal.getByLabel('Judul',{exact:true}).fill(title);
                await modal.getByLabel('Isi teks').fill('Agenda dan dokumentasi kegiatan studio.');
            }
            const fileInput = attachment.locator('[data-attachment-upload]');
            await fileInput.setInputFiles({name:'lokakarya-kampus.webp',mimeType:'image/webp',
                buffer:await fs.readFile(imageFile('campus-workshop'))});
            assert.equal(await fileInput.evaluate(el => el.files[0]?.name),'lokakarya-kampus.webp');
            await attachment.locator('[data-attachment-alt]').fill(firstAlt);
            await attachment.locator('[data-attachment-preview]').evaluate(el => el.decode());
            if (feature && process.env.FORM_IMAGE_PREVIEW_FILE) {
                await attachment.scrollIntoViewIfNeeded();
                await page.evaluate(() => document.fonts.ready);
                await page.screenshot({path:process.env.FORM_IMAGE_PREVIEW_FILE,animations:'disabled'});
            }
            if (feature) {
                await attachment.getByRole('button',{name:'Pangkas dan putar'}).click();
                await attachment.getByLabel('Rasio pangkas tengah').selectOption('1');
                await attachment.getByRole('button',{name:'Putar 90° ke kanan'}).click();
                await attachment.locator('canvas').waitFor();
            }
            const creation = page.waitForResponse(r => new URL(r.url()).pathname === index && r.request().method() === 'POST');
            await save('Simpan draf');
            const response = await creation;
            assert.equal(response.status(),201);
            const resource = index+'/'+(await response.json()).public_id;
            owned.add(resource);
            const read = async () => (await admin.call('GET',resource)).json();
            const row = page.locator('.ad-row').filter({hasText:title}).first();
            const checkDetail = async alt => {
                const fresh = page.waitForResponse(r => new URL(r.url()).pathname === resource && r.request().method() === 'GET');
                await row.getByRole('button',{name:'Lihat',exact:true}).click();
                assert.equal((await fresh).status(),200);
                await modal.getByRole('heading',{name:'Detail '+name,exact:true}).waitFor();
                await modal.getByRole('heading',{name:title,exact:true}).waitFor();
                if (alt) await visibleImage(modal.locator('img').first(),alt);
                else assert.equal(await modal.locator('img').count(),0);
                if (feature && alt === firstAlt)
                    assert.ok(await modal.locator('img').first().evaluate(img => img.naturalWidth === img.naturalHeight));
                await page.keyboard.press('Escape');
            };
            const original = await read();
            assert.equal(original.status,'draft');
            assert.equal(original.image_alt_text,firstAlt);
            await checkDetail(firstAlt);
            await row.getByRole('button',{name:'Sunting',exact:true}).click();
            await attachment.getByRole('button',{name:'Hapus dari formulir',exact:true}).click();
            await page.keyboard.press('Escape');
            assert.equal((await read()).image_url,original.image_url);
            await row.getByRole('button',{name:'Sunting',exact:true}).click();
            await attachment.getByRole('button',{name:'Pilih dari galeri',exact:true}).click();
            await modal.getByLabel('Pencarian galeri').fill(galleryTitle);
            await modal.getByRole('button',{name:'Cari gambar',exact:true}).click();
            await modal.getByRole('button',{name:galleryTitle,exact:true}).click();
            await attachment.locator('[data-attachment-alt]').fill(secondAlt);
            await save('Simpan draf');
            assert.notEqual((await read()).image_url,original.image_url);
            await checkDetail(secondAlt);
            await row.getByRole('button',{name:'Terbitkan',exact:true}).click();
            await save('Terbitkan');
            await row.getByText('Terbit',{exact:true}).waitFor();
            if (feature) {
                await publicPage.goto(base+'/app/features');
                await visibleImage(publicPage.locator(`a[href="/app/features/${slug}"] img`),secondAlt);
                await publicPage.locator(`a[href="/app/features/${slug}"]`).click();
                await visibleImage(publicPage.locator('#wk-content .wk-module-cover'),secondAlt);
                await publicPage.getByRole('button',{name:'Tambah catatan',exact:true}).click();
                await visibleImage(publicPage.locator('#shared-dialog .wk-form-cover'),secondAlt);
                await publicPage.keyboard.press('Escape');
            }
            await row.getByRole('button',{name:'Sunting',exact:true}).click();
            await attachment.getByRole('button',{name:'Hapus dari formulir',exact:true}).click();
            await save('Simpan perubahan');
            assert.equal((await read()).image_url,null);
            await checkDetail(null);
            if (feature) {
                await publicPage.reload();
                await publicPage.locator('#wk-content[aria-busy=false]').waitFor();
                assert.equal(await publicPage.locator('#wk-content .wk-module-cover').count(),0);
            }
            await row.getByRole('button',{name:'Tarik',exact:true}).click();
            await save('Tarik');
            await row.getByText('Disembunyikan',{exact:true}).waitFor();
            await row.locator('summary').click();
            await row.getByRole('button',{name:'Hapus',exact:true}).click();
            await save('Hapus');
            assert.equal((await admin.call('GET',resource)).status(),404);
            owned.delete(resource);
            console.log('Form '+name+' lulus: unggah dalam draf, detail fresh, batal, pilih galeri, terbit, hapus gambar dan hapus item.');
        }
    } finally {
        for (const route of [...owned].reverse()) await admin.call('DELETE',route);
        await browser.close();
        await Promise.all([admin.session.dispose(),member.session.dispose()]);
    }
}
run().catch(error => {console.error(error); process.exitCode=1;});
