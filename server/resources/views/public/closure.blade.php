<main class="pub-info pub-closure">
    <header class="pub-info-header">
        <a class="pub-wordmark" href="/" aria-label="Kolabriva, beranda"><img src="{{ asset('assets/mark.svg') }}" width="36" height="36" alt="">Kolabriva</a>
        <div class="pub-header-actions"><a href="/help#kontak">Bantuan</a>@include('public.appearance-button')</div>
    </header>
    <article class="pub-prose pub-closure-panel">
        @if(request()->routeIs('account.closure.received'))
            <p class="pub-kicker">Permintaan diterima</p><h1>Akses akun sudah ditutup.</h1>
            <p>Simpan nomor <strong>{{ session('closure_receipt') }}</strong> untuk menanyakan status melalui pengelola uji coba.</p>
            <p>Pengelola akan meninjau penghapusan atau anonimisasi data pribadi. Catatan proyek bersama, laporan, audit, dan cadangan dapat memerlukan penanganan tersendiri.</p>
            <a class="pub-pill pub-pill-ink" href="/">Kembali ke beranda</a>
        @else
            <a href="/app/settings">← Pengaturan akun</a>
            <h1>Tutup akun</h1>
            <p>Setelah kamu mengonfirmasi, akses akun dan sesi di seluruh perangkat akan dinonaktifkan. Minta salinan data yang kamu perlukan atau koordinasikan proyek aktif dengan tim sebelum melanjutkan.</p>
            <p>Pengelola meninjau penghapusan atau anonimisasi profil dan riwayat pribadi. Kontribusi dalam proyek bersama, catatan audit, dan cadangan memiliki proses retensi tersendiri. <a href="/privacy">Baca penjelasan privasi</a>.</p>
            @if($errors->any())<p class="pub-form-alert" role="alert">{{ $errors->first() }}</p>@endif
            @if(session('closure_notice'))<p class="pub-form-status" role="status">{{ session('closure_notice') }}</p>@endif
            @if(session('account_closure_challenge.expires', 0) > now()->timestamp)
                <form method="post" action="{{ route('account.closure.confirm') }}">
                    @csrf
                    <div class="pub-field"><label for="closure-code">Kode konfirmasi dari surel</label><div class="pub-field-control"><input id="closure-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{8}" minlength="8" maxlength="8" required aria-describedby="closure-expiry"></div><small id="closure-expiry">Masukkan delapan angka. Kode berlaku selama 10 menit.</small></div>
                    <div class="pub-agreement"><label><input type="checkbox" name="confirm_closure" value="1" required>Saya ingin menutup akun dan menonaktifkan akses saya di semua perangkat.</label></div>
                    <button type="submit" class="pub-submit">Tutup akun dan ajukan permintaan</button>
                </form>
            @endif
            <form method="post" action="{{ route('account.closure.challenge') }}">
                @csrf
                <p>Kode dikirim ke <strong>{{ request()->user()->email }}</strong>. Mengirim kode belum menutup akun.</p>
                <button class="pub-pill pub-pill-ink" type="submit">{{ session('account_closure_challenge') ? 'Kirim kode baru' : 'Kirim kode ke surel saya' }}</button>
            </form>
        @endif
    </article>
</main>
