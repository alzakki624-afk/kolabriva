import { avatar, avatarContent, dialog, esc, service } from './ui.js';

const formats = new Set(['image/jpeg', 'image/png', 'image/webp']);
const maxBytes = 4 * 1024 * 1024;

export function avatarEditor(person, label = 'Foto profil') {
    return `<section class="wk-avatar-editor" aria-label="Foto profil">
        <div class="wk-avatar-overview"><div data-avatar-preview>${avatar(person)}</div>
            <div><strong>${esc(label)}</strong><small id="avatar-file-hint">JPG, PNG, atau WebP. Maksimal 4 MiB.</small></div></div>
        <div class="wk-toolbar"><label class="wk-button wk-avatar-picker"><span data-avatar-label>${person.avatar_url ? 'Ganti foto' : 'Pilih foto'}</span>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-file-hint avatar-file-status"></label>
            <button type="button" class="wk-text" data-avatar-remove${person.avatar_url ? '' : ' hidden'}>Hapus foto</button></div>
        <p id="avatar-file-status" class="wk-avatar-feedback" role="status" aria-live="polite" data-avatar-status></p>
        <div class="wk-toolbar" data-avatar-actions hidden>
            <button type="button" class="wk-button wk-primary" data-avatar-save>Simpan foto</button>
            <button type="button" class="wk-button" data-avatar-cancel>Batalkan perubahan foto</button></div>
    </section>`;
}

async function thumbnail(file) {
    const source = new Image();
    const url = URL.createObjectURL(file);
    try {
        source.src = url;
        await source.decode();
        if (
            Math.max(source.naturalWidth, source.naturalHeight) > 6000 ||
            source.naturalWidth * source.naturalHeight > 12_582_912
        ) {
            throw new RangeError(
                'Kecilkan foto menjadi paling banyak 12,6 megapiksel dengan sisi maksimal 6.000 piksel.',
            );
        }
        const size = Math.min(source.naturalWidth, source.naturalHeight);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 192;
        canvas.setAttribute('aria-hidden', 'true');
        canvas
            .getContext('2d')
            .drawImage(
                source,
                (source.naturalWidth - size) / 2,
                (source.naturalHeight - size) / 2,
                size,
                size,
                0,
                0,
                canvas.width,
                canvas.height,
            );
        return canvas;
    } finally {
        URL.revokeObjectURL(url);
    }
}

export function bindAvatarEditor(parent, ctx) {
    const editor = parent.querySelector('.wk-avatar-editor');
    const picker = editor.querySelector('input[type=file]');
    const remove = editor.querySelector('[data-avatar-remove]');
    const save = editor.querySelector('[data-avatar-save]');
    const cancel = editor.querySelector('[data-avatar-cancel]');
    const actions = editor.querySelector('[data-avatar-actions]');
    const preview = editor.querySelector('[data-avatar-preview]');
    const status = editor.querySelector('[data-avatar-status]');
    const next = editor.closest('form')?.querySelector('[type=submit]');
    let selected = null;
    let removing = false;
    let busy = false;
    let generation = 0;

    function controls() {
        const pending = Boolean(selected || removing);
        actions.hidden = !pending;
        save.disabled = cancel.disabled = picker.disabled = busy;
        remove.disabled = busy;
        remove.hidden = !ctx.user.avatar_url || removing;
        if (next) next.disabled = pending || busy;
        editor.setAttribute('aria-busy', String(busy));
        editor.querySelector('[data-avatar-label]').textContent =
            ctx.user.avatar_url || selected ? 'Ganti foto' : 'Pilih foto';
    }
    function reset(message = '') {
        generation++;
        selected = null;
        removing = false;
        picker.value = '';
        picker.removeAttribute('aria-invalid');
        preview.innerHTML = avatar(ctx.user);
        status.textContent = message;
        controls();
    }
    function rejectFile(message) {
        reset(message);
        picker.setAttribute('aria-invalid', 'true');
        picker.focus();
    }
    picker.addEventListener('change', async () => {
        const file = picker.files[0];
        if (!file || busy) return;
        if (!formats.has(file.type)) return rejectFile('Pilih gambar JPG, PNG, atau WebP.');
        if (file.size > maxBytes)
            return rejectFile('Berkas melebihi 4 MiB. Pilih foto yang lebih kecil.');
        const version = ++generation;
        busy = true;
        controls();
        status.textContent = 'Menyiapkan pratinjau foto…';
        try {
            const image = await thumbnail(file);
            if (version !== generation || !editor.isConnected) return;
            selected = file;
            removing = false;
            picker.removeAttribute('aria-invalid');
            preview.replaceChildren(image);
            status.textContent = 'Pratinjau foto baru. Pilih Simpan foto untuk menggunakannya.';
        } catch (error) {
            rejectFile(
                error instanceof RangeError
                    ? error.message
                    : 'Foto tidak dapat dibuka. Coba berkas JPG, PNG, atau WebP lain.',
            );
        } finally {
            busy = false;
            controls();
        }
    });
    remove.addEventListener('click', () => {
        if (busy) return;
        selected = null;
        removing = true;
        picker.value = '';
        preview.innerHTML = avatar({ ...ctx.user, avatar_url: null });
        status.textContent = 'Setelah disimpan, inisial akan menggantikan foto profilmu.';
        controls();
        save.focus();
    });
    cancel.addEventListener('click', () => {
        if (busy) return;
        reset('Perubahan foto dibatalkan.');
        picker.focus();
    });
    save.addEventListener('click', async () => {
        if (busy || (!selected && !removing)) return;
        busy = true;
        controls();
        status.textContent = 'Menyimpan foto profil…';
        try {
            const options = { method: removing ? 'DELETE' : 'POST' };
            if (selected) {
                options.body = new FormData();
                options.body.append('avatar', selected);
            }
            const result = await service.api('/api/profile/avatar', options);
            ctx.updateAvatar(result.avatar_url);
            reset(
                result.avatar_url
                    ? 'Foto profil berhasil disimpan.'
                    : 'Foto profil dihapus. Inisialmu sekarang ditampilkan.',
            );
        } catch (error) {
            status.textContent =
                error.errors?.avatar?.[0] || error.message || 'Foto belum tersimpan. Coba lagi.';
        } finally {
            busy = false;
            controls();
            (actions.hidden ? picker : save).focus();
        }
    });
}

export function openAvatarEditor(ctx, trigger) {
    bindAvatarEditor(dialog('Foto profil', avatarEditor(ctx.user, ctx.user.name), trigger), ctx);
}

export function initializeAvatars(ctx, navigation) {
    document.addEventListener(
        'error',
        (event) => {
            if (
                event.target instanceof HTMLImageElement &&
                event.target.hasAttribute('data-avatar-image')
            ) {
                event.target.remove();
            }
        },
        true,
    );
    ctx.updateAvatar = (url) => {
        ctx.user.avatar_url = url;
        navigation.update(ctx);
        for (const slot of document.querySelectorAll('[data-avatar-user]')) {
            if (slot.dataset.avatarUser === String(ctx.user.id)) slot.innerHTML = avatarContent(ctx.user);
        }
    };
}
