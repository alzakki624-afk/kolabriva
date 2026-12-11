const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { randomUUID } = require('node:crypto');
const { chromium } = require('playwright-core');

const base = process.env.BASE_URL || 'http://localhost:8080';
const sample = 'Uji pengelola ' + randomUUID().slice(0, 8);
const slot = 'uji-' + randomUUID().slice(0, 8);

async function signIn(page, account) {
    await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
    await page.locator('input[name=email]').fill(account.email);
    await page.locator('input[name=password]').fill(account.password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL((url) => url.pathname === '/app' || url.pathname === '/admin');
}
async function run() {
    assert.ok(process.env.TEST_ADMIN_ACCOUNTS_FILE, 'Gunakan berkas akun sintetis khusus pengelolaan.');
    const accounts = JSON.parse(
        (await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE, 'utf8')).replace(/^\uFEFF/, '')
    );
    assert.ok(accounts.length >= 3 && accounts.slice(0,3).every(account => /@studio-uji-[a-z0-9]+\.example\.test$/.test(account.email)));
    const browser = await chromium.launch({
        headless: true,
        executablePath:
            process.env.CHROME_PATH ||
            (process.platform === 'win32'
                ? 'C:/Program Files/Google/Chrome/Application/chrome.exe'
                : '/usr/bin/google-chrome'),
    });
    try {
        const page = await browser.newPage({
            viewport: { width: 1440, height: 900 },
            locale: 'id-ID',
            reducedMotion: 'reduce',
        });
        page.setDefaultTimeout(30000);
        page.setDefaultNavigationTimeout(90000);
        const faults = [];
        page.on('pageerror', (error) => faults.push(error.message));
        await signIn(page, accounts[2]);
        assert.equal(new URL(page.url()).pathname, '/admin');
        const main = page.locator('#admin-content');
        const dialog = page.locator('#shared-dialog');
        const waitReady = () => main.locator('h2').first().waitFor({timeout:60000});
        const go = async (suffix) => {
            const response = await page.goto(base + '/admin' + suffix, { waitUntil: 'domcontentloaded' });
            assert.equal(response.status(), 200, 'Rute /admin' + suffix);
            assert.equal(new URL(page.url()).pathname, '/admin' + suffix.split('?')[0]);
            await waitReady();
        };
        async function submit(name) {
            await dialog.getByRole('button', { name, exact: true }).click();
            await dialog.waitFor({ state: 'hidden' });
        }
        const currentRow = () =>
            main
                .locator('.ad-row')
                .filter({ has: page.locator('.ad-row-info strong', { hasText: sample }) })
                .first();
        async function openExtra(row, label) {
            const menu = row.locator('details');
            if (!(await menu.evaluate((el) => el.open))) await menu.locator('summary').click();
            await menu.getByRole('button', { name: label, exact: true }).click();
        }
        async function checkWidths() {
            for (const [width, height, device] of [
                [390, 844, 'mobile'],
                [900, 900, 'tablet'],
                [1440, 900, 'desktop'],
            ]) {
                await page.setViewportSize({ width, height });
                await page.evaluate(() => document.fonts.ready);
                assert.ok(
                    await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
                    'Lebar ' + width
                );
                assert.equal(await page.locator('.ad-mobile-nav').isVisible(), width < 721);
                if (process.env.ADMIN_PREVIEW_DIR && device !== 'tablet') {
                    await fs.mkdir(process.env.ADMIN_PREVIEW_DIR, { recursive: true });
                    await page.screenshot({
                        path: path.join(process.env.ADMIN_PREVIEW_DIR, 'admin-' + device + '.png'),
                        animations: 'disabled',
                    });
                }
            }
        }
        await waitReady();
        await checkWidths();
        await go('/konten');
        await main.getByRole('button', { name: 'Buat konten' }).click();
        await dialog.getByLabel('Judul', { exact: true }).fill('Pekan Karya Mahasiswa');
        await dialog.getByLabel('Isi teks').fill('Temukan lokakarya desain, riset, dan produksi konten bersama rekan lintas prodi.');
        await dialog.getByLabel('Teks tautan').fill('Lihat kegiatan kampus');
        await dialog.getByLabel('Alamat tautan internal').fill('/app/explore');
        const preview = dialog.locator('.ad-preview');
        await preview.locator('summary').click();
        await preview.getByText('Pekan Karya Mahasiswa', { exact: true }).waitFor();
        await preview.locator('img').evaluate(image => image.decode());
        for (const width of [320, 390, 900, 1440]) {
            await page.setViewportSize({width, height: width===320 ? 568 : width===390 ? 844 : 900});
            await preview.locator('.ad-preview-card').scrollIntoViewIfNeeded();
            const geometry = await dialog.evaluate(node => {
                const actions = node.querySelector('.ad-dialog-actions').getBoundingClientRect();
                const scroll = node.querySelector('form > .ad-fields');
                return {width:document.documentElement.scrollWidth, viewport:innerWidth,
                    footer:actions.bottom, height:innerHeight, internalOverflow:scroll.scrollWidth-scroll.clientWidth};
            });
            assert.ok(geometry.width<=geometry.viewport+1 && geometry.footer<=geometry.height+1 && geometry.internalOverflow<=1);
            if (width===390 && process.env.ADMIN_PREVIEW_DIR) {
                await page.screenshot({path:path.join(process.env.ADMIN_PREVIEW_DIR,'pratinjau-konten-admin-mobile.png'),animations:'disabled'});
            }
        }
        await dialog.getByRole('combobox', { name: 'Komponen', exact: true }).selectOption('section');
        const locationField = dialog.getByLabel('Lokasi komponen');
        for (const name of ['landing-scenarios', 'landing-workflow', 'landing-audience']) {
            await locationField.fill(name);
            assert.equal(await preview.locator('strong').textContent(),'Pekan Karya Mahasiswa');
            assert.equal(await preview.locator('.ad-preview-action').textContent(),'Lihat kegiatan kampus');
            assert.equal(await preview.locator('img').count(),0);
        }
        for (const [name, file, url] of [
            ['workspace-studio','studio-prism.webp','/app/ai'],
            ['workspace-discover-people','campus-studio.webp','/app/people'],
            ['workspace-discover-projects','campus-workshop.webp','/app/explore'],
        ]) {
            await locationField.fill(name);
            assert.equal(await preview.locator('img').getAttribute('src'),'/assets/media/'+file);
            assert.equal(await preview.locator('.ad-preview-path').textContent(),'Tujuan '+url);
            assert.ok(await dialog.locator('[name=href]').isDisabled());
            assert.deepEqual(await preview.locator('.ad-preview-action').allTextContents(),
                name==='workspace-studio' ? ['Buka Studio AI'] : []);
        }
        await locationField.fill('auth-illustration');
        for (const [device, file] of [['phone','campus-workshop.webp'],['tablet','project-planner.webp'],['desktop','project-planner.webp']]) {
            await dialog.getByLabel('Tampilan ilustrasi').selectOption(device);
            const dark = await page.locator('html').getAttribute('data-theme')==='dark';
            assert.equal(await preview.locator('img').getAttribute('src'),'/assets/media/'+(device!=='phone' && dark ? 'project-planner-dark.webp' : file));
            assert.equal(await preview.locator('strong').count(), device==='desktop' ? 0 : 1);
            assert.equal(await preview.locator('.ad-preview-action').count(),0);
        }
        await dialog.getByRole('combobox', {name:'Komponen', exact:true}).selectOption('navigation');
        assert.equal(await preview.locator('strong').textContent(),'Lihat kegiatan kampus');
        assert.equal(await preview.locator('p,img').count(),0);
        await dialog.getByRole('combobox', {name:'Komponen', exact:true}).selectOption('section');
        await dialog.getByLabel('Lokasi komponen').fill(slot);
        await dialog.getByLabel('Judul', { exact: true }).fill(sample);
        await dialog.getByLabel('Isi teks').fill('Catatan pengujian antarmuka.');
        assert.equal(await preview.locator('strong').textContent(), sample);
        await dialog.getByLabel('Alamat tautan internal').fill('alamat-tanpa-garis-miring');
        await dialog.getByRole('button',{name:'Simpan draf'}).click();
        const invalidLink = dialog.getByLabel('Alamat tautan internal');
        await dialog.locator('[name=href][aria-invalid=true]').waitFor();
        assert.ok(await invalidLink.evaluate(node => node===document.activeElement));
        await invalidLink.fill('/register');
        await submit('Simpan draf');
        const contentRow = currentRow();
        await contentRow.getByText('Draf', { exact: true }).waitFor();
        await openExtra(contentRow, 'Gambar');
        const png = await page.evaluate(() => {
            const c = document.createElement('canvas');
            c.width = c.height = 64;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#416ca1';
            ctx.fillRect(0, 0, 64, 64);
            return c.toDataURL().split(',')[1];
        });
        await dialog
            .locator('input[type=file]')
            .setInputFiles({ name: 'contoh.png', mimeType: 'image/png', buffer: Buffer.from(png, 'base64') });
        await dialog.getByText('Pratinjau gambar pilihan',{exact:true}).waitFor();
        assert.ok(await dialog.locator('.ad-file-preview img').evaluate(async image => { await image.decode(); return image.naturalWidth===64; }));
        await submit('Simpan gambar');
        await contentRow.getByRole('button', { name: 'Terbitkan', exact: true }).click();
        await submit('Terbitkan');
        await contentRow.getByText('Terbit', { exact: true }).waitFor();
        await contentRow.getByRole('button', { name: 'Tarik', exact: true }).click();
        await submit('Batal');
        await contentRow.getByText('Terbit', { exact: true }).waitFor();
        await contentRow.getByRole('button', { name: 'Tarik', exact: true }).click();
        await submit('Tarik');
        await contentRow.getByText('Disembunyikan', { exact: true }).waitFor();
        await openExtra(contentRow, 'Hapus');
        await submit('Hapus');
        await contentRow.waitFor({ state: 'detached' });

        await go('/fitur');
        await main.getByRole('button', { name: 'Buat fitur' }).click();
        await dialog.getByLabel('Nama fitur').fill(sample);
        await dialog.getByLabel('Nama pada alamat halaman').fill(slot);
        await dialog.getByRole('button', { name: 'Tambah isian' }).click();
        await dialog.getByLabel('Label isian').fill('Nama kegiatan');
        await dialog.getByLabel('Kunci isian').fill('nama');
        await submit('Simpan draf');
        const feature = currentRow();
        await feature.getByRole('button', { name: 'Terbitkan' }).click();
        await submit('Terbitkan');
        await feature.getByRole('link', { name: 'Entri' }).click();
        await main.getByRole('button', { name: 'Tambah entri' }).click();
        await dialog.getByLabel('Nama kegiatan').fill(sample);
        await submit('Tambah data');
        await currentRow().getByRole('button', { name: 'Sunting' }).click();
        await dialog.getByLabel('Nama kegiatan').fill(sample + ' revisi');
        await submit('Simpan perubahan');
        await currentRow()
            .getByText(sample + ' revisi', { exact: true })
            .waitFor();
        await currentRow().getByRole('button', { name: 'Hapus' }).click();
        await submit('Hapus entri');
        await currentRow().waitFor({ state: 'detached' });
        await go('/fitur');
        await openExtra(currentRow(), 'Hapus');
        await submit('Hapus');
        await currentRow().waitFor({ state: 'detached' });
        await go('/pengguna');
        await main.getByRole('button', { name: 'Tambah pengguna' }).click();
        await dialog.locator('input[name=password]').waitFor();
        await submit('Batal');
        await go('/data?jenis=portfolio');
        const owner = await page.evaluate(() => window.Kolabriva.api('/api/user').then((user) => user.id));
        await main.getByRole('button', { name: 'Tambah data' }).click();
        await dialog.getByLabel('ID pemilik').fill(String(owner));
        await dialog.getByLabel('Judul karya').fill(sample);
        await dialog.getByLabel('Deskripsi').fill('Portofolio sintetis untuk uji pengelolaan.');
        await submit('Tambah data');
        await currentRow().getByRole('button', { name: 'Hapus' }).click();
        await submit('Hapus');
        await currentRow().waitFor({ state: 'detached' });
        assert.deepEqual(faults, []);
        const member = await browser.newPage();
        await signIn(member, accounts[0]);
        const forbidden = await member.goto(base + '/admin', { waitUntil: 'domcontentloaded' });
        assert.equal(forbidden.status(), 403);
        const denied = await member.evaluate(async () => {
            const response = await fetch('/api/admin/dashboard', { headers: { Accept: 'application/json' } });
            return response.status;
        });
        assert.equal(denied, 403);
        console.log(
            'Dasbor pengelola, tiga lebar, CMS/gambar, terbit/tarik, perancang, CRUD entri/portofolio dan pembatasan anggota lulus.'
        );
    } finally {
        await browser.close();
    }
}
run().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
