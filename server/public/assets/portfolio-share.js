(() => {
    const status = document.getElementById('shared-status');
    const skeleton = document.querySelector('[data-skeleton="portfolio-share"]');
    const retry = document.querySelector('[data-retry]');
    const article = document.getElementById('shared-article');
    const token = location.hash.slice(1);
    async function load() {
        if (!/^[a-f0-9]{64}$/.test(token)) {
            status.textContent = 'Tautan tidak lengkap. Mintalah tautan baru dari pemilik karya.';
            return;
        }
        const id = location.pathname.split('/').pop();
        status.textContent = 'Membuka karya…';
        article.setAttribute('aria-busy', 'true');
        skeleton.hidden = false;
        retry.hidden = true;
        try {
            const response = await fetch('/api/public/portfolio/' + encodeURIComponent(id), {
                method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({token}), credentials: 'omit', cache: 'no-store', referrerPolicy: 'no-referrer',
            });
            if (!response.ok) {
                status.textContent = response.status === 429 ? 'Terlalu banyak permintaan. Coba kembali sebentar lagi.'
                    : 'Karya tidak tersedia. Mintalah tautan yang masih aktif dari pemiliknya.';
                retry.hidden = response.status !== 429 && response.status < 500;
                if (response.status >= 500) status.textContent = 'Karya belum dapat dimuat. Coba kembali sebentar lagi.';
                return;
            }
            const work = await response.json();
            document.getElementById('shared-title').textContent = work.title;
            document.getElementById('shared-description').textContent = work.description;
            for (const skill of work.skills) {
                const item = document.createElement('li');
                item.textContent = skill;
                document.getElementById('shared-skills').append(item);
            }
            status.textContent = work.verification_status === 'verified' ? 'Kontribusi dikonfirmasi pemilik proyek' : 'Karya mandiri';
            article.hidden = false;
        } catch {
            status.textContent = 'Koneksi terputus. Periksa jaringan lalu coba lagi.';
            retry.hidden = false;
        } finally {
            skeleton.hidden = true;
            article.setAttribute('aria-busy', 'false');
        }
    }
    retry.addEventListener('click', load);
    load();
})();
