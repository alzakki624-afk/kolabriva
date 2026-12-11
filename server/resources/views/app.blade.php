@php
    $workspace = request()->is('app', 'app/*');
    $admin = request()->is('admin', 'admin/*');
    $bundle = $admin ? 'admin' : ($workspace ? 'workspace' : 'public');
    $urlFor = fn (string $file) => asset('assets/'.$file).'?v='.filemtime(public_path('assets/'.$file));
@endphp
<!doctype html>
<html lang="id" data-theme="light" @if($workspace || $admin) data-workspace-user="{{ auth()->id() }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#e6eef7">
    <meta name="description" content="Temukan teman satu minat, susun tim, dan kerjakan proyek kampus bersama di Kolabriva.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="asset-base" content="{{ asset('assets') }}/">
    <title>{{ $admin ? 'Ruang pengelola' : ($workspace ? 'Ruang kerja' : (['login' => 'Masuk', 'register' => 'Daftar', 'forgot-password' => 'Lupa sandi', 'reset-password' => 'Atur ulang sandi', 'email/verify' => 'Verifikasi email', 'privacy' => 'Privasi', 'terms' => 'Ketentuan', 'guidelines' => 'Pedoman komunitas', 'help' => 'Bantuan', 'account/closure' => 'Tutup akun', 'account/closure/received' => 'Konfirmasi penutupan akun'][request()->path()] ?? 'Proyek dan teman kampus')) }} · Kolabriva</title>
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('assets/fonts/plus-jakarta-sans.woff2') }}">
    <link rel="icon" href="{{ $urlFor('mark.svg') }}" type="image/svg+xml">
    <script src="{{ $urlFor('shared/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ $urlFor('styles.css') }}">
    <link rel="stylesheet" href="{{ $urlFor('shared/preferences.css') }}">
    <link rel="stylesheet" href="{{ $urlFor($admin ? 'admin/index.css' : $bundle.'.css') }}">
    @if ($workspace)
        <link rel="stylesheet" href="{{ $urlFor('workspace/header.css') }}">
    @endif
    <link rel="stylesheet" href="{{ $urlFor('shared/navigation-glass.css') }}">
    <script src="{{ $urlFor('shared/intro.js') }}" defer></script>
    <script src="{{ $urlFor('app.js') }}" defer></script>
    @if ($admin)
        <script src="{{ $urlFor('admin/index.js') }}" type="module"></script>
    @elseif ($workspace)
        <script src="{{ $urlFor('workspace.js') }}" type="module"></script>
    @elseif (request()->is('/'))
        <script src="{{ $urlFor('public.js') }}" defer></script>
        <script src="{{ asset('assets/public/content.js') }}" type="module"></script>
    @elseif (request()->is('login', 'register', 'forgot-password', 'reset-password', 'reset-password/*', 'email/verify'))
        <script src="{{ $urlFor('public/auth.js') }}" defer></script>
        <script src="{{ asset('assets/public/content.js') }}" type="module"></script>
    @endif
</head>
<body>
    @include($bundle)
    @include('shared.dialog')
</body>
</html>
