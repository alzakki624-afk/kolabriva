const assert = require('node:assert/strict');

// Render the three actual synth patches without requiring a loudspeaker in CI.
async function verifyMotifs(page) {
    const rendered = await page.evaluate(async () => {
        const { playMotif } = await import('/assets/shared/notification-audio.js');
        async function measure(tone, volume) {
            const context = new OfflineAudioContext(1, 44100, 44100);
            playMotif(context, tone, volume);
            const samples = (await context.startRendering()).getChannelData(0);
            return Array.from({ length: 10 }, (_, n) => {
                let energy = 0;
                for (const sample of samples.subarray(4410 * n, 4410 * (n + 1))) energy += sample * sample;
                return +energy.toFixed(5);
            });
        }
        const tones = [];
        for (const name of ['crystal', 'pulse', 'bloom']) tones.push(await measure(name, 45));
        return { tones, quiet: await measure('crystal', 12), muted: await measure('crystal', 0) };
    });
    assert.equal(new Set(rendered.tones.map(values => values.join(','))).size, 3);
    assert.ok(rendered.tones.every(values => values.some(n => n > 0) && values.at(-1) === 0));
    assert.ok(Math.max(...rendered.quiet) < Math.max(...rendered.tones[0]));
    assert.ok(rendered.muted.every(n => n === 0));
}

async function checkNotificationSound(page) {
    await verifyMotifs(page);
    const trigger = page.locator('#wk-content [data-appearance]').first();
    const panel = page.locator('#shared-dialog');
    const toggle = panel.getByRole('checkbox', {name: 'Bunyi notifikasi'});
    const tone = panel.getByRole('combobox', {name: 'Nada notifikasi'});
    const volume = panel.getByRole('slider', {name: 'Volume notifikasi'});
    const listen = panel.getByRole('button', {name: 'Dengarkan contoh'});
    const count = () => page.evaluate(() => window.completedChimes);
    async function setVolume(value) {
        await volume.focus();
        await page.keyboard.press('Home');
        for (let n = 0; n < Number(value); n++) await page.keyboard.press('ArrowRight');
        assert.equal(await volume.inputValue(), String(value));
    }
    async function apply() {
        await panel.getByRole('button', {name: 'Terapkan'}).click();
        await panel.waitFor({state: 'hidden'});
    }
    async function poll() {
        const loaded = page.waitForResponse(response => new URL(response.url()).pathname === '/api/notifications');
        await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
        await loaded;
    }
    await trigger.click();
    const previous = { sound: await toggle.isChecked(), tone: await tone.inputValue(), volume: await volume.inputValue() };
    try {
        await toggle.check();
        await tone.selectOption('pulse');
        await setVolume(32);
        const before = await count();
        await listen.click();
        await page.waitForFunction(n => window.completedChimes === n + 3, before);
        await apply();
        await page.reload();
        await trigger.click();
        assert.equal(await toggle.isChecked(), true);
        assert.equal(await tone.inputValue(), 'pulse');
        assert.equal(await volume.inputValue(), '32');
        await tone.selectOption('bloom');
        await toggle.uncheck();
        assert.equal(await page.evaluate(() => window.Kolabriva.soundEnabled()), true);
        await page.keyboard.press('Escape');
        await panel.waitFor({state: 'hidden'});
        await trigger.click();
        assert.equal(await tone.inputValue(), 'pulse');
        assert.equal(await toggle.isChecked(), true);
        await panel.getByRole('button', {name: 'Batal'}).click();

        let notificationId = 'ringtone-test';
        await page.route('**/api/notifications', route => route.fulfill({
            json: [{id: notificationId, read_at: null, title: 'Undangan proyek uji', created_at: new Date().toISOString()}],
        }));
        const enabled = await count();
        await poll();
        await page.waitForFunction(n => window.completedChimes === n + 3, enabled);
        assert.match(await page.locator('#toast-region').innerText(), /notifikasi baru/i);
        await poll();
        await page.waitForTimeout(900);
        assert.equal(await count(), enabled + 3, 'Satu notifikasi dibunyikan satu kali');
        await trigger.click();
        await toggle.uncheck();
        await apply();
        notificationId = 'ringtone-muted-test';
        await poll();
        await page.waitForTimeout(900);
        assert.equal(await count(), enabled + 3, 'Notifikasi baru saat dibisukan tetap senyap');
    } finally {
        await page.unroute('**/api/notifications');
        if (!await panel.isVisible()) await trigger.click();
        await toggle.check();
        await tone.selectOption(previous.tone);
        await setVolume(previous.volume);
        await toggle.setChecked(previous.sound);
        await apply();
    }
    console.log('Tiga motif, volume, pratinjau, pembatalan, persistensi, notifikasi baru dan bisu lulus.');
}

module.exports = {checkNotificationSound, verifyMotifs};
