@php
    $titles = ['privacy' => 'Privasi dan data', 'terms' => 'Syarat penggunaan', 'guidelines' => 'Panduan komunitas', 'help' => 'Bantuan uji coba'];
    $current = request()->path();
    $support = filter_var(config('app.support_email'), FILTER_VALIDATE_EMAIL);
@endphp
<div class="pub-info">
    <a class="pub-skip" href="#bacaan">Lewati navigasi</a>
    <header class="pub-info-header">
        <a class="pub-wordmark" href="/" aria-label="Kolabriva, beranda"><img src="{{ asset('assets/mark.svg') }}" width="36" height="36" alt="">Kolabriva</a>
        <nav class="pub-primary-links" aria-label="Navigasi utama"><a href="/#jelajahi">Studio AI</a><a href="/#cara-kerja">Cara kerja</a><a href="/#pengguna">Untuk siapa</a></nav>
        <div class="pub-header-actions">@include('public.appearance-button')<a class="pub-nav-login" href="/login">Masuk</a></div>
    </header>
    <div class="pub-info-grid">
        <nav aria-label="Bantuan dan kebijakan" class="pub-info-nav">
            @foreach($titles as $slug => $name)
                <a href="/{{ $slug }}" @if($current === $slug) aria-current="page" @endif>{{ $name }}</a>
            @endforeach
        </nav>
        <main id="bacaan" class="pub-prose">
            <h1>{{ $titles[$current] }}</h1>
            @switch($current)
                @case('privacy')
                    <p class="pub-lead">Ketahui siapa yang dapat melihat profilmu, apa yang tersimpan ketika tim bekerja, dan ke mana pesan AI dikirim.</p>
                    <h2>Akun, kuki, dan profil</h2>
                    <p>Nama dan alamat surel digunakan untuk mengenali akunmu. Sistem menyimpan kata sandi dalam bentuk hash satu arah. Jika memakai Google, layanan menerima identitas akun Google, nama, alamat surel terverifikasi, dan foto jika tersedia. Kuki sesi membuatmu tetap masuk di peramban. Pilihan tampilan dan suara tersimpan di perangkatmu. Setelah kamu masuk, pilihan yang diterapkan juga tersimpan di akunmu.</p>
                    <p>Profil yang terlihat di ruang kampus dapat ditemukan oleh anggota institusi yang sama. Pilih visibilitas privat di pengaturan untuk menyembunyikannya dari pencarian. Nama anggota tetap dapat muncul pada proyek yang diikuti.</p>
                    <h2>Pekerjaan dan percakapan</h2>
                    <p>Anggota ruang proyek dapat membaca tugas dan komentar tim. Pemilik proyek meninjau lamaran dan mengonfirmasi penyelesaian. Rekam kontribusi mencatat peranmu di proyek. Notifikasi dapat memuat nama dan aktivitas pengguna yang terkait denganmu.</p>
                    <p>Saat kamu menggunakan Studio AI, Kolabriva mengirim pesan dan konteks percakapan yang relevan ke {{ in_array(parse_url(config('services.ai.base_url'), PHP_URL_HOST), ['api.dattioai.com', 'bandelbanget.xyz'], true) ? 'Dattio AI' : 'penyedia AI yang dipilih pengelola' }}. Untuk usulan tugas, kamu dapat menyunting tujuan proyek sebelum mengirimnya bersama kategori, jenis proyek, cara kerja, dan kapasitas tim. Riwayat percakapan tersimpan di akunmu dan dapat kamu hapus. Hindari mencantumkan data kontak, kredensial, atau dokumen rahasia.</p>
                    <h2>Penyimpanan dan permintaan data</h2>
                    <p>Data proyek tersimpan selama uji coba berlangsung. Untuk menutup akses dan meminta peninjauan data pribadi, buka <a href="/account/closure">Tutup akun</a> dan konfirmasi kode yang dikirim ke surelmu. Jadwal penghapusan arsip, catatan keamanan, data penyedia, dan cadangan perlu dikonfirmasi kepada pengelola. Untuk meminta salinan atau koreksi, sebutkan akun dan data terkait melalui kanal bantuan.</p>
                    <p><a href="/help#kontak">Hubungi pengelola uji coba</a> · <a href="https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022">Baca UU Pelindungan Data Pribadi</a></p>
                    @break
                @case('terms')
                    <p class="pub-lead">Syarat uji coba versi 1.0 · 11 Desember 2026</p>
                    <h2>Menggunakan ruang kampus</h2>
                    <p>Uji coba independen ini ditujukan kepada peserta yang diundang. Gunakan identitas yang benar, simpan kode undangan untuk diri sendiri, dan jaga akses akun. Verifikasi surel membuktikan akses ke kotak masuk. Pengakuan status mahasiswa atau perwakilan organisasi memerlukan pemeriksaan terpisah.</p>
                    <h2>Kesepakatan proyek</h2>
                    <p>Sebelum bergabung, baca hasil yang diminta, tenggat, kapasitas tim, dan kompensasi. Pemilik dan anggota perlu menyepakati revisi, pemakaian hasil, serta pembayaran secara langsung. Kolabriva mencatat alur proyek. Pembayaran, penitipan dana, dan penyelesaian sengketa keuangan berlangsung di luar aplikasi.</p>
                    <h2>Karya, AI, dan portofolio</h2>
                    <p>Bagikan hasil yang kamu buat atau berhak gunakan. Minta izin sebelum memublikasikan materi milik tim atau mitra. Tinjau semua saran AI sebelum mengambil tindakan. Rekam proyek menunjukkan konfirmasi pemilik atas kontribusi anggota.</p>
                    <h2>Masalah atau keberatan</h2>
                    <p>Laporkan penyamaran, permintaan pembayaran mencurigakan, atau keberatan atas catatan proyek dengan menyertakan tautan dan konteks. Pengelola memerlukan informasi yang cukup untuk memeriksa laporan. <a href="/help#kontak">Lihat kanal bantuan</a>.</p>
                    @break
                @case('guidelines')
                    <p class="pub-lead">Gunakan ruang ini untuk menemukan rekan, belajar bersama, dan menyelesaikan pekerjaan dengan adil.</p>
                    <h2>Hormati pilihan orang lain</h2>
                    <p>Kirim permintaan koneksi yang sesuai minat. Beri waktu untuk menjawab. Hentikan kontak bila penerima menolak. Pelecehan, intimidasi, spam, serta penyebaran data kontak pribadi tanpa izin dapat dilaporkan.</p>
                    <h2>Tulis kebutuhan dengan jujur</h2>
                    <p>Jelaskan ruang lingkup, jumlah anggota, bentuk kompensasi, dan siapa yang akan menggunakan hasil. Hindari klaim identitas atau afiliasi yang tidak bisa dibuktikan. Jangan meminta biaya pendaftaran proyek atau kredensial anggota.</p>
                    <h2>Hargai kontribusi tim</h2>
                    <p>Berikan ulasan pada karya dan proses. Cantumkan peran orang yang terlibat sebelum menutup proyek. Gunakan AI untuk umpan balik, penyusunan rencana, dan belajar. Hormati aturan akademik serta hak pencipta.</p>
                    <h2>Sampaikan laporan atau tanggapan</h2>
                    <p>Gunakan tindakan laporkan pada profil atau proyek terkait. Simpan tautan dan tanggal kejadian. Kamu juga dapat memblokir akun dari profilnya. Untuk keberatan atas keputusan, sertakan konteks tambahan melalui <a href="/help#kontak">kanal pengelola</a>.</p>
                    @break
                @case('help')
                    <p class="pub-lead">Temukan bantuan untuk undangan, akses akun, dan kendala saat berkolaborasi.</p>
                    <h2>Kode undangan atau surel verifikasi</h2>
                    <p>Minta kode kepada penyelenggara yang mengundangmu. Setelah mendaftar, periksa kotak masuk dan folder pesan sampah. Jika tautan verifikasi sudah kedaluwarsa, masuk kembali dan pilih <strong>Kirim ulang tautan</strong>.</p>
                    <h2>Tidak dapat masuk</h2>
                    <p><a href="/forgot-password">Minta tautan pemulihan</a> jika kamu lupa kata sandi. Bila tombol Google mengabarkan layanan belum tersedia, gunakan surel dan kata sandi. Untuk akun Google yang belum mempunyai sandi lokal, gunakan pemulihan melalui surel yang sama.</p>
                    <h2>Menutup akun</h2>
                    <p>Dari Pengaturan, pilih <a href="/account/closure">Tutup akun</a>, minta kode melalui surel, lalu konfirmasi dampaknya. Akses dinonaktifkan segera. Simpan nomor permintaan untuk menanyakan keputusan pengelola atas data pribadi, catatan bersama, dan retensi.</p>
                    <h2 id="kontak">Hubungi pengelola</h2>
                    <p>Untuk melaporkan proyek, mengajukan keberatan, meminta bantuan akun, atau membahas data pribadimu, sertakan alamat halaman, waktu kejadian, dan langkah yang telah dicoba. Simpan kata sandi dan kode verifikasi untuk dirimu sendiri.</p>
                    @if($support)
                        <p><a class="pub-contact-link" href="mailto:{{ $support }}">{{ $support }}</a></p>
                    @else
                        <p>Gunakan kanal yang mengirimkan undangan uji coba kepadamu. Kontak bantuan publik akan ditampilkan saat pengelola menetapkannya.</p>
                    @endif
                    @break
            @endswitch
        </main>
    </div>
</div>
