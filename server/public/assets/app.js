(() => {
    'use strict';

    const modal = document.querySelector('#shared-dialog');
    const body = document.querySelector('#shared-dialog-body');
    let opener;
    let focusBeforeOpen;
    let toastTimer;
    let notificationAudio;

    function closeDialog() { if (modal?.open) modal.close(); }
    function requestDialogClose() {
        if (!modal?.open) return;
        if (typeof modal.requestClose === 'function') modal.requestClose();
        else if (modal.dispatchEvent(new Event('cancel', {cancelable: true}))) closeDialog();
    }
    function dialog(title, content, trigger = document.activeElement) {
        if (!modal.open) {
            opener = trigger;
            focusBeforeOpen = document.activeElement;
        }
        document.querySelector('#shared-dialog-title').textContent = title;
        body.replaceChildren(content);
        if (!modal.open) modal.showModal();
        modal.querySelector('button')?.focus({preventScroll: true});
        return modal;
    }
    modal?.addEventListener('cancel', event => {
        if (modal.matches('[aria-busy="true"]') || modal.querySelector('[aria-busy="true"]')) event.preventDefault();
    });
    modal?.querySelector('.dialog-close')?.addEventListener('click', requestDialogClose);
    modal?.addEventListener('click', event => {
        const rect = modal.getBoundingClientRect();
        if (event.target === modal && (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom)) requestDialogClose();
    });
    modal?.addEventListener('close', () => {
        // A close event is queued. Another dialog or the user's next control may already be active.
        if (modal.open) return;
        body.replaceChildren();
        const active = document.activeElement;
        const destination = opener?.isConnected ? opener : document.querySelector('#wk-content');
        if (active === document.body || active === focusBeforeOpen || modal.contains(active)) {
            destination?.focus({preventScroll: true});
        }
        opener = focusBeforeOpen = null;
    });

    function toast(message) {
        const region = document.getElementById('toast-region');
        const item = document.createElement('div');
        item.className = 'shared-toast';
        item.textContent = message;
        region.replaceChildren(item);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => region.replaceChildren(), 5000);
    }

    const preferences = import('./shared/preferences.js').then(({ initializePreferences }) => {
        const panel = initializePreferences({ api, dialog, closeDialog, toast });
        notificationAudio = panel.audio;
        return panel;
    });
    function chime() { notificationAudio?.notify(); }
    function appearance(trigger) { return preferences.then(panel => panel.open(trigger)); }
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-appearance]');
        if (button) appearance(button);
    });

    const messages = {
        401: 'Sesi berakhir. Silakan masuk kembali.',
        403: 'Kamu belum memiliki akses untuk tindakan ini.',
        404: 'Data ini sudah tidak tersedia.',
        409: 'Data telah berubah. Muat ulang untuk melihat pembaruan.',
        419: 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.',
        422: 'Periksa kembali isian formulir.',
        429: 'Terlalu banyak permintaan. Coba lagi sebentar.',
        503: 'Layanan sedang tidak tersedia. Coba lagi nanti.',
    };
    async function api(path, {method = 'GET', body, signal} = {}) {
        const url = new URL(path, location.origin);
        if (url.origin !== location.origin) throw new Error('Alamat layanan tidak valid.');
        const headers = {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
        if (method !== 'GET' && method !== 'HEAD') {
            const cookie = document.cookie.split('; ').find(entry => entry.startsWith('XSRF-TOKEN='));
            if (cookie) headers['X-XSRF-TOKEN'] = decodeURIComponent(cookie.slice(11));
            else headers['X-CSRF-TOKEN'] = document.querySelector('meta[name=csrf-token]')?.content || '';
        }
        const multipart = body instanceof FormData;
        if (body !== undefined && !multipart) headers['Content-Type'] = 'application/json';
        const payload = multipart ? body : JSON.stringify(body);
        let response;
        try {
            response = await fetch(url, {method, headers, credentials: 'same-origin', cache: 'no-store', signal, body: payload});
        } catch (error) {
            if (error.name === 'AbortError') throw error;
            throw new Error('Koneksi terputus. Periksa jaringan, lalu coba lagi.');
        }
        const json = response.headers.get('Content-Type')?.includes('json') ? await response.json() : null;
        if (!response.ok || (json === null && response.status !== 204)) {
            const message = (response.status < 500 && json?.message) || messages[response.status] || 'Permintaan belum berhasil. Coba kembali.';
            const error = Object.assign(new Error(message), {
                status: response.status,
                errors: json?.errors || {},
                conversation_id: json?.conversation_id || null,
            });
            if (response.status === 401 && /^\/(?:app|admin)(?:\/|$)/.test(location.pathname)) location.replace('/login');
            throw error;
        }
        return json;
    }
    function assetUrl(file) {
        const base = document.querySelector('meta[name=asset-base]')?.content || '/assets/';
        return new URL(file, new URL(base, location.href)).href;
    }
    window.Kolabriva = Object.freeze({api, assetUrl, appearance, toast, dialog, closeDialog, chime, soundEnabled: () => notificationAudio?.enabled() ?? false});
})();
