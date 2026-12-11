import { esc, heading, panel, button } from './ui.js';
import { safetySettings } from './trust.js';

export function settings(ctx) {
    return (
        heading('Pengaturan') +
        `<div class="wk-settings">${panel('Tampilan dan suara', '<p>Sesuaikan palet terang atau gelap, intensitas kaca, transparansi, blur, kecerahan, dan bunyi notifikasi.</p><button class="wk-button" data-appearance>Buka pengaturan tampilan</button>')}${panel('Profil dan sesi', `<p>${esc(ctx.user.name)}<br>${esc(ctx.user.email)}</p><div class="wk-toolbar">${button('profile', 'Edit profil', 'edit')}${button('logout', 'Keluar', 'logout')}<a href="/account/closure" class="wk-text">Tutup akun</a></div>`)}${safetySettings(ctx.user)}</div>`
    );
}
