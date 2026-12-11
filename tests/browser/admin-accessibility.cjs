const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright-core');

const base = process.env.BASE_URL || 'http://localhost:8080';

async function run() {
    assert.ok(process.env.TEST_ADMIN_ACCOUNTS_FILE, 'Gunakan berkas akun sintetis pengelola.');
    const fixture = JSON.parse(
        (await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE, 'utf8')).replace(/^\uFEFF/, '')
    );
    const { email, password } = fixture[2];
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
            reducedMotion: 'reduce',
            viewport: { width: 390, height: 844 },
        });
        page.setDefaultNavigationTimeout(90000);
        await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
        await page.evaluate((body) => window.Kolabriva.api('/login', { method: 'POST', body }), {
            email,
            password,
        });
        // A same-origin test asset preserves the application's script policy during this audit.
        await page.route('**/assets/admin-test-audit.js', (route) =>
            route.fulfill({
                path: require.resolve('axe-core/axe.min.js'),
                contentType: 'application/javascript',
            })
        );
        const findings = [];
        let states = 0;
        async function audit(name) {
            for (const [width, theme] of [
                [390, 'light'],
                [1440, 'dark'],
            ]) {
                await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
                await page.evaluate(async (theme) => {
                    const appearance = window.KolabrivaAppearance;
                    appearance.paint(appearance.normalized({ theme, reducedMotion: true }));
                    await document.fonts.ready;
                    await new Promise(requestAnimationFrame);
                }, theme);
                const violations = await page.evaluate(async () => {
                    const result = await axe.run(document, {
                        runOnly: {
                            type: 'tag',
                            values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'],
                        },
                    });
                    return result.violations.map(({ id, nodes }) => ({
                        id,
                        targets: nodes.map((node) => node.target),
                    }));
                });
                if (violations.length) findings.push({ name, width, theme, violations });
                ++states;
            }
        }
        for (const [route, create] of [
            ['', null],
            ['/konten', 'Buat konten'],
            ['/gambar', 'Tambah gambar'],
            ['/pengguna', 'Tambah pengguna'],
            ['/data', 'Tambah data'],
            ['/fitur', 'Buat fitur'],
        ]) {
            await page.goto(base + '/admin' + route, { waitUntil: 'domcontentloaded' });
            await page.locator('#admin-content h2').first().waitFor();
            await page.addScriptTag({ url: base + '/assets/admin-test-audit.js' });
            await page.keyboard.press('Tab');
            assert.ok(await page.locator('.ad-skip').evaluate((node) => node === document.activeElement));
            await page.keyboard.press('Enter');
            assert.ok(await page.locator('#admin-main').evaluate((node) => node === document.activeElement));
            const account = page.locator('.ad-account-menu summary');
            await account.focus();
            await page.keyboard.press('Enter');
            await page.getByRole('link', { name: 'Profil saya' }).waitFor();
            await page.keyboard.press('Escape');
            assert.ok(
                await account.evaluate((node) => node === document.activeElement && !node.parentElement.open)
            );
            await audit('Daftar ' + (route || '/admin'));
            if (!create) continue;
            const control = page.locator('#admin-content').getByRole('button', { name: create });
            await control.focus();
            await page.keyboard.press('Enter');
            const dialog = page.getByRole('dialog');
            await dialog.waitFor();
            assert.ok(
                await dialog.locator('.dialog-close').evaluate((node) => node === document.activeElement)
            );
            if (route === '/konten') {
                await dialog.locator('.ad-preview summary').focus();
                await page.keyboard.press('Enter');
                await dialog.locator('.ad-preview-card').waitFor();
            }
            if (route === '/fitur') {
                const add = dialog.getByRole('button', { name: 'Tambah isian' });
                await add.focus();
                await page.keyboard.press('Enter');
                assert.ok(
                    await dialog.getByLabel('Label isian').evaluate((node) => node === document.activeElement)
                );
            }
            await audit('Dialog ' + route);
            if (route === '/konten' || route === '/fitur') {
                const imageForm = dialog.getByRole('region', { name: 'Gambar formulir' });
                await imageForm.getByLabel('Unggah atau ganti gambar').setInputFiles(
                    path.resolve(__dirname, '../../server/public/assets/media/campus-workshop.webp'));
                await imageForm.getByLabel('Teks alternatif gambar').fill('Lokakarya mahasiswa.');
                await imageForm.getByRole('button', { name: 'Pangkas dan putar' }).focus();
                await page.keyboard.press('Enter');
                const ratio = imageForm.getByLabel('Rasio pangkas tengah');
                await ratio.selectOption('1');
                assert.ok(await ratio.evaluate(node => node === document.activeElement));
                await imageForm.getByRole('img', { name: 'Pratinjau pangkasan' }).waitFor();
                await audit('Gambar pada formulir ' + route);
            }
            await page.keyboard.press('Escape');
            await dialog.waitFor({ state: 'hidden' });
            assert.ok(await control.evaluate((node) => node === document.activeElement));
        }
        assert.deepEqual(findings, []);
        console.log(
            states,
            'keadaan axe lulus; tautan lompat, menu akun, editor, Escape dan pengembalian fokus lulus pada enam rute.'
        );
    } finally {
        await browser.close();
    }
}
run().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
