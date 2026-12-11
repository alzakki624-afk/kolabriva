import { button, el, key, request, service, states } from './ui.js';

export async function readPublication(resource, id, trigger, { kinds, types }) {
    const isFeature = resource === 'features';
    const panel = el('div', { class: 'ad-gallery-detail' });
    const dialog = service.dialog(isFeature ? 'Detail fitur' : 'Detail konten', panel, trigger);
    async function load() {
        panel.replaceChildren(el('p', { role: 'status' }, 'Memuat detail…'));
        try {
            const item = await request(resource + '/' + key(id));
            if (!dialog.open || !panel.isConnected) return;
            const facts = el('dl');
            function add(label, value) {
                if (value != null && value !== '') facts.append(el('dt', {}, label), el('dd', {}, String(value)));
            }
            add('Status', states[item.status]);
            if (isFeature) {
                add('Alamat fitur', '/app/features/' + item.slug);
                add('Petunjuk bagi anggota', item.description);
            } else {
                add('Komponen', kinds.find(k => k.value === item.kind)?.label);
                add('Lokasi komponen', item.slot);
                add('Isi teks', item.body);
                add('Teks tautan', item.label);
                add('Alamat tautan internal', item.href);
            }
            add('Urutan tampilan', item.position);
            panel.replaceChildren(el('h3', {}, item.title), facts);
            if (item.image_url) {
                panel.append(el('img', { src: item.image_url, alt: item.image_alt_text || '' }));
                add('Teks alternatif gambar', item.image_alt_text);
            } else if (item.kind !== 'navigation') {
                panel.append(el('p', { class: 'ad-hint' }, 'Belum ada gambar terpasang.'));
            }
            if (isFeature) {
                const fields = item.fields || [];
                const rows = fields.map(field => {
                    const type = types.find(option => option.value === field.type)?.label || field.type;
                    const details = [type, field.required ? 'Wajib diisi' : 'Opsional', ...(field.options || [])];
                    return el('li', {}, el('strong', {}, field.label), el('div', {}, details.join(' · ')));
                });
                panel.append(el('h4', {}, 'Isian fitur'), rows.length
                    ? el('ol', {}, rows) : el('p', {}, 'Belum ada isian.'));
            }
        } catch (error) {
            if (dialog.open && panel.isConnected) {
                panel.replaceChildren(el('p', { role: 'alert' }, error.message), button('Coba lagi', load));
            }
        }
    }
    await load();
}
