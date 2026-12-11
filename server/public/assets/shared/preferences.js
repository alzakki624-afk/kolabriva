import { createNotificationAudio } from './notification-audio.js';

export function initializePreferences({ api, dialog, closeDialog, toast }) {
    const { defaults, ranges, tones, normalized, read, preferredDark, storageKey } = window.KolabrivaAppearance;
    const user = document.documentElement.dataset.workspaceUser;
    let saved = read();
    let current = { ...saved };
    let editing = false;
    let refreshPanel;
    let initialRead;
    const touched = new Set();
    const audio = createNotificationAudio(() => saved);
    const paint = () => window.KolabrivaAppearance.paint({ ...current, sound: saved.sound });
    preferredDark.addEventListener('change', paint);

    function remember(values) {
        saved = { ...values };
        try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch {}
    }

    function readAccount() {
        if (!user) return Promise.resolve();
        if (initialRead) return initialRead;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        initialRead = api('/api/preferences', { signal: controller.signal }).then(({ preferences }) => {
            if (!preferences) return;
            remember(normalized(preferences));
            for (const key of Object.keys(saved)) {
                if (!editing || !touched.has(key)) current[key] = saved[key];
            }
            if (refreshPanel) refreshPanel();
            else paint();
        }).catch(error => {
            initialRead = null;
            if (error.name === 'AbortError') throw new Error('Sinkronisasi tertunda. Coba terapkan pengaturan lagi.');
            throw error;
        }).finally(() => clearTimeout(timeout));
        return initialRead;
    }
    void readAccount().catch(() => {});

    function open(trigger) {
        if (editing) return;
        editing = true;
        touched.clear();
        current = { ...saved };
        void readAccount().catch(() => {});
        const panel = document.createElement('section');
        panel.className = 'preference-panel';
        panel.innerHTML = `
            <div class="pref-scroll">
                <fieldset class="pref-group"><legend>Mode tampilan</legend>
                    <div class="pref-themes">
                        <button type="button" data-mode="light"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>Terang</button>
                        <button type="button" data-mode="dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.2A8.8 8.8 0 0 1 9.8 3.5a9 9 0 1 0 10.7 10.7Z"/></svg>Gelap</button>
                        <button type="button" data-mode="system"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v3m-4 0h8"/></svg>Sistem</button>
                    </div>
                </fieldset>
                <fieldset class="pref-group"><legend>Material kaca</legend>
                    <div class="pref-preview"><div class="glass glass-optical"><div class="pref-sample-caption"><span>Pratinjau kartu proyek</span><strong>Pameran karya kampus</strong></div></div></div>
                    <div class="pref-ranges"></div>
                </fieldset>
                <fieldset class="pref-group"><legend>Gerak dan suara</legend>
                    <label class="pref-check">Kurangi animasi<input type="checkbox" name="reducedMotion"></label>
                    <label class="pref-check">Bunyi notifikasi<input type="checkbox" name="sound"></label>
                    <fieldset class="pref-audio" aria-label="Pilihan bunyi notifikasi">
                        <label for="pref-tone">Nada notifikasi</label>
                        <select id="pref-tone" name="notification_tone"></select>
                        <div class="pref-volume"></div>
                        <button type="button" class="pref-listen" data-listen>
                            <svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="m6 3 11 7-11 7z" fill="currentColor"/></svg>
                            Dengarkan contoh
                        </button>
                        <span class="pref-audio-status" role="status"></span>
                    </fieldset>
                </fieldset>
                <button type="button" class="pref-reset">Pulihkan pengaturan awal</button>
            </div>
            <div class="pref-status" role="status"></div>
            <div class="pref-actions"><button type="button" data-cancel>Batal</button><button type="button" data-save>Terapkan</button></div>`;
        const refreshControls = [];
        const soundOptions = panel.querySelector('.pref-audio');
        const toneSelect = soundOptions.querySelector('select');
        const listen = soundOptions.querySelector('[data-listen]');
        const soundStatus = soundOptions.querySelector('.pref-audio-status');
        let previewRequest = 0;
        function clearPreview() {
            ++previewRequest;
            audio.cancelPreview();
            soundStatus.textContent = '';
        }
        for (const [value, label] of Object.entries(tones)) toneSelect.add(new Option(label, value));
        toneSelect.onchange = () => {
            clearPreview();
            touched.add('notification_tone');
            current.notification_tone = toneSelect.value;
        };
        listen.onclick = async () => {
            const request = ++previewRequest;
            const {notification_tone: tone, notification_volume: volume} = current;
            const played = await audio.preview(tone, volume);
            if (!panel.isConnected || request !== previewRequest) return;
            soundStatus.textContent = played ? 'Contoh nada ' + tones[tone] + ' diputar.'
                : 'Peramban belum dapat memutar bunyi. Periksa izin audio situs. Notifikasi tetap muncul di layar.';
        };
        refreshControls.push(() => {
            soundOptions.disabled = !current.sound;
            listen.disabled = !current.notification_volume;
            toneSelect.value = current.notification_tone;
        });
        for (const [key, title, min, max, unit] of [...ranges, ['notification_volume', 'Volume notifikasi', 0, 100, '%']]) {
            const label = document.createElement('label');
            label.className = 'preference-row';
            label.innerHTML = '<span></span><output></output><input type="range">';
            const input = label.querySelector('input');
            const output = label.querySelector('output');
            label.querySelector('span').textContent = title;
            input.min = min;
            input.max = max;
            input.setAttribute('aria-label', title);
            const sync = () => {
                input.value = current[key];
                output.textContent = current[key] + unit;
                input.style.setProperty('--range-fill', 100 * (current[key] - min) / (max - min) + '%');
                input.setAttribute('aria-valuetext', output.textContent);
            };
            input.oninput = () => {
                touched.add(key);
                current[key] = input.valueAsNumber;
                if (key === 'notification_volume') { clearPreview(); listen.disabled = !current[key]; }
                sync();
                paint();
            };
            refreshControls.push(sync);
            panel.querySelector(key === 'notification_volume' ? '.pref-volume' : '.pref-ranges').append(label);
        }
        for (const button of panel.querySelectorAll('[data-mode]')) {
            refreshControls.push(() => button.setAttribute('aria-pressed', current.theme === button.dataset.mode));
            button.onclick = () => { touched.add('theme'); current.theme = button.dataset.mode; refresh(); };
        }
        for (const checkbox of panel.querySelectorAll('input[type=checkbox]')) {
            refreshControls.push(() => { checkbox.checked = current[checkbox.name]; });
            checkbox.onchange = () => {
                touched.add(checkbox.name);
                current[checkbox.name] = checkbox.checked;
                if (checkbox.name === 'sound') clearPreview();
                refresh();
            };
        }
        function refresh() { for (const sync of refreshControls) sync(); paint(); }
        refreshPanel = refresh;
        panel.querySelector('.pref-reset').onclick = () => {
            clearPreview();
            for (const key of Object.keys(defaults)) touched.add(key);
            current = { ...defaults };
            refresh();
        };
        panel.querySelector('[data-cancel]').onclick = closeDialog;
        refresh();
        const modal = dialog('Tampilan & suara', panel, trigger);
        let saving = false;
        const guard = event => { if (saving) event.preventDefault(); };
        modal.addEventListener('cancel', guard);
        modal.addEventListener('close', () => {
            clearPreview();
            modal.removeEventListener('cancel', guard);
            editing = false;
            refreshPanel = null;
            touched.clear();
            current = { ...saved };
            paint();
        }, { once: true });
        panel.querySelector('[data-save]').onclick = async () => {
            if (saving) return;
            saving = true;
            clearPreview();
            if (current.sound && current.notification_volume) void audio.activate();
            panel.querySelector('.pref-status').textContent = '';
            panel.setAttribute('aria-busy', 'true');
            panel.querySelector('.pref-scroll').inert = true;
            const cancel = panel.querySelector('[data-cancel]');
            const submit = panel.querySelector('[data-save]');
            const close = modal.querySelector('.dialog-close');
            submit.textContent = 'Menyimpan…';
            cancel.disabled = submit.disabled = close.disabled = true;
            try {
                await readAccount();
                const next = { ...current };
                if (user) await api('/api/preferences', { method: 'PUT', body: next });
                remember(next);
                closeDialog();
                toast('Preferensi tersimpan.');
            } catch (error) {
                panel.querySelector('.pref-status').textContent = error.message;
            } finally {
                saving = false;
                panel.removeAttribute('aria-busy');
                panel.querySelector('.pref-scroll').inert = false;
                cancel.disabled = submit.disabled = close.disabled = false;
                submit.textContent = 'Terapkan';
                if (modal.open) submit.focus({preventScroll: true});
            }
        };
    }
    return { open, audio };
}
