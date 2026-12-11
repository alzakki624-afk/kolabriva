# Kolabriva

Kolabriva adalah ruang kolaborasi proyek mahasiswa untuk pilot UIN Sultan Syarif Kasim Riau. Mahasiswa dapat mencari teman lintas prodi, menyusun rencana di Studio AI, membentuk tim, dan menyimpan hasil kerja di portofolio. Pengurus organisasi dan mitra UMKM dapat menerbitkan kebutuhan proyek, meninjau pelamar, dan mengikuti pekerjaan tim.

**The Student Project Economy** · *From Ideas to Opportunities.*

[Mulai dengan Docker Compose](#menjalankan-seluruh-stack-dengan-docker-compose) · [Rilis dan paket](#rilis-dan-paket) · [Ruang pengelola](#ruang-pengelola) · [Hasil pengujian](docs/QA-RESULTS.md) · [Spesifikasi produk](docs/KOLABRIVA-PRODUCT-MASTER-SPECIFICATION.md)

![Dasbor Kolabriva dengan Studio AI, proyek aktif, agenda, dan direktori teman](docs/previews/dashboard-desktop.png)

## Coba satu alur dari awal sampai selesai

1. Daftar dengan kode undangan pilot melalui email dan sandi atau Google. Akun email perlu membuka tautan verifikasi.
2. Lengkapi keahlian dan minat di profil. Cari teman lewat **Teman**, lalu kirim permintaan koneksi. Penerima melihat permintaan di akunnya sendiri.
3. Buat proyek dengan ringkasan, kebutuhan skill, dan jumlah anggota. **AI** membantu menyusun draf brief atau pembagian tugas ketika penyedia sudah dikonfigurasi.
4. Teman dapat mengajukan diri pada proyek. Pemilik juga dapat melihat kecocokan kandidat dan mengirim undangan. Anggota yang telah bergabung dapat mengerjakan tugas dan berdiskusi di ruang proyek.
5. Setelah semua tugas selesai, pemilik mengonfirmasi penyelesaian proyek. Kontribusi anggota muncul di portofolio dengan status verifikasi pemilik. Bunyi untuk notifikasi baru dapat diaktifkan lewat **Tampilan & suara**.

Contoh penggunaan oleh panitia kampus, tim lintas prodi, dan UMKM tersedia di [skenario penggunaan](docs/USE-CASES.md).

### Foto profil dan nada notifikasi

- **Mengganti foto.** Buka menu profil di kanan atas, pilih **Foto profil**, lalu pilih gambar JPG, PNG, atau WebP hingga 4 MiB. Periksa potongan persegi dan pilih **Simpan foto**. Untuk kembali ke inisial, pilih **Hapus foto** lalu simpan. Pengaturan visibilitas profil juga berlaku pada fotonya.
- **Memilih nada.** Buka **Tampilan & suara**, aktifkan **Bunyi notifikasi**, lalu coba **Kristal**, **Denyut**, atau **Mekar**. Atur volume dan pilih **Dengarkan contoh**. **Terapkan** menyimpan pilihan untuk notifikasi berikutnya di aplikasi yang sedang terbuka. Indikator visual juga tersedia saat suara dimatikan.

Contoh rekaman lokal tersedia untuk didengarkan langsung. [Kristal](server/public/assets/audio/crystal.wav) · [Denyut](server/public/assets/audio/pulse.wav) · [Mekar](server/public/assets/audio/bloom.wav)

## Ruang pengelola

Masuk melalui halaman yang sama dengan anggota. Akun pengelola lokal diarahkan ke **Ruang pengelola** di `/admin`. Di komputer Laragon, alamat masuk dan sandi ada di `%LOCALAPPDATA%\Kolabriva\Preview\akun-lokal.txt`. Dari menu **Akun**, pengelola dapat membuka ruang anggota dan menyunting profil atau foto sendiri.

| Tujuan | Langkah di ruang pengelola |
|---|---|
| Mengubah isi halaman | Buka **Konten situs → Buat konten** dan pilih lokasi komponen. Isi teks, atur gambar, lalu buka **Pratinjau komponen** dan simpan draf. Di daftar konten, pilih **Lihat** untuk membaca atau **Sunting** untuk mengubahnya. Terbitkan saat siap. Tindakan **Hapus** ada di **Opsi lainnya**. |
| Mengelola gambar | Galeri di **Gambar** menyediakan pencarian, unggah, detail, penggantian berkas, pangkas, putar dan hapus. Setiap konten atau fitur yang memakai gambar galeri memperoleh salinannya sendiri. [Ponsel](docs/previews/galeri-mobile.png) · [Desktop](docs/previews/galeri-desktop.png) · [Editor foto](docs/previews/editor-foto-mobile.png) |
| Mengatur anggota dan pekerjaan | Buka **Pengguna** untuk membuat dan menyunting akun, menjeda akses, mengeluarkan pengguna dari kampus atau memulihkan keanggotaannya. Di **Data**, pilih proyek, tugas, komentar, portofolio atau laporan. Tugas, komentar dan karya mandiri dapat ditambah, diubah dan dihapus. Proyek yang telah berakhir dapat diarsipkan. Keputusan laporan menyimpan catatan untuk pelapor. |
| Mengubah fitur bawaan | Buka **Fitur → Modul bawaan**. Pengelola dapat membuka ketujuh modul, menyunting nama, keterangan dan urutannya, menjeda akses, menghapus modul dari kampus atau menambahkannya kembali. Perubahan mengikuti navigasi serta akses halaman dan API anggota. Data modul tersimpan selama dijeda atau dihapus dari menu kampus. [Tampilan modul](docs/previews/modul-bawaan-admin.png) |
| Menambahkan layanan kampus | Buka **Fitur → Formulir kampus → Buat fitur**, susun isian, pasang gambar sampul dan simpan draf. Pilih **Lihat** untuk memeriksa rincian atau **Sunting** untuk melanjutkan. Setelah fitur terbit, anggota dapat membukanya di `/app/features`. Pengelola dapat menarik atau menghapus fitur. Jika ada entri anggota, aplikasi meminta pengelola menanganinya sebelum menghapus fitur. |

**Gambar di dalam formulir.** Pada formulir konten bergambar dan fitur, bagian **Gambar** memperlihatkan lampiran saat ini. Pilih **Unggah atau ganti gambar** atau **Pilih dari galeri**. Untuk menyunting foto, pilih **Pangkas dan putar**, lalu tentukan rasio atau putar 90°. Isi teks alternatif sesuai isi foto. **Hapus dari formulir** melepaskan lampiran itu saja. Tombol simpan pada formulir menyimpan perubahan teks dan gambar bersama-sama. **Batal** mempertahankan versi sebelumnya. [Tampilan formulir di ponsel](docs/previews/form-fitur-gambar-mobile.png)

Contohnya, panitia bisa menerbitkan formulir persiapan pameran dengan judul kegiatan, tanggal, pilihan lokasi dan centang kesiapan. Pengelola dapat menambah isian saat merancang formulir. Sesudah ada entri, struktur isian dilindungi agar catatan yang sudah dikirim tetap terbaca. [Skenario pengelola dan anggota](docs/USE-CASES.md#dari-draf-menjadi-layanan-kampus)

## Fitur dari kategori produk yang relevan

| Kebutuhan mahasiswa | Pola dari produk pembanding | Penerapan di Kolabriva |
|---|---|---|
| Menemukan peluang kampus | Profil keahlian dan lamaran di [Handshake](https://go.joinhandshake.com/rs/390-ZTF-353/images/Handshake_SystemFeaturesandHighlights_21.pdf) | Papan proyek, filter, detail kebutuhan, dan pengajuan diri |
| Menemukan anggota tim | Pencarian peserta dan pembentukan tim di [Devpost](https://help.devpost.com/article/75-participants-page-forming-a-team) | Direktori teman, koneksi dua arah, pencocokan skill dan undangan |
| Membantu usaha sekitar | Brief, anggaran, dan proposal di [Upwork](https://support.upwork.com/hc/en-us/articles/20448713403667--Post-a-job) | Proyek berbayar dengan anggaran indikatif dan seleksi anggota. Pembayaran berlangsung di luar platform |
| Menjaga koordinasi | Papan tugas di [Trello](https://trello.com/guide/trello-101) dan percakapan kelompok di [Discord](https://discord.com/) | Status tugas, penanggung jawab, tenggat, dan komentar dalam ruang proyek |
| Belajar dari hasil kerja | Penyerahan tugas dan umpan balik dalam sistem pembelajaran. [Moodle](https://docs.moodle.org/25/en/Adding/editing_an_assignment) | Anggota menyerahkan hasil, menerima permintaan revisi, kemudian menyimpan kontribusi yang telah dikonfirmasi pemilik proyek. |
| Mengatur kegiatan dalam satu institusi | Akses mahasiswa dan alur persetujuan dalam sistem informasi kampus. [Pedoman akademik UIN Suska Riau](https://fst.uin-suska.ac.id/wp-content/uploads/2025/08/DOC-20250827-WA0059.pdf#page=28) | Institusi mengelompokkan anggota, profil, proyek, dan hak moderator. Pengelolaan KRS dan nilai tetap melalui sistem akademik kampus. |
| Menunjukkan hasil kerja | Publikasi proyek di [Behance](https://help.behance.net/hc/en-us/articles/204483684-Guide-Create-Publish-A-Project) | Bukti berupa tautan, rekam kontribusi, dan status verifikasi |
| Mulai dari ide yang masih mentah | Asisten percakapan sebagai alternatif menulis brief sendiri | Copilot menyimpan riwayat percakapan milik pengguna dan membantu merinci tujuan, pekerjaan, dan peran tim |

## Desain dan navigasi

| Perangkat | Beranda ruang kerja | Masuk dan daftar |
|---|---|---|
| Ponsel | Studio AI berada di atas agenda. Kartu ditumpuk, dengan navigasi bawah dan bilah atas yang tetap terlihat saat menggulir. | Tiket proyek muncul dari balik lembar formulir. |
| Tablet | Dua kolom menampung agenda dan kartu kerja di samping rel navigasi ringkas. | Ilustrasi pendek dan formulir memakai ruang baca yang lebih lebar. |
| Desktop | Kisi tiga kolom dengan Studio AI, proyek fokus, agenda dan aktivitas. Navigasi samping berlabel menghubungkan semua modul. | Ilustrasi perencana proyek di kiri dan formulir di kanan. |

Dasbor ponsel menggunakan kanvas polos dan kapsul tanggal. Pada desktop, agenda dan aktivitas tampil berdampingan. Efek kaca berada pada kartu dan kontrol. Plus Jakarta Sans dimuat dari server aplikasi. [Sistem UX dan pratinjau aplikasi](docs/UX-SYSTEM.md)

Saat tab pertama kali dibuka, logo Kolabriva muncul singkat. Pengguna dapat langsung mengetuk atau memakai papan ketik. Bilah atas yang melekat memiliki lengkung kaca di tepi bawah. Di Studio AI, kolom pertanyaan berada di atas tombol **Kirim** yang selebar kolom. Kolom tumbuh dari 68 hingga 136 piksel, lalu teks dapat digulir di dalamnya. Pemuatan data mengikuti bentuk kartu pada perangkat pengguna. [Navigasi ponsel](docs/previews/navigasi-mobile.png) · [Navigasi desktop](docs/previews/navigasi-desktop.png) · [Studio AI ponsel](docs/previews/studio-ai-mobile.png) · [Studio AI desktop](docs/previews/studio-ai-desktop.png)

Tombol cari di bilah atas memanjang menjadi isian. Setelah dua karakter, daftar menampilkan hingga tiga proyek dan tiga teman dari direktori yang dapat diakses akun. Panah bawah masuk ke hasil, Enter membuka pilihan, dan Escape menutup pencarian. Tombol lonceng dan profil membuka dialog. Membuat proyek, menyunting profil, serta mengatur tampilan dapat dilakukan dari halaman aktif.

**Tampilan & suara** menyediakan mode biru es dan biru malam. Pengguna dapat mengatur intensitas kaca 0-100%, transparansi 20-90%, blur 0-40 piksel, saturasi 100-180%, serta kecerahan 70-130%. Panel menampilkan perubahan langsung. **Terapkan** menyimpan pilihan dan **Batal** mengembalikan tampilan sebelumnya. Pilihan pengunjung disimpan di perangkat dan pilihan akun disinkronkan melalui PostgreSQL. Animasi menghormati pengaturan pengurangan gerak.

Gambar atrium, perencana proyek, prisma Studio AI, dan material optik dibuat khusus untuk Kolabriva. [Atrium](server/public/assets/media/campus-atrium.webp) · [Perencana proyek](server/public/assets/media/project-planner.webp) · [Prisma Studio AI](server/public/assets/media/studio-prism.webp) · [Material kaca](server/public/assets/media/glass-silk.webp)

## Arsitektur

| Bagian | Tanggung jawab |
|---|---|
| `matcher/` | **Laravel Rust 0.3.0**. Framework resmi menyajikan halaman publik dan endpoint pencocokan berbobot. Rust mengompilasi template landing yang sama dengan tampilan Laragon. [Rilis Laravel Rust](https://laravel.com/blog/introducing-laravel-for-rust) |
| `server/` | Laravel PHP 13, Sanctum dan Socialite mengelola sesi, email, Google, API proyek, pertemanan, AI, dan transaksi PostgreSQL. |
| `server/resources/views/` | Kerangka halaman, landing, autentikasi, workspace, dan dialog bersama. |
| `server/public/assets/` | CSS, font lokal, gambar, pengaturan penampilan, dan modul interaksi per halaman. |
| `server/public/assets/shared/` | Material pada kartu pratinjau, kontrol penampilan, dan sinkronisasi pilihan pengguna. |
| `server/public/assets/workspace/` | Modul per fitur, komponen antarmuka, gaya dasbor, dan kerangka pemuatan. |
| `server/public/assets/public/` | Interaksi formulir akun di halaman masuk, daftar, dan pemulihan sandi. |
| `server/public/assets/admin/` dan `server/resources/views/admin/` | Tata letak pengelola, navigasi, formulir penerbitan, perancang isian, dan editor data kampus. |
| `server/routes/site-console.php` dan `server/app/Domain/Admin/` | Kontrak CMS dan fitur kampus, katalog data yang dapat dikelola, serta tindakan untuk setiap jenis data. |
| `server/database/` | Migrasi PostgreSQL, kebijakan RLS, dan seed institusi. |
| `infra/` dan `docker-compose.yml` | Nginx, PHP-FPM, Redis untuk cache/sesi/antrean, serta role PostgreSQL. |
| `tests/load/`, `server/tests/`, `.github/workflows/` | Profil k6, pengujian integrasi dan unit, CI, serta deployment manual. |
| `tests/browser/` | Pemeriksaan interaksi, urutan keyboard, posisi konten saat dimuat, sinkronisasi preferensi, dan aksesibilitas antarmuka. |

Pemisahan modul JavaScript mengikuti materi modularisasi Dicoding. Template Blade, pengendali Laravel, dan layanan Rust tetap mengikuti struktur masing-masing kerangka kerja. [Modularisasi JavaScript di Dicoding](https://www.dicoding.com/academies/256)

Di Compose, Nginx meneruskan `GET /` ke Laravel Rust, menyajikan aset statis, dan meneruskan halaman akun serta API ke PHP-FPM. Pada Laragon tanpa proxy, Laravel PHP dapat menyajikan template landing yang sama. PostgreSQL adalah database relasional aplikasi. RLS memakai ID pengguna dan tenant dalam transaksi, dilengkapi pemeriksaan akses di controller dan policy. [Arsitektur dan isolasi](docs/ARCHITECTURE.md) · [Kebijakan RLS PostgreSQL](https://www.postgresql.org/docs/18/ddl-rowsecurity.html)

### Struktur berdasarkan tanggung jawab

Untuk mengubah satu alur, mulai dari modul yang menanganinya. Formulir akun ada di [public/auth.js](server/public/assets/public/auth.js). Halaman daftar proyek, formulir proyek, dan ruang kerja masing-masing berada di [project-directory.js](server/public/assets/workspace/project-directory.js), [project-editor.js](server/public/assets/workspace/project-editor.js), dan [project-room.js](server/public/assets/workspace/project-room.js). Percakapan AI, direktori teman, dan portofolio juga memiliki modul sendiri di direktori yang sama.

Pada pencocokan anggota, `app/Http/Controllers/Api/MatchingController.php` menangani HTTP dan otorisasi, `app/Services/MatchingService.php` memilih jalur pencocokan, `app/Domain/Matching/SkillRanking.php` menyimpan aturan skor, dan `app/Infrastructure/Matching/RustMatcher.php` memanggil layanan Rust. Validasi pengaturan tampilan berada di `app/Http/Requests`. Modul browser dibagi menurut area produk. Pembagian ini menerapkan prinsip Clean Architecture dalam struktur Laravel pada bagian 151-152 spesifikasi. [Materi arsitektur Dicoding](https://www.dicoding.com/academies/276-menjadi-back-end-developer-expert-dengan-javascript)

## Menjalankan seluruh stack dengan Docker Compose

1. Salin `server/.env.example` menjadi `.env` di akar repositori. Isi `APP_KEY` dengan hasil perintah pertama di bawah. Jalankan perintah kedua untuk setiap nilai `REPLACE_WITH_...` yang membutuhkan rahasia acak tersendiri.

   ```sh
   php -r "echo 'base64:', base64_encode(random_bytes(32)), PHP_EOL;"
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

2. Cocokkan `APP_URL`, `HTTP_PORT`, `SANCTUM_STATEFUL_DOMAINS`, dan URI callback Google. Konfigurasi contoh menggunakan HTTP lokal pada port 8080.

3. Bangun image, buat skema melalui layanan migrasi, lalu jalankan aplikasi:

   ```sh
   docker compose build --pull app matcher web
   docker compose run --rm migrate
   docker compose up -d --wait
   ```

4. Buka [Kolabriva lokal](http://localhost:8080). Pada pengembangan dengan `MAIL_MAILER=log`, tautan verifikasi dan pemulihan sandi tersimpan di log Laravel dalam volume `app_storage`. Perlakukan tautan itu sebagai rahasia.

## Rilis dan paket

Satu versi Kolabriva mencakup kode aplikasi, migrasi PostgreSQL, dan tiga paket kontainer untuk Linux AMD64. Gunakan tag yang sama untuk ketiganya agar aset web, API dan layanan pencocokan cocok. Berkas `images.txt` mencantumkan referensi paket berdasarkan digest. [GitHub Releases](https://github.com/alzakki624-afk/kolabriva/releases) · [Catatan v0.2.0](docs/releases/v0.2.0.md)

| Paket di GitHub Container Registry | Digunakan untuk |
|---|---|
| [kolabriva-php](https://github.com/alzakki624-afk/kolabriva/pkgs/container/kolabriva-php) | Aplikasi Laravel, migrasi, antrean dan tugas terjadwal |
| [kolabriva-matcher](https://github.com/alzakki624-afk/kolabriva/pkgs/container/kolabriva-matcher) | Laravel Rust untuk halaman pengenalan dan pencocokan anggota |
| [kolabriva-web](https://github.com/alzakki624-afk/kolabriva/pkgs/container/kolabriva-web) | Nginx, aset statis dan penerusan permintaan ke aplikasi |

Untuk memakai paket **v0.2.0**, unduh kode sumber dari rilis tersebut dan siapkan `.env` sesuai langkah 1 dan 2 di atas. Tambahkan `IMAGE_TAG=v0.2.0` di `.env`. Jika paket dibatasi untuk kolaborator, masuk ke `ghcr.io` dengan akun yang memiliki akses baca. Jalankan perintah berikut dari direktori yang memuat `docker-compose.yml`.

```sh
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml --profile operations pull
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml run --rm migrate
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml up -d --no-build --wait
```

Arsip Docker juga tersedia pada bagian **Assets** di [rilis v0.2.0](https://github.com/alzakki624-afk/kolabriva/releases/tag/v0.2.0). Untuk memasang dari arsip, unduh tiga berkas `.tar.gz` berawalan `kolabriva-`, `images.txt` dan `SHA256SUMS` ke direktori Compose. Periksa isinya lalu muat paket ke Docker.

```sh
sha256sum -c SHA256SUMS
docker load --input kolabriva-php-v0.2.0-linux-amd64.tar.gz
docker load --input kolabriva-matcher-v0.2.0-linux-amd64.tar.gz
docker load --input kolabriva-web-v0.2.0-linux-amd64.tar.gz
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml pull postgres redis
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml run --rm --pull never migrate
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml up -d --no-build --pull never --wait
```

Setelah layanan siap, buka [Kolabriva lokal](http://localhost:8080). [Konfigurasi deployment dan pemulihan](docs/DEPLOYMENT.md)

## Pengembangan di Laragon

Untuk membuka kembali pratinjau yang sudah disiapkan pada komputer ini, jalankan perintah berikut di PowerShell dari akar proyek.

```powershell
.\infra\local\start-preview.ps1
```

Skrip memeriksa PostgreSQL, kotak surat Mailpit, PHP, dan layanan pencocokan Laravel Rust, lalu menyalakan layanan yang sedang berhenti. Setelah pemeriksaan kesehatan selesai, buka [Kolabriva](http://127.0.0.1:8765) atau [kotak surat pengembangan](http://127.0.0.1:8025).

Pada mesin ini, `matcherDistro` di konfigurasi pratinjau menunjuk ke Ubuntu WSL. Binary matcher tersimpan di `~/.local/share/kolabriva/preview/bin/kolabriva-matcher`. Launcher menjalankannya pada `127.0.0.1:8781`, membaca kuncinya dari `server/.env`, dan memeriksa hasil pencocokan sintetis. Jika WSL atau binary belum tersedia, pencocokan tetap berjalan melalui PHP.

Untuk mencoba dasbor yang sudah berisi proyek pada komputer Laragon ini, gunakan akun di `%LOCALAPPDATA%\Kolabriva\Preview\akun-lokal.txt`. Berkas privat tersebut juga memuat kode undangan untuk mencoba pendaftaran.

Klaster PostgreSQL 18 untuk data uji tersimpan di `%LOCALAPPDATA%\Kolabriva\Preview\Data`. Lokasi aktif, port, PHP, dan bundel sertifikat tercatat di `%LOCALAPPDATA%\Kolabriva\Preview\config.json`. Untuk instalasi tim atau deployment, siapkan penyimpanan PostgreSQL persisten dan layanan pencocokan Rust sesuai [panduan deployment](docs/DEPLOYMENT.md).

Cadangan 11 Desember 2026 tersimpan di `%LOCALAPPDATA%\Kolabriva\Preview\Backup`. Berkas `kolabriva-pg18.tar.gz.dpapi` memuat salinan fisik klaster setelah PostgreSQL dihentikan secara tertib. Pemulihan memakai DPAPI lingkup `CurrentUser` dari profil Windows pembuat cadangan. Arsip sudah dipulihkan ke direktori kosong, dijalankan pada port loopback terpisah, dan diperiksa dengan kredensial aplikasi. Hasil perbandingan dan SHA-256 tercatat di `verification.json`. [Metode cadangan fisik PostgreSQL](https://www.postgresql.org/docs/18/backup-file.html)

Pratinjau pada mesin pengembangan tersedia di [Kolabriva Laragon](http://127.0.0.1:8765). Gunakan PHP 8.4 atau 8.5 dengan PDO PostgreSQL, mbstring, OpenSSL, fileinfo, GD dengan dukungan JPEG/PNG/WebP, dan EXIF. Konfigurasi unggahan yang digunakan adalah `upload_max_filesize=4M` dan `post_max_size=6M`. Untuk virtual host, arahkan document root ke `server/public`. Untuk server Artisan pada port 8765, atur `APP_URL=http://127.0.0.1:8765` dan sertakan `127.0.0.1:8765` dalam `SANCTUM_STATEFUL_DOMAINS`. Direktori `bootstrap/cache`, `storage/logs`, dan subdirektori `storage/framework` harus dapat ditulis oleh PHP.

Pada instalasi baru, jalankan perintah berikut dari direktori `server`. Jalankan `php artisan key:generate` satu kali saat `APP_KEY` masih kosong.

```sh
composer install
php artisan migrate --database=pgsql_migrator --seed
php artisan serve --host=127.0.0.1 --port=8765
```

Gunakan PostgreSQL lokal dengan role terpisah sesuai [panduan deployment](docs/DEPLOYMENT.md). Untuk pengembangan tanpa Redis, set `CACHE_STORE=file`, `SESSION_DRIVER=file`, dan `QUEUE_CONNECTION=sync`. Gunakan `APP_URL` dan domain Sanctum yang sama dengan alamat browser. Laravel Rust dapat dijalankan dari `matcher/` dengan `cargo run --locked -- serve --port 8081`. Atur `MATCHER_API_KEY` yang sama pada kedua proses, lalu arahkan `MATCHER_URL` pada proses PHP ke alamat Rust.

## Google, email, AI, dan notifikasi

- Klien Google untuk Laragon sudah terpasang di `server/.env.google-client.json`. Tombol pada halaman masuk dan daftar telah membuka layar resmi Google di Chrome. Untuk akun baru, pilih **Daftar**, isi kode undangan pilot, centang persetujuan, lalu pilih **Lanjutkan dengan Google**. Untuk kunjungan berikutnya, gunakan **Masuk**. [Daftar lokal](http://127.0.0.1:8765/register) · [Pengaturan Google](docs/DEPLOYMENT.md#masuk-dengan-google-di-laragon)
- Email pada pratinjau Laragon masuk ke [kotak surat Mailpit](http://127.0.0.1:8025). Buka pesan verifikasi di peramban yang dipakai untuk mendaftar. Skrip pratinjau menyalakan kotak surat secara otomatis. Konfigurasi layanan lokal dan pengiriman ke penerima publik tercantum dalam [panduan email](docs/DEPLOYMENT.md#email-pengembangan-di-laragon).
- Asisten AI memakai Dattio dengan model `deepseek-v4-flash`. Simpan `AI_API_KEY` di konfigurasi privat server. Gunakan `AI_BASE_URL` yang sesuai dengan penerbitan kunci di akun Dattio. Pengguna dapat menyunting tujuan proyek dan meninjau usulan sebelum menyimpannya sebagai tugas. [Dokumentasi Dattio](https://dattioai.com/docs)
- Notifikasi dibaca dari akun aktif ketika aplikasi terbuka. Pemutaran suara memerlukan interaksi pengguna sesuai perilaku browser.

## Memeriksa hasil

Tangkapan berikut berasal dari halaman yang berjalan di browser.

| Halaman | Ponsel | Tablet | Desktop |
|---|---|---|---|
| Pengenalan | [Ponsel](docs/previews/landing-mobile.png) | [Tablet](docs/previews/landing-tablet.png) | [Desktop](docs/previews/landing-desktop.png) |
| Masuk | [Ponsel](docs/previews/login-mobile.png) | [Tablet](docs/previews/login-tablet.png) | [Desktop](docs/previews/login-desktop.png) |
| Daftar | [Ponsel](docs/previews/register-mobile.png) | [Tablet](docs/previews/register-tablet.png) | [Desktop](docs/previews/register-desktop.png) |
| Dasbor | [Ponsel](docs/previews/dashboard-mobile.png) | [Tablet](docs/previews/dashboard-tablet.png) | [Terang](docs/previews/dashboard-desktop.png) · [Gelap](docs/previews/dashboard-gelap.png) |
| Saat memuat dasbor | [Ponsel](docs/previews/dashboard-loading-mobile.png) | [Tablet](docs/previews/dashboard-loading-tablet.png) | [Desktop](docs/previews/dashboard-loading-desktop.png) |

Lihat juga pencarian dengan hasil dari akun uji, dialog profil, dan pengaturan material. [Pencarian desktop](docs/previews/pencarian-desktop.png) · [Menu profil ponsel](docs/previews/menu-profil-mobile.png) · [Pengaturan kaca](docs/previews/pengaturan-mobile.png)

Tampilan pilihan foto dan nada tersedia dari akun uji dan panel tamu. [Pratinjau foto profil](docs/previews/foto-profil-mobile.png) · [Pilihan nada dan volume](docs/previews/nada-notifikasi-mobile.png)

Ruang pengelola memakai navigasi dan editor tersendiri. [Pengelola di ponsel](docs/previews/admin-mobile.png) · [Pengelola di desktop](docs/previews/admin-desktop.png) · [Pratinjau draf CMS](docs/previews/pratinjau-konten-admin-mobile.png)

Untuk melihat bentuk poni, gulir beranda sampai kartu proyek melintas di bawah bilah atas. Warna kartu terlihat melalui kaca. Garis tepi mengikuti lengkung di tengah bilah hingga kedalaman 14 piksel. Saat pencarian diperluas, daftar hasil tetap dapat dibuka di bawah bilah. [Bilah saat digulir di ponsel](docs/previews/navigasi-mobile.png) · [Bilah saat digulir di desktop](docs/previews/navigasi-desktop.png)

Lihat [peta kebutuhan MVP](docs/MVP-COVERAGE.md) untuk menelusuri hubungan antara spesifikasi master, implementasi dan pengujian.

```sh
cd server
php artisan test
cd ../matcher
cargo test --locked
```

Gunakan database pengujian khusus dan role terbatas untuk PHPUnit. Profil 100 pengguna memakai akun sintetis terpisah. Untuk menyiapkannya pada database pengembangan atau staging, jalankan `php tests/load/prepare.php 100` dari akar repositori. Skrip membuat tenant uji baru dan menyimpan kredensial dalam file sementara privat. Kirim isi file ke k6 melalui variabel lingkungan `TEST_USERS_JSON`. [Langkah dan parameter k6](docs/DEPLOYMENT.md) · [Hasil pengujian](docs/QA-RESULTS.md) · [Checklist rilis](docs/QA-CHECKLIST.md)

Pilot ini memerlukan persetujuan institusi sebelum memakai data mahasiswa sebenarnya. OAuth produksi, SMTP, penyedia AI, TLS, CDN, backup, dan pengujian pada infrastruktur tujuan membutuhkan konfigurasi operator. Kapasitas terukur selalu terkait dengan lingkungan dan pola trafik yang diuji.
