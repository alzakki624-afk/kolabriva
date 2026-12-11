const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const {randomUUID} = require('node:crypto');
const {chromium} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const sampleImage = '/assets/media/studio-prism.webp';

async function checkPublicTemplates(browser) {
    const context = await browser.newContext({reducedMotion:'reduce'});
    const page = await context.newPage();
    const items = [
        {kind:'hero',slot:'landing-hero',title:'Proyek pameran',body:'Siapkan pameran kampus.',label:'Ikut tim',href:'/register',image_url:sampleImage},
        {kind:'section',slot:'landing-scenarios',title:'Kegiatan dari kampus'},
        {kind:'navigation',slot:'agenda',title:'Agenda pameran',href:'/register'},
        {kind:'section',slot:'pameran',title:'Kelas kurasi',body:'Lokakarya anggota.'},
        {kind:'section',slot:'auth-illustration',title:'Kru pameran',body:'Panitia kampus',image_url:sampleImage},
    ];
    try {
        // The public origin is assigned to the pilot. Exercise its templates without editing the pilot tenant.
        await page.route('**/api/public/content', route => route.fulfill({json:{data:items}}));
        for (const width of [390, 1440]) {
            await page.setViewportSize({width,height:900});
            await page.goto(base);
            await page.getByRole('heading',{name:items[0].title}).waitFor();
            assert.equal(await page.locator('.pub-hero-photo').getAttribute('src'),sampleImage);
            assert.equal(await page.locator('.pub-hero-cta').getAttribute('href'),'/register');
            assert.equal(await page.locator('#scenarios-title').textContent(),items[1].title);
            assert.equal(await page.locator('.pub-campus-menu a').textContent(),items[2].title);
            assert.equal(await page.locator('#public-navigation a').last().textContent(),items[2].title);
            await page.getByRole('heading',{name:items[3].title}).waitFor();
            for (const route of ['/login','/register']) {
                await page.goto(base + route);
                await page.waitForFunction(() => document.querySelectorAll('[data-campus-image]').length === 2);
                assert.equal(await page.locator('.pub-pass-details strong').textContent(),items[4].title);
                assert.equal(await page.locator('.pub-pass-details small').textContent(),items[4].body);
            }
        }
        const longName = 'KolaborasiLintasProgramStudiDanOrganisasiMahasiswa'.repeat(2);
        items[0].title = items[0].body = items[1].title = items[1].body = items[4].title = items[4].body = longName;
        items[0].label = 'Lihat' + longName.slice(0,45);
        for (const route of ['/', '/login']) {
            await page.goto(base + route);
            await page.waitForFunction(value => [...document.querySelectorAll('.pub-hero h1,.pub-pass-details strong')]
                .some(node=>node.textContent===value),longName);
            await page.evaluate(()=>document.fonts.ready);
            for (const width of [320,390,768,1024,1440]) {
                await page.setViewportSize({width,height:850});
                const overflow = await page.evaluate(()=>{
                    const items = document.querySelectorAll('.pub-hero h1,.pub-hero-description,.pub-hero-cta,.pub-section-heading h2,.pub-section-heading > p');
                    return document.documentElement.scrollWidth > innerWidth+1 ||
                        [...items].some(el=>el.clientWidth && el.scrollWidth>el.clientWidth+2);
                });
                assert.equal(overflow,false,'Konten panjang pada '+route+' dan lebar '+width);
            }
        }
    } finally {
        await context.close();
    }
}

async function run() {
    const accounts = JSON.parse(await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE,'utf8'));
    assert.ok(accounts.length >= 3 && accounts.slice(0,3).every(a => /@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const admin = await loginApi(base,accounts[2]);
    const member = await loginApi(base,accounts[0]);
    let browser, blockUrl;
    try {
        const title = 'Studio kegiatan ' + randomUUID().slice(0,8);
        const created = await admin.call('POST','/api/admin/content',{kind:'section',slot:'workspace-studio',title,body:'Susun rencana kegiatan.'});
        assert.equal(created.status(),201);
        const id = (await created.json()).public_id;
        blockUrl = '/api/admin/content/' + id;
        const csrf = (await admin.session.storageState()).cookies.find(cookie => cookie.name === 'XSRF-TOKEN');
        const imagePath = path.resolve(__dirname,'../../server/public' + sampleImage);
        const uploaded = await admin.session.post(blockUrl + '/image',{
            headers:{'X-XSRF-TOKEN':decodeURIComponent(csrf.value)},
            multipart:{image:{name:'prisma.webp',mimeType:'image/webp',buffer:await fs.readFile(imagePath)}},
        });
        assert.equal(uploaded.status(),200);
        const directory = () => member.call('GET','/api/campus/content').then(response => response.json());
        assert.ok(!(await directory()).data.some(item => item.public_id === id));
        assert.equal((await admin.call('PATCH',blockUrl,{status:'published'})).status(),200);
        const item = (await directory()).data.find(item => item.public_id === id);
        assert.ok(item.image_url);
        const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
            ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome');
        browser = await chromium.launch({executablePath,headless:true});
        const page = await browser.newPage({storageState:await member.session.storageState(),reducedMotion:'reduce'});
        await page.goto(base + '/app');
        const card = page.locator('.wk-ai-card');
        await card.getByRole('heading',{name:title}).waitFor();
        assert.equal(await card.locator('img').getAttribute('src'),item.image_url);
        await card.locator('img').evaluate(img => img.decode());
        assert.equal((await admin.call('PATCH',blockUrl,{title:'Pertanyaan kegiatan'})).status(),200);
        await page.reload();
        await card.getByRole('heading',{name:'Pertanyaan kegiatan'}).waitFor();
        assert.equal((await admin.call('PATCH',blockUrl,{status:'hidden'})).status(),200);
        assert.equal((await member.call('GET',item.image_url)).status(),404);
        const contentLoaded = page.waitForResponse(url => url.url().endsWith('/api/campus/content'));
        await page.reload();
        await contentLoaded;
        assert.notEqual(await card.locator('h2').textContent(),'Pertanyaan kegiatan');
        await checkPublicTemplates(browser);
        console.log('CMS kampus dan gambar teruji dari draf sampai ditarik. Templat publik, masuk, dan daftar lulus pada dua ukuran.');
    } finally {
        if (browser) await browser.close();
        if (blockUrl) assert.equal((await admin.call('DELETE',blockUrl)).status(),204);
        await Promise.all([admin.session.dispose(),member.session.dispose()]);
    }
}

run().catch(error => {console.error(error);process.exitCode = 1});
