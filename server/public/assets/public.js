(() => {
    'use strict';

    const splash = document.querySelector('.pub-splash');
    const heroPhoto = document.querySelector('.pub-hero-photo');
    if (splash && heroPhoto && !heroPhoto.complete) {
        splash.hidden = false;
        const finishPreview = () => { splash.hidden = true; };
        heroPhoto.addEventListener('load', finishPreview, {once: true});
        heroPhoto.addEventListener('error', finishPreview, {once: true});
    }

    const scenarios = {
        friends: {
            title: 'Temui rekan yang satu minat.',
            copy: 'Lengkapi keahlian di profil, cari teman berdasarkan minat atau prodi, lalu kirim permintaan koneksi.',
            card: 'Tim desain aplikasi',
            tags: ['Sistem Informasi', 'Desain antarmuka'],
        },
        event: {
            title: 'Temukan kru untuk acaramu.',
            copy: 'Terbitkan kebutuhan kru, tinjau pengajuan mahasiswa, lalu bagikan tugas dan tenggat kepada anggota yang bergabung.',
            card: 'Dokumentasi pentas kampus',
            tags: ['Organisasi', 'Fotografi'],
        },
        business: {
            title: 'Kerjakan proyek bisnis lokal.',
            copy: 'Baca kebutuhan dan anggaran proyek UMKM, ajukan dirimu, lalu sepakati hasil kerja bersama pemilik proyek.',
            card: 'Katalog kedai kopi',
            tags: ['UMKM', 'Konten kreatif'],
        },
        ai: {
            title: 'Ubah ide menjadi rencana proyek.',
            copy: 'Sampaikan tujuan dan tenggat kepada Studio AI. Periksa saran tugas serta keterampilan, lalu sunting rencana proyek sebelum menerbitkannya.',
            card: 'Rencana riset pengguna',
            tags: ['Studio AI', 'Perencanaan'],
        },
        record: {
            title: 'Simpan jejak kontribusimu.',
            copy: 'Selesaikan tugas di ruang proyek. Ketika pemilik mengonfirmasi penyelesaian, peran dan kontribusimu masuk ke portofolio.',
            card: 'Riset layanan mahasiswa',
            tags: ['Portofolio', 'Rekam proyek'],
        },
        work: {
            title: 'Kelola pekerjaan dalam satu ruang.',
            copy: 'Anggota tim membuka ruang proyek untuk membagi tugas, menetapkan tenggat, dan menanggapi perkembangan melalui diskusi.',
            card: 'Persiapan pameran karya',
            tags: ['Tugas tim', 'Diskusi'],
        },
        activity: {
            title: 'Ikuti kabar dari timmu.',
            copy: 'Periksa undangan, tanggapan, dan perkembangan tugas di notifikasi. Aktifkan bunyi di pengaturan jika kamu ingin mendengar pemberitahuan.',
            card: 'Undangan tim kreatif',
            tags: ['Notifikasi', 'Aktivitas'],
        },
    };
    const tabs = [...document.querySelectorAll('[data-case]')];
    const panel = document.getElementById('use-panel');
    function selectCase(tab) {
        const item = scenarios[tab.dataset.case];
        for (const other of tabs) {
            other.setAttribute('aria-selected', other === tab ? 'true' : 'false');
            other.tabIndex = other === tab ? 0 : -1;
        }
        panel.setAttribute('aria-labelledby', tab.id);
        panel.querySelector('[data-case-title]').textContent = item.title;
        panel.querySelector('[data-case-copy]').textContent = item.copy;
        panel.querySelector('[data-case-card]').textContent = item.card;
        panel.querySelectorAll('[data-case-tag]').forEach((node, i) => { node.textContent = item.tags[i]; });
    }
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => selectCase(tab));
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowDown: (i + 1) % tabs.length,
                ArrowUp: (i + tabs.length - 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            tabs[next].focus();
            selectCase(tabs[next]);
        });
    });
    document.querySelectorAll('[data-select-case]').forEach(link => link.addEventListener('click', () => {
        const tab = tabs.find(item => item.dataset.case === link.dataset.selectCase);
        if (tab) selectCase(tab);
    }));
    const menuButton = document.querySelector('[data-public-menu]');
    if (menuButton) {
        const menu = document.getElementById(menuButton.getAttribute('aria-controls'));
        function setMenu(open) {
            menu.hidden = !open;
            menuButton.setAttribute('aria-expanded', String(open));
        }
        menuButton.addEventListener('click', () => setMenu(menu.hidden));
        menu.addEventListener('click', event => {
            const link = event.target.closest('a');
            if (!link) return;
            setMenu(false);
            if (link.hash && link.pathname === location.pathname) {
                const section = document.getElementById(link.hash.slice(1));
                const heading = section?.querySelector('h2');
                if (heading) {
                    heading.tabIndex = -1;
                    heading.focus({preventScroll: true});
                }
            }
        });
        document.addEventListener('pointerdown', event => {
            if (!menu.hidden && !menu.contains(event.target) && !menuButton.contains(event.target)) setMenu(false);
        });
        document.addEventListener('focusin', event => {
            if (!menu.hidden && !menu.contains(event.target) && event.target !== menuButton) setMenu(false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !menu.hidden) {
                setMenu(false);
                menuButton.focus();
            }
        });
        matchMedia('(min-width: 1024px)').addEventListener('change', event => {
            if (event.matches) setMenu(false);
        });
    }
})();
