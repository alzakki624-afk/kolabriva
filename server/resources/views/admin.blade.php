@php
    $sections = [
        'ringkasan' => ['Ringkasan', '/admin', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        'konten' => ['Konten', '/admin/konten', 'M4 4h16v16H4zM8 8h8m-8 4h8m-8 4h5'],
        'gambar' => ['Gambar', '/admin/gambar', 'M3 4h18v16H3zM3 17l5-5 4 4 3-3 6 6M15 8h.01'],
        'pengguna' => ['Pengguna', '/admin/pengguna', 'M15 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2m15-10a3 3 0 0 0 0-6m3 16v-2a4 4 0 0 0-3-4M13 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0'],
        'data' => ['Data', '/admin/data', 'M3 5h18v14H3zM3 10h18M9 10v9'],
        'fitur' => ['Fitur', '/admin/fitur', 'm12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 4 9 5 9-5'],
    ];
    $section = request()->segment(2, 'ringkasan');
    $sectionTitle = $sections[$section][0] ?? 'Pengelolaan';
@endphp
<a class="ad-skip" href="#admin-main">Langsung ke konten</a>
<div class="ad-shell" id="admin-console" data-section="{{ $section }}" data-user-id="{{ auth()->id() }}">
    <aside class="ad-rail">
        <a class="ad-brand" href="/admin" aria-label="Kolabriva. Ruang pengelola, kembali ke ringkasan">
            <img src="{{ asset('assets/mark.svg') }}" width="35" height="35" alt="">
            <span><strong>Kolabriva.</strong><small>Ruang pengelola</small></span>
        </a>
        <nav class="ad-rail-nav" aria-label="Navigasi pengelola">
            @include('admin.nav')
        </nav>
        <a class="ad-public-link" href="/">Lihat situs publik <span aria-hidden="true">↗</span></a>
    </aside>
    <div class="ad-stage">
        <header class="ad-header">
            <a class="ad-mobile-brand" href="/admin" aria-label="Kolabriva. Kembali ke ringkasan pengelola"><img src="{{ asset('assets/mark.svg') }}" alt="" width="28" height="28">Kolabriva.</a>
            <span class="ad-location">Pengelola <span aria-hidden="true">/</span> <strong>{{ $sectionTitle }}</strong></span>
            <div class="ad-header-tools">
                @include('public.appearance-button')
                <details class="ad-account-menu">
                    <summary class="ad-btn">Akun <span aria-hidden="true">⌄</span></summary>
                    <div class="ad-account-pop">
                        <strong>{{ auth()->user()?->name }}</strong>
                        <a href="/app?profile=edit">Profil saya</a>
                        <a href="/app">Ruang kerja</a>
                        <a href="/">Situs publik</a>
                        <button type="button" class="ad-quiet" data-ad-logout>Keluar</button>
                    </div>
                </details>
            </div>
        </header>
        <main id="admin-main" class="ad-main" tabindex="-1">
            @if($section === 'ringkasan')
                <section class="ad-hero">
                    <div><h1>Meja pengelola.</h1><p>Atur isi situs, akses anggota, dan fitur yang tersedia untuk komunitas kampus.</p>
                    <div class="ad-hero-actions"><a class="ad-btn ad-hero-primary" href="/admin/konten?buat=1">Buat konten <span aria-hidden="true">↗</span></a>
                    <a class="ad-hero-secondary" href="/admin/fitur?buat=1">Rancang fitur <span aria-hidden="true">→</span></a></div></div>
                </section>
            @else
                <div class="ad-heading"><h1>{{ ['konten'=>'Konten situs','gambar'=>'Galeri gambar','pengguna'=>'Pengguna','data'=>'Data kampus','fitur'=>'Perancang fitur'][$section] ?? 'Pengelolaan' }}</h1></div>
            @endif
            <div class="ad-content" id="admin-content" aria-busy="true"><p class="ad-loading" role="status">Memuat {{ strtolower($sectionTitle) }}…</p></div>
        </main>
    </div>
    <nav class="ad-mobile-nav glass" aria-label="Navigasi pengelola seluler">@include('admin.nav')</nav>
</div>
