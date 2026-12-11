(() => {
    'use strict';

    const shared = window.Kolabriva;
    const form = document.querySelector('[data-auth-form]');
    if (!form) return;
    const mode = form.dataset.authForm;
    const alert = form.querySelector('.pub-form-alert');
    const status = form.querySelector('.pub-form-status');

    function message(node, content = '') {
        node.textContent = content;
        node.hidden = !content;
    }
    function setError(input, error = '') {
        const node = document.getElementById('error-' + input.name);
        if (!node) return;
        input.setAttribute('aria-invalid', String(Boolean(error)));
        message(node, error);
    }
    function clearFeedback() {
        form.querySelectorAll('input[aria-invalid=true]').forEach(input => setError(input));
        message(alert);
        message(status);
    }
    function showFailure(error) {
        let first;
        const errors = error.errors || {};
        for (const field of form.elements) {
            if (field instanceof HTMLInputElement && field.type !== 'hidden' && Object.hasOwn(errors, field.name)) {
                const messages = errors[field.name];
                setError(field, Array.isArray(messages) ? messages[0] : String(messages));
                first ||= field;
            }
        }
        const detail = Object.values(errors).flat()[0];
        message(alert, first ? 'Periksa kembali isian yang ditandai.' : detail || error.message);
        first?.focus();
    }
    async function submitAction(action, trigger = form.querySelector('.pub-submit'), pendingLabel = 'Memproses…') {
        if (form.getAttribute('aria-busy') === 'true') return;
        clearFeedback();
        form.setAttribute('aria-busy', 'true');
        const triggerHadFocus = document.activeElement === trigger;
        const buttons = [...form.querySelectorAll('button'), ...document.querySelectorAll('[data-switch-account]')];
        buttons.forEach(button => { button.disabled = true; });
        const originalLabel = [...trigger.childNodes];
        trigger.textContent = pendingLabel;
        status.dataset.pending = 'true';
        message(status, pendingLabel);
        try { await action(); }
        catch (error) { showFailure(error); }
        finally {
            if (status.textContent === pendingLabel) message(status);
            delete status.dataset.pending;
            trigger.replaceChildren(...originalLabel);
            form.removeAttribute('aria-busy');
            buttons.forEach(button => { button.disabled = false; });
            if (triggerHadFocus && document.activeElement === document.body) {
                trigger.focus({preventScroll: true});
            }
        }
    }
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('password_confirmation');
    function validatePassword() {
        if (!confirmation) return;
        const value = password.value;
        const strong = /\p{Lu}/u.test(value) && /\p{Ll}/u.test(value)
            && /\p{N}/u.test(value) && /[\p{P}\p{S}\p{Z}]/u.test(value);
        password.setCustomValidity(value && !strong ? 'Gunakan huruf besar, huruf kecil, angka, dan simbol.' : '');
        confirmation.setCustomValidity(confirmation.value && confirmation.value !== value ? 'Kedua kata sandi perlu sama.' : '');
    }
    form.addEventListener('input', event => {
        if (event.target instanceof HTMLInputElement) {
            setError(event.target);
            validatePassword();
        }
    });
    form.addEventListener('invalid', event => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) return;
        const validity = input.validity;
        const error = validity.valueMissing && input.name === 'terms_accepted' ? 'Baca dan setujui syarat penggunaan untuk melanjutkan.'
            : validity.valueMissing ? 'Bagian ini perlu diisi.'
            : validity.typeMismatch && input.type === 'email' ? 'Masukkan alamat surel yang lengkap.'
            : validity.tooShort ? 'Gunakan minimal ' + input.minLength + ' karakter.'
            : input.validationMessage;
        setError(input, error);
    }, true);
    form.querySelectorAll('[data-eye]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            const label = input.labels[0].textContent.toLocaleLowerCase('id');
            button.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + label);
        });
    });

    form.querySelector('[data-google]')?.addEventListener('click', event => {
        const invitation = form.elements.namedItem('invite_code');
        if (invitation && !invitation.reportValidity()) return;
        const terms = form.elements.namedItem('terms_accepted');
        if (terms && !terms.reportValidity()) return;
        submitAction(async () => {
            let result;
            try {
                result = await shared.api('/auth/google/start', {method: 'POST', body: invitation ? {invite_code: invitation.value.trim(), terms_accepted: terms.checked} : {}});
            } catch (error) {
                if (error.status === 503) throw new Error('Google sedang tidak tersedia. Gunakan surel dan kata sandi untuk melanjutkan.');
                throw error;
            }
            const url = new URL(result.url);
            if (url.protocol !== 'https:' || url.hostname !== 'accounts.google.com') {
                throw new Error('Alamat masuk Google tidak tersedia. Coba lagi nanti.');
            }
            location.assign(url.href);
        }, event.currentTarget, 'Menghubungkan…');
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        validatePassword();
        if (!form.reportValidity()) return;
        submitAction(async () => {
            const body = Object.fromEntries(new FormData(form));
            delete body._token;
            if (mode === 'login') body.remember = form.elements.namedItem('remember').checked;
            if (mode === 'register') body.terms_accepted = form.elements.namedItem('terms_accepted').checked;
            const result = await shared.api(form.getAttribute('action'), {method: 'POST', body});
            switch (mode) {
                case 'login':
                    location.assign(result.user?.email_verified_at ? (result.destination === '/admin' ? '/admin' : '/app') : '/email/verify');
                    break;
                case 'register':
                    location.assign('/email/verify');
                    break;
                case 'reset':
                    location.assign('/login?reset=1');
                    break;
                case 'forgot':
                    message(status, 'Jika alamat surel terdaftar, tautan pemulihan akan dikirim. Periksa juga folder pesan sampah.');
                    break;
                case 'verify':
                    message(status, result.message);
                    break;
            }
        });
    });
    document.querySelector('[data-switch-account]')?.addEventListener('click', event => submitAction(async () => {
        await shared.api('/logout', {method: 'POST'});
        location.replace('/login');
    }, event.currentTarget, 'Mengeluarkan…'));
    if (mode === 'login' && new URLSearchParams(location.search).get('reset') === '1') {
        message(status, 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }
})();
