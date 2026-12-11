@php
    $page = request()->path();
    $login = $page === 'login';
    $register = $page === 'register';
    $forgot = $page === 'forgot-password';
    $reset = $page === 'reset-password' || str_starts_with($page, 'reset-password/');
    $verify = $page === 'email/verify';
    $resetEmail = request()->query('email', '');
    $resetToken = request()->query('token', request()->route('token', ''));
    $title = match (true) {
        $register => 'Buat akun',
        $forgot => 'Lupa sandi?',
        $reset => 'Kata sandi baru',
        $verify => 'Periksa surelmu',
        default => 'Masuk',
    };
    $googleError = match (request()->query('error')) {
        'google' => 'Proses masuk dengan Google terhenti. Silakan ulangi.',
        'google_unverified' => 'Gunakan akun Google dengan alamat surel terverifikasi.',
        'google_local' => 'Gunakan metode masuk yang sudah terhubung ke akun Kolabriva ini. Jika perlu, pilih Lupa sandi untuk memulihkan akses.',
        'google_proof' => 'Tautan konfirmasi kedaluwarsa atau dibuka di peramban lain. Mulai lagi melalui Daftar dengan Google.',
        'google_mail' => 'Surel konfirmasi belum dapat dikirim. Coba daftar kembali beberapa saat lagi.',
        'invite_required' => 'Akun baru memerlukan kode undangan uji coba. Masukkan kode lalu lanjutkan dengan Google.',
        'consent_required' => 'Baca dan setujui syarat penggunaan untuk membuat akun baru dengan Google.',
        default => '',
    };
