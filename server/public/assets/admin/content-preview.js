import { el } from './ui.js';

function ownImage(value) {
    if (!value) return '';
    try {
        const url = new URL(value, location.href);
        return url.origin === location.origin && ['http:', 'https:'].includes(url.protocol) ? url.href : '';
    } catch {
        return '';
    }
}

export function attachContentPreview(host, form, item) {
    const media = '/assets/media/';
    const headings = {
        'landing-scenarios': [
            'Jelajahi ruang Kolabriva.',
            'Pilih satu skenario untuk melihat alur kolaborasi di Kolabriva.',
        ],
        'landing-workflow': [
            'Dari ide ke portofolio.',
            'Pengumuman tersebar di grup, tugas berpindah obrolan. Di sini, tim dapat mengikuti satu proyek sampai hasilnya tercatat.',
        ],
        'landing-audience': ['Ruang untuk timmu.', ''],
    };
    const workspace = {
        'workspace-studio': [
            'Studio AI',
            'Ubah ide awalmu menjadi rencana kerja tim.',
            'studio-prism.webp',
            '/app/ai',
        ],
        'workspace-discover-people': [
            'Temukan teman',
            'Direktori kampus',
            'campus-studio.webp',
            '/app/people',
        ],
        'workspace-discover-projects': [
            'Jelajahi proyek',
            'Kolaborasi',
            'campus-workshop.webp',
            '/app/explore',
        ],
    };
    const picture = el('img', { alt: '' });
    const title = el('strong');
    const copy = el('p');
    const buttons = el('div', { class: 'ad-preview-actions' });
    const destination = el('small', { class: 'ad-preview-path' });
    const card = el('div', { class: 'ad-preview-card' });
    const device = el(
        'select',
        {},
        [
            ['phone', 'Ponsel'],
            ['tablet', 'Tablet'],
            ['desktop', 'Desktop'],
        ].map(([value, label]) => el('option', { value }, label))
    );
    device.value = innerWidth < 640 ? 'phone' : innerWidth < 1024 ? 'tablet' : 'desktop';
    const switcher = el('label', { class: 'ad-preview-device', hidden: true }, 'Tampilan ilustrasi', device);
    const preview = el(
        'details',
        { class: 'ad-preview' },
        el('summary', {}, 'Pratinjau komponen'),
        switcher,
        card
    );
    let stored = ownImage(item.image_url),
        alternative = item.image_alt_text || '';
    function update() {
        const value = (name) => form.elements.namedItem(name)?.value.trim() || '';
        const kind = value('kind');
        const slot = value('slot');
        const navigation = kind === 'navigation';
        const hero = kind === 'hero';
        const section = kind === 'section';
        const auth = section && slot === 'auth-illustration';
        const work = section && Object.hasOwn(workspace, slot) ? workspace[slot] : null;
        const heading = section && Object.hasOwn(headings, slot) ? headings[slot] : null;
        for (const [name, unused] of [
            ['body', navigation],
            ['label', Boolean(work || auth)],
            ['href', Boolean(work || auth)],
        ]) {
            const input = form.elements.namedItem(name);
            input.disabled = unused;
            input.closest('label').hidden = unused;
        }
        switcher.hidden = !auth;
        if (!preview.open) return;
        if (section && !work && slot.startsWith('workspace-')) {
            card.replaceChildren(
                el(
                    'p',
                    { class: 'ad-preview-copy' },
                    'Lokasi ini belum terhubung. Pilih kartu ruang kerja dalam panduan lokasi komponen.'
                )
            );
            return;
        }
        const raw = value('href');
        const address = raw.startsWith('/') && ownImage(raw) ? new URL(raw, location.origin) : null;
        let path = address ? address.pathname + address.search + address.hash : '';
        let art = stored;
        let headingText = value('title');
        let body = value('body');
        const labels = [];
        let hint = '';
        card.dataset.kind = auth ? 'illustration' : kind;
        if (hero) {
            art ||= media + 'campus-atrium.webp';
            headingText ||= 'Mulai dengan AI. Wujudkan bersama.';
            body ||=
                'Susun rencana di Studio AI, temukan rekan lintas prodi, lalu kerjakan proyek bersama di ruang kolaborasi UIN Suska Riau.';
            labels.push('Lihat contoh rencana', value('label') || 'Mulai bangun proyek');
            path ||= '/register';
        } else if (navigation) {
            art = '';
            body = '';
            headingText = path ? value('label') || headingText : '';
            if (!path) hint = 'Isi alamat tautan internal agar tautan muncul di navigasi.';
        } else if (auth) {
            const phone = device.value === 'phone';
            const dark = document.documentElement.dataset.theme === 'dark';
            art ||=
                media +
                (phone
                    ? 'campus-workshop.webp'
                    : dark
                      ? 'project-planner-dark.webp'
                      : 'project-planner.webp');
            headingText = device.value === 'desktop' ? '' : headingText || 'Pameran karya';
            body = device.value === 'desktop' ? '' : body || 'Tim kreatif';
            path = '';
        } else if (work) {
            headingText ||= work[0];
            body ||= work[1];
            art ||= media + work[2];
            path = work[3];
            if (slot === 'workspace-studio') labels.push('Buka Studio AI');
            if (!value('body') && slot === 'workspace-discover-people')
                hint = 'Anggota yang sudah memiliki koneksi akan melihat jumlah koneksinya.';
        } else {
            headingText ||= heading?.[0] || 'Judul belum diisi';
            body ||= heading?.[1] || '';
            if (path) labels.push(value('label') || headingText);
        }
        title.textContent = headingText;
        copy.textContent = body;
        buttons.replaceChildren(...labels.map((label) => el('span', { class: 'ad-preview-action' }, label)));
        destination.textContent = [path ? 'Tujuan ' + path : '', hint].filter(Boolean).join(' · ');
        const copyGroup = (...nodes) => el('div', { class: 'ad-preview-copy' }, ...nodes.filter(Boolean));
        const textNodes = [headingText && title, body && copy];
        const actionNodes = [labels.length > 0 && buttons, destination.textContent && destination];
        if (art && picture.getAttribute('src') !== art) picture.src = art;
        picture.alt = section && !auth && !work ? alternative : '';
        if (!art) picture.removeAttribute('src');
        if (section && !auth && !work) {
            const after = actionNodes.some(Boolean) && copyGroup(...actionNodes);
            card.replaceChildren(
                ...[copyGroup(...textNodes), heading && after, art && picture, !heading && after].filter(
                    Boolean
                )
            );
        } else {
            const contents = [...textNodes, ...actionNodes].filter(Boolean);
            card.replaceChildren(
                ...[art && picture, contents.length > 0 && copyGroup(...contents)].filter(Boolean)
            );
        }
    }
    preview.addEventListener('toggle', update);
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('kolabriva:attachment-preview', (event) => {
        stored = event.detail.src;
        alternative = event.detail.alt;
        update();
    });
    host.append(preview);
    update();
}

export function attachImagePreview(host, input, currentImage) {
    const image = el('img', { class: 'ad-asset', alt: '', hidden: true });
    const caption = el('figcaption', { class: 'ad-hint' });
    const figure = el('figure', { class: 'ad-file-preview' }, image, caption);
    const original = ownImage(currentImage);
    let objectUrl;
    function release() {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    }
    function update() {
        release();
        const file = input.files[0];
        const usable =
            file &&
            ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) &&
            file.size <= 4 * 1024 * 1024;
        if (usable) objectUrl = URL.createObjectURL(file);
        const url = objectUrl || original;
        image.hidden = !url;
        if (url) image.src = url;
        else image.removeAttribute('src');
        caption.textContent = usable ? 'Pratinjau gambar pilihan' : original ? 'Gambar tersimpan' : '';
        figure.hidden = !url;
        input.setCustomValidity(file && !usable ? 'Pilih gambar JPEG, PNG, atau WebP hingga 4 MiB.' : '');
    }
    input.addEventListener('change', update);
    document.getElementById('shared-dialog').addEventListener('close', release, { once: true });
    host.append(figure);
    update();
}
