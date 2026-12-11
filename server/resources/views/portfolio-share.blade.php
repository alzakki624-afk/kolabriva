<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#e6eef7">
    <title>Karya yang dibagikan · Kolabriva</title>
    <link rel="icon" href="{{ asset('assets/mark.svg') }}">
    <script src="{{ asset('assets/shared/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/styles.css') }}?v={{ filemtime(public_path('assets/styles.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/shared/preferences.css') }}?v={{ filemtime(public_path('assets/shared/preferences.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/portfolio-share.css') }}?v={{ filemtime(public_path('assets/portfolio-share.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/shared/navigation-glass.css') }}?v={{ filemtime(public_path('assets/shared/navigation-glass.css')) }}">
    <script src="{{ asset('assets/shared/intro.js') }}?v={{ filemtime(public_path('assets/shared/intro.js')) }}" defer></script>
    <script src="{{ asset('assets/app.js') }}" defer></script>
    <script src="{{ asset('assets/portfolio-share.js') }}" defer></script>
</head>
<body class="shared-work">
    <main class="glass glass-optical">
        <header class="shared-work-header">
            <a class="shared-brand" href="/"><img src="{{ asset('assets/mark.svg') }}" alt="" width="32" height="32">Kolabriva</a>
            <button type="button" class="shared-appearance" data-appearance aria-label="Pengaturan tampilan dan suara">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
            </button>
        </header>
        <p id="shared-status" role="status">Membuka karya…</p>
        <div class="work-loading" data-skeleton="portfolio-share" aria-hidden="true" hidden>
            <div class="layout-placeholder"></div><div class="layout-placeholder"></div>
            <div class="layout-placeholder"></div><div class="layout-placeholder"></div>
        </div>
        <article id="shared-article" hidden>
            <h1 id="shared-title"></h1><p id="shared-description"></p><ul id="shared-skills" aria-label="Keahlian"></ul>
        </article>
        <button type="button" data-retry hidden>Coba lagi</button>
        <noscript>Aktifkan JavaScript untuk membuka tautan karya ini.</noscript>
    </main>
    @include('shared.dialog')
</body>
</html>
