(() => {
    'use strict';

    const root = document.documentElement;
    const guestKey = 'kolabriva.appearance.v2';
    const storageKey = root.dataset.workspaceUser ? guestKey + '.' + root.dataset.workspaceUser : guestKey;
    const preferredDark = matchMedia('(prefers-color-scheme: dark)');
    const defaults = Object.freeze({
        theme: 'light', strength: 86, transparency: 62, blur: 18,
        brightness: 105, saturation: 155, reducedMotion: false, sound: false,
        notification_tone: 'crystal', notification_volume: 45,
    });
    const tones = Object.freeze({ crystal: 'Kristal', pulse: 'Denyut', bloom: 'Mekar' });
    const ranges = [
        ['strength', 'Intensitas kaca', 0, 100, '%'],
        ['transparency', 'Transparansi', 20, 90, '%'],
        ['blur', 'Blur latar', 0, 40, ' px'],
        ['brightness', 'Kecerahan', 70, 130, '%'],
        ['saturation', 'Saturasi', 100, 180, '%'],
    ];

    function normalized(input) {
        const values = { ...defaults };
        if (!input || typeof input !== 'object') return values;
        if (['system', 'light', 'dark'].includes(input.theme)) values.theme = input.theme;
        values.sound = input.sound === true;
        if (Object.hasOwn(tones, input.notification_tone)) values.notification_tone = input.notification_tone;
        if (Number.isFinite(input.notification_volume)) {
            values.notification_volume = Math.max(0, Math.min(100, Math.round(input.notification_volume)));
        }
        values.reducedMotion = input.reducedMotion === true;
        for (const [key, , min, max] of ranges) {
            if (Number.isFinite(input[key])) values[key] = Math.min(max, Math.max(min, Math.round(input[key])));
        }
        return values;
    }

    function read() {
        try { return normalized(JSON.parse(localStorage.getItem(storageKey) || localStorage.getItem(guestKey))); }
        catch { return { ...defaults }; }
    }

    function paint(values) {
        const dark = values.theme === 'dark' || (values.theme === 'system' && preferredDark.matches);
        const strength = values.strength / 100;
        root.dataset.theme = dark ? 'dark' : 'light';
        root.dataset.sound = String(values.sound);
        root.dataset.reduceMotion = String(values.reducedMotion);
        root.style.setProperty('--glass-intensity', strength);
        root.style.setProperty('--glass-opacity', 1 - values.transparency / 100 * Math.min(strength * 2, 1));
        root.style.setProperty('--glass-blur', (strength ? values.blur : 0) + 'px');
        root.style.setProperty('--glass-brightness', values.brightness / 100);
        root.style.setProperty('--glass-saturation', 1 + (values.saturation / 100 - 1) * Math.min(strength * 2, 1));
        document.querySelector('meta[name=theme-color]')?.setAttribute('content', dark ? '#101929' : '#e6eef7');
    }

    paint(read());
    // Set the opening state before first paint, using the theme and motion preference just restored.
    try {
        if (!sessionStorage.getItem('kolabriva.intro.v1')) {
            sessionStorage.setItem('kolabriva.intro.v1', 'seen');
            if (!document.hidden && root.dataset.reduceMotion !== 'true' && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                root.dataset.intro = 'opening';
            }
        }
    } catch { /* Storage can be disabled in a private session. */ }
    window.KolabrivaAppearance = Object.freeze({ defaults, ranges, tones, normalized, read, paint, preferredDark, storageKey });
})();
