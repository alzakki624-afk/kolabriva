import { button, empty, esc, formDialog, heading, icon, service } from './ui.js';
import { featureImage } from './feature-image.js';

let feature;
let records = [];

function fieldInput(field, value) {
    const name = 'values.' + field.key;
    const attributes = `name="${esc(name)}"${field.required ? ' required' : ''}`;
    const label = esc(field.label);
    if (field.type === 'checkbox') return `<label class="wk-choice"><input type="checkbox" name="${esc(name)}" ${value === true ? 'checked' : ''}><span>${label}</span></label>`;
    let input;
    if (field.type === 'textarea') input = `<textarea ${attributes} rows="3" maxlength="4000">${esc(value ?? '')}</textarea>`;
    else if (field.type === 'select') input = `<select ${attributes}><option value="">Pilih</option>${field.options.map(option =>
        `<option value="${esc(option)}"${option === value ? ' selected' : ''}>${esc(option)}</option>`).join('')}</select>`;
    else {
        const type = ['number','date'].includes(field.type) ? field.type : 'text';
        const limits = type === 'number' ? 'step="any" min="-999999999999" max="999999999999"' : type === 'text' ? 'maxlength="255"' : '';
        input = `<input type="${type}" ${attributes} ${limits} value="${esc(value ?? '')}">`;
    }
    return `<label class="wk-field">${label}${input}</label>`;
}

function recordCard(row) {
    const items = feature.fields.map(field => {
        const value = row.values[field.key];
        if (value == null || value === '') return '';
        return `<div><dt>${esc(field.label)}</dt><dd>${esc(typeof value === 'boolean' ? (value ? 'Ya' : 'Tidak') : value)}</dd></div>`;
    }).join('');
    return `<article class="glass wk-feature-record">${items ? `<dl>${items}</dl>` : '<p>Catatan ini belum memiliki isian.</p>'}<div class="wk-toolbar">
        ${button('feature-edit','Edit','edit','wk-button',row.public_id)}
        ${button('feature-delete','Hapus','trash','wk-text',row.public_id)}</div></article>`;
}

export async function campusFeatures(user) {
    const slug = location.pathname.split('/')[3];
    const index = '/app/features';
    if (!slug) {
        const {data} = await service.api('/api/features');
        return heading('Fitur kampus','Layanan yang diterbitkan oleh pengelola kampus.') + (data.length
            ? `<div class="wk-feature-grid">${data.map(item => `<a class="glass wk-feature-record" href="${index}/${encodeURIComponent(item.slug)}">
                ${featureImage(item, 'wk-feature-cover', true) || icon('grid')}<h2>${esc(item.title)}</h2><p>${esc(item.description)}</p></a>`).join('')}</div>`
            : empty('Belum ada fitur kampus','Fitur yang diterbitkan kampus akan muncul di sini.',user?.can_administer
                ? '<a class="wk-button" href="/admin/fitur">Kelola fitur</a>' : '<a class="wk-button" href="/app">Kembali ke beranda</a>'));
    }
    const endpoint = '/api/features/' + encodeURIComponent(slug);
    const page = Math.max(1, parseInt(new URLSearchParams(location.search).get('page'),10) || 1);
    const [definition, result] = await Promise.all([service.api(endpoint),service.api(endpoint + '/records?page=' + page)]);
    feature = definition;
    records = result.data;
    const pagination = result.last_page > 1 && result.current_page <= result.last_page
        ? `<nav class="wk-pagination" aria-label="Halaman catatan">${result.current_page > 1 ? `<a class="wk-button" href="?page=${result.current_page-1}">Sebelumnya</a>` : ''}
        <span>Halaman ${Number(result.current_page)} dari ${Number(result.last_page)}</span>
        ${result.current_page < result.last_page ? `<a class="wk-button" href="?page=${result.current_page+1}">Berikutnya</a>` : ''}</nav>` : '';
    const body = records.length
        ? `<div class="wk-feature-grid">${records.map(recordCard).join('')}</div>`
        : page > 1
            ? empty('Halaman ini kosong', 'Kembali ke halaman pertama untuk melihat catatan yang tersedia.', '<a class="wk-button" href="?page=1">Ke halaman pertama</a>')
            : empty('Belum ada catatan','Pilih Tambah catatan untuk mengisi formulir pertama.');
    return heading(feature.title,feature.description,
        button('feature-create','Tambah catatan','plus','wk-button wk-primary'), 'features') +
        featureImage(feature, 'wk-module-cover') + body + pagination;
}

export function campusFeatureAction(action, id, trigger, refresh) {
    if (!feature) return;
    const row = records.find(item => item.public_id === id);
    const endpoint = '/api/features/' + encodeURIComponent(feature.slug) + '/records' + (row ? '/' + encodeURIComponent(id) : '');
    if (action === 'feature-delete' && row) {
        return formDialog('Hapus catatan?', '<p>Catatan ini akan dihapus dari fitur ' + esc(feature.title) + '.</p>', 'Hapus catatan', async () => {
            await service.api(endpoint,{method:'DELETE'});
            service.closeDialog();
            service.toast('Catatan dihapus.');
            await refresh();
        },trigger);
    }
    return formDialog(row ? 'Edit catatan' : 'Tambah catatan',
        featureImage(feature, 'wk-form-cover') + feature.fields.map(f => fieldInput(f,row?.values?.[f.key])).join(''),
        'Simpan catatan',async (_, form) => {
            const values = {};
            for (const field of feature.fields) {
                const el = form.elements.namedItem('values.' + field.key);
                if (field.type === 'checkbox') values[field.key] = el.checked;
                else if (el.value === '') values[field.key] = null;
                else values[field.key] = field.type === 'number' ? el.valueAsNumber : el.value;
            }
            await service.api(endpoint,{method:row ? 'PATCH' : 'POST',body:{values}});
            service.closeDialog();
            service.toast('Catatan disimpan.');
            await refresh();
        },trigger);
}
