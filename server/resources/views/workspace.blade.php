@php
    $page = isset($featureDetail) ? 'features' : (request()->query('project') && request()->is('app') ? 'workspace' : (request()->route('section') ?: 'overview'));
    $name = auth()->user()?->name ?? 'Anggota';
    $moduleAdmin = $workspaceIsAdmin ?? false;
@endphp
<div class="wk" id="workspace" data-page="{{ $page }}" data-module-admin="{{ (int) $moduleAdmin }}"
    @isset($workspaceModules) data-module-catalog="{{ json_encode($workspaceModules, JSON_THROW_ON_ERROR) }}" @endisset>
    <a class="wk-skip" href="#wk-content">Langsung ke isi halaman</a>
    <nav class="wk-side" id="wk-side" aria-label="Navigasi ruang kerja"></nav>
    <header class="wk-shell">
        @if ($page === 'overview')
            <div class="wk-greeting" data-dashboard-section="greeting"><h1>Halo, {{ strtok(trim($name), ' ') }}!</h1><p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</p></div>
        @else
            <a class="wk-wordmark" href="/app" aria-label="Kolabriva, beranda"><img src="{{ asset('assets/mark.svg') }}" alt="" width="32" height="32"><span>Kolabriva</span></a>
        @endif
        <div id="wk-top" class="wk-header-tools" data-name="{{ $name }}"></div>
    </header>
    <main class="wk-main" id="wk-content" tabindex="-1" aria-busy="true">
        @include('workspace.skeleton', ['page' => $page])
    </main>
    <nav class="wk-dock glass" id="wk-dock" aria-label="Navigasi utama"></nav>
    <noscript>Aktifkan JavaScript di browser untuk membuka ruang kerja.</noscript>
</div>