@endphp
<main class="pub-auth" data-auth-page="{{ $page }}">
    <header class="pub-auth-nav">
        <a class="pub-auth-welcome" href="/"><img src="{{ asset('assets/mark.svg') }}" width="32" height="32" alt=""><span>Selamat datang di</span><strong>Kolabriva.</strong></a>
        <nav class="pub-account-actions" aria-label="Akun">
            @if($register || $login)
                <a class="pub-account-link" href="{{ $register ? '/login' : '/register' }}">{{ $register ? 'Masuk' : 'Daftar' }}</a>
            @endif
            @include('public.appearance-button')
        </nav>
    </header>
    <div class="pub-auth-frame">
        <div class="pub-auth-scene" aria-hidden="true">
            <div class="pub-project-pass">
                <img class="pub-planner-art" src="{{ asset('assets/media/project-planner.webp') }}" width="1024" height="1536" alt="" loading="lazy">
                <div class="pub-pass-cover"><img src="{{ asset('assets/media/campus-workshop.webp') }}" width="1536" height="1024" alt="" loading="lazy"></div>
                <div class="pub-pass-details"><span>Proyek kampus</span><strong>Pameran karya</strong><small>Tim kreatif</small></div>
            </div>
            <div class="pub-team-pass"><i>AR</i><i>DP</i><span>Tim desain</span></div>
        </div>
        <section class="pub-auth-sheet glass glass-optical" aria-labelledby="auth-heading">
            <div class="pub-auth-formbox">
                <h1 id="auth-heading">{{ $title }}</h1>
                @if($login)<p class="pub-auth-intro">Lanjutkan proyek bersama timmu.</p>@endif
                @if($register)<p class="pub-auth-intro">Masukkan kode undangan untuk mengikuti uji coba.</p>@endif
                @if($register && request()->query('notice') === 'google_mailbox')
                    <p class="pub-auth-intro" role="status">Periksa kotak masuk untuk konfirmasi pendaftaran Google. Buka tautan di peramban ini dalam 10 menit.</p>
                @endif
                @if($forgot)<p class="pub-auth-intro">Masukkan alamat surel akunmu untuk menerima tautan pemulihan.</p>@endif
                @if($reset)<p class="pub-auth-intro">Pilih kata sandi baru untuk akun Kolabriva.</p>@endif
                @if($verify)
                    <p class="pub-auth-intro">Verifikasi <strong>{{ request()->user()?->email ?? 'alamat surel akunmu' }}</strong> untuk membuka ruang kampus. Jika tautannya belum sampai atau sudah kedaluwarsa, minta tautan baru di bawah.</p>
                    <form method="post" action="/email/verification-notification" data-auth-form="verify">
                        @csrf
                        @php
                            $verificationAlert = session('verification_delivery_unavailable')
                                ? \App\Exceptions\AccountMailUnavailable::MESSAGE
                                : (request()->query('expired') === '1' ? 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Kirim ulang untuk mendapatkan tautan baru.' : '');
                        @endphp
                        <p class="pub-form-alert" role="alert" @unless($verificationAlert) hidden @endunless>{{ $verificationAlert }}</p>
                        <p class="pub-form-status" role="status" hidden></p>
                        <button class="pub-submit" type="submit">Kirim ulang tautan</button>
                    </form>
                    <a class="pub-back-link" href="/app">Sudah verifikasi? Buka ruang kampus <span aria-hidden="true">→</span></a>
                    <button class="pub-auth-text-button" type="button" data-switch-account>Keluar dari akun ini</button>
                @else
                    <form method="post" action="{{ $reset ? '/reset-password' : '/'.$page }}" data-auth-form="{{ $register ? 'register' : ($login ? 'login' : ($forgot ? 'forgot' : 'reset')) }}">
                        @csrf
                        <p class="pub-form-alert" role="alert" @if(!$googleError) hidden @endif>{{ $googleError }}</p>
                        <p class="pub-form-status" role="status" hidden></p>
                        @if($register)
                            @include('public.field', ['name' => 'invite_code', 'label' => 'Kode undangan', 'autocomplete' => 'off', 'max' => 100, 'type' => 'text'])
                            <div class="pub-agreement">
                                <label for="terms-accepted"><input id="terms-accepted" name="terms_accepted" type="checkbox" required aria-describedby="error-terms_accepted"><span>Saya menyetujui <a href="/terms" target="_blank" rel="noopener">syarat penggunaan</a> selama uji coba.</span></label>
                                <span class="pub-field-error" id="error-terms_accepted" hidden></span>
                                <p>Pelajari pemakaian data akunmu di <a href="/privacy" target="_blank" rel="noopener">kebijakan privasi</a>.</p>
                            </div>
                        @endif
                        @if($register)
                            @include('public.field', ['name' => 'name', 'label' => 'Nama tampilan', 'autocomplete' => 'nickname', 'min' => 2, 'max' => 120, 'type' => 'text'])
                        @endif
                        @include('public.field', ['name' => 'email', 'label' => 'Alamat surel', 'type' => 'email', 'autocomplete' => 'email', 'max' => 255, 'value' => $reset && is_string($resetEmail) ? $resetEmail : '', 'placeholder' => 'nama@kampus.ac.id'])
                        @if(!$forgot)
                            @include('public.field', ['name' => 'password', 'label' => $reset ? 'Kata sandi baru' : 'Kata sandi', 'type' => 'password', 'autocomplete' => $login ? 'current-password' : 'new-password', 'min' => 12, 'max' => 200, 'help' => $login ? '' : 'Minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.'])
                        @endif
                        @if($register || $reset)
                            @include('public.field', ['name' => 'password_confirmation', 'label' => 'Ulangi kata sandi', 'type' => 'password', 'autocomplete' => 'new-password', 'min' => 12, 'max' => 200])
                        @endif
                        @if($login)
                            <div class="pub-auth-options"><label><input type="checkbox" name="remember"> Ingat saya</label><a href="/forgot-password">Lupa sandi?</a></div>
                        @endif
                        @if($reset)<input type="hidden" name="token" value="{{ is_string($resetToken) ? $resetToken : '' }}">@endif
                        <button class="pub-submit" type="submit">{{ $register ? 'Buat akun' : ($forgot ? 'Kirim tautan pemulihan' : ($reset ? 'Simpan kata sandi' : 'Masuk')) }} <span aria-hidden="true">→</span></button>
                        @if($login || $register)
                            <div class="pub-google-group">
                                <div class="pub-divider"><span>atau</span></div>
                                <button class="pub-google" type="button" data-google>
                                    <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="#4285F4" d="M21.8 12.2c0-.7-.1-1.4-.2-2.1H12v4h5.5a4.7 4.7 0 0 1-2 3.1v2.6h3.3c1.9-1.8 3-4.4 3-7.6Z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.8-2.5l-3.3-2.6c-.9.6-2.1 1-3.5 1-2.7 0-5-1.8-5.8-4.3H2.8v2.7A10.2 10.2 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.2 13.6a6.3 6.3 0 0 1 0-3.8V7.1H2.8a10.2 10.2 0 0 0 0 9.2l3.4-2.7Z"/><path fill="#EA4335" d="M12 5.6c1.5 0 2.8.5 3.8 1.5l2.9-2.9A9.5 9.5 0 0 0 12 1.5a10.2 10.2 0 0 0-9.2 5.6l3.4 2.7A6.1 6.1 0 0 1 12 5.6Z"/></svg>
                                    Lanjutkan dengan Google
                                </button>
                            </div>
                        @endif
                    </form>
                    @if($forgot || $reset)
                        <a href="/login" class="pub-back-link">Kembali ke halaman masuk</a>
                    @else
                        <p class="pub-auth-switch">{{ $register ? 'Sudah punya akun?' : 'Belum punya akun?' }} <a href="{{ $register ? '/login' : '/register' }}">{{ $register ? 'Masuk' : 'Daftar' }}</a></p>
                    @endif
                    @if(!$register)
                        <nav class="pub-auth-legal" aria-label="Informasi uji coba"><a href="/terms">Syarat</a><a href="/privacy">Privasi</a><a href="/help">Bantuan</a></nav>
                    @endif
                @endif
            </div>
        </section>
    </div>
</main>
