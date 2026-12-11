import { button, el, request } from './ui.js';

export function galleryPicker(onPick) {
    const search = el('input', { type: 'search', maxlength: 100, placeholder: 'Cari gambar' });
    const notice = el('p', { class: 'ad-hint', role: 'status' });
    const list = el('div', { class: 'ad-picker-list' });
    const pages = el('div', { class: 'ad-gallery-actions' });
    const selection = el('p', { class: 'ad-hint', role: 'status' });
    const host = el(
        'div',
        { class: 'ad-picker' },
        el(
            'div',
            { class: 'ad-picker-search' },
            el('label', {}, 'Pencarian galeri', search),
            button('Cari gambar', () => load(1))
        ),
        notice,
        list,
        pages,
        selection
    );
    let picked,
        revision = 0;
    async function load(page) {
        const run = ++revision;
        const query = new URLSearchParams({ page: String(page), q: search.value.trim() });
        notice.textContent = 'Memuat gambar…';
        try {
            const result = await request('media?' + query);
            if (run !== revision) return;
            pages.replaceChildren();
            list.replaceChildren(
                ...result.data.map((item) => {
                    const pick = button(
                        '',
                        () => {
                            picked = item;
                            for (const option of list.querySelectorAll('button'))
                                option.setAttribute('aria-pressed', String(option === pick));
                            selection.textContent = 'Gambar pilihan · ' + item.title;
                            onPick?.(item);
                        },
                        'ad-pick'
                    );
                    pick.setAttribute('aria-pressed', String(picked?.public_id === item.public_id));
                    pick.append(
                        el('img', { src: item.image_url, alt: '', loading: 'lazy' }),
                        el('span', {}, item.title)
                    );
                    return pick;
                })
            );
            notice.textContent = result.data.length
                ? 'Halaman ' + result.current_page + ' dari ' + result.last_page
                : search.value.trim()
                  ? 'Tidak ada gambar yang cocok.'
                  : 'Galeri masih kosong. Unggah berkas atau tambahkan gambar di galeri.';
            if (result.current_page > 1)
                pages.append(button('Sebelumnya', () => load(result.current_page - 1)));
            if (result.current_page < result.last_page)
                pages.append(button('Berikutnya', () => load(result.current_page + 1)));
        } catch (error) {
            if (run !== revision) return;
            list.replaceChildren();
            pages.replaceChildren(button('Coba lagi', () => load(page)));
            notice.textContent = error.message;
        }
    }
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            load(1);
        }
    });
    return { host, load: () => load(1), value: () => picked?.public_id };
}
