const assert = require('node:assert/strict');

// Simulate a slow account read without altering any user's saved settings.
async function verifyPreferenceSync(browser, base) {
    const context = await browser.newContext();
    const probe = await context.newPage();
    const baseline = {
        theme: 'light', strength: 70, transparency: 58, blur: 11,
        brightness: 118, saturation: 135, reducedMotion: false, sound: false,
        notification_tone: 'crystal', notification_volume: 45,
    };
    let release;
    const waiting = new Promise(resolve => { release = resolve; });
    let saved;
    try {
        await probe.route('**/login', async route => {
            const response = await route.fetch();
            const html = (await response.text()).replace('<html lang="id"', '<html lang="id" data-workspace-user="preferences-test"');
            await route.fulfill({ response, body: html });
        });
        await probe.route('**/api/preferences', async route => {
            if (route.request().method() === 'PUT') {
                saved = route.request().postDataJSON();
                await route.fulfill({ json: { preferences: saved } });
                return;
            }
            await waiting;
            await route.fulfill({ json: { preferences: baseline } });
        });
        const initial = probe.waitForRequest(req => req.url().endsWith('/api/preferences'));
        await probe.goto(base + '/login');
        await initial;
        const trigger = probe.locator('[data-appearance]:visible').first();
        await trigger.click();
        const panel = probe.getByRole('dialog');
        await panel.waitFor({ state: 'visible', timeout: 2500 });
        await panel.getByRole('button', { name: 'Gelap', exact: true }).click();
        await panel.getByRole('button', { name: 'Terapkan' }).click();
        assert.equal(saved, undefined);
        release();
        await panel.waitFor({ state: 'hidden' });
        assert.deepEqual(saved, { ...baseline, theme: 'dark' }, 'Simpan pilihan yang disentuh dan pertahankan pengaturan akun lainnya');
        await trigger.click();
        const blur = panel.getByRole('slider', { name: 'Blur latar' });
        assert.equal(await blur.inputValue(), String(baseline.blur));
        await blur.focus();
        await probe.keyboard.press('End');
        await probe.keyboard.press('Escape');
        await panel.waitFor({ state: 'hidden' });
        await probe.waitForFunction(expected => document.documentElement.style.getPropertyValue('--glass-blur') === expected,
            baseline.blur + 'px');
        assert.ok(await trigger.evaluate(el => el === document.activeElement));
    } finally {
        release();
        await context.close();
    }
}

module.exports = { verifyPreferenceSync };
