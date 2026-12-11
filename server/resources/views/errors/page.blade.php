@php
    $status = $exception->getStatusCode();
    [$title, $detail] = match ($status) {
        403 => ['Akses terbatas', 'Halaman ini memerlukan izin dari pemilik proyek atau pengelola ruang kampus.'],
        404 => ['Halaman tidak ditemukan', 'Alamatnya mungkin berubah atau proyek ini sudah tidak tersedia.'],
        419 => ['Sesi formulir berakhir', 'Masuk kembali untuk melanjutkan dengan sesi baru.'],
        429 => ['Tunggu sebentar', 'Ada beberapa permintaan dalam waktu singkat. Coba lagi setelah jeda.'],
        503 => ['Sedang dalam pemeliharaan', 'Ruang kampus akan dapat digunakan kembali setelah layanan siap.'],
        default => ['Halaman belum dapat dimuat', 'Layanan mengalami kendala. Kamu bisa kembali ke beranda atau membuka bantuan.'],
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#e6eef7">
    <title>{{ $title }} · Kolabriva</title>
    <link rel="icon" href="{{ asset('assets/mark.svg') }}">
    <script src="{{ asset('assets/shared/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/styles.css') }}">
</head>
<body class="status-page">
    <main class="glass glass-optical">
        <header><img src="{{ asset('assets/mark.svg') }}" alt="" width="32" height="32"> Kolabriva <span class="status-code">HTTP {{ $status }}</span></header>
        <h1>{{ $title }}</h1>
        <p>{{ $detail }}</p>
        <nav aria-label="Pilihan halaman">
            <a href="{{ $status === 419 ? '/login' : '/' }}">{{ $status === 419 ? 'Masuk kembali' : 'Kembali ke beranda' }}</a>
            <a href="/help">Bantuan</a>
        </nav>
    </main>
</body>
</html>
