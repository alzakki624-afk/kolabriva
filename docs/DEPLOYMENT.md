# Deployment dan operasi Kolabriva

## Layanan Docker Compose

Nginx menjadi pintu masuk aplikasi. PostgreSQL, Redis, dan layanan pencocokan Rust memakai jaringan privat Compose. Proses Laravel, pekerja antrean, dan penjadwal memiliki akses keluar untuk menghubungi Dattio, Google, serta penyedia surel.

## Email pengembangan di Laragon

Pada pratinjau Windows, Laravel mengirim email verifikasi dan pemulihan sandi melalui SMTP ke Mailpit pada komputer yang sama. Untuk menyalakan kotak surat, jalankan perintah berikut di PowerShell dari akar proyek. Skrip memasang Mailpit versi 1.34.1 untuk Windows x64 pada pemakaian pertama dan memeriksa SHA-256 arsip rilis.

```powershell
.\infra\mailpit\start-local.ps1
```

Gunakan konfigurasi berikut di `server/.env` saat aplikasi dan Mailpit berjalan pada host Windows yang sama. Arahkan `APP_URL` ke alamat tempat pendaftar membuka aplikasi agar tautan verifikasi valid untuk sesi tersebut.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS=noreply@kolabriva.test
MAIL_FROM_NAME=Kolabriva
```

SMTP dan kotak masuk terikat ke alamat loopback. Buka [kotak masuk lokal](http://127.0.0.1:8025) untuk membaca pesan. Mailpit menyimpan hingga 300 pesan selama maksimal tujuh hari pada `%LOCALAPPDATA%\Kolabriva\Mailpit`. Pengiriman ke alamat publik memerlukan layanan SMTP transaksional, domain pengirim terverifikasi, pengaturan TLS sesuai penyedia, serta kredensial rahasia milik operator. [Panduan Mailpit](https://mailpit.axllent.org/docs/configuration/runtime-options/)

## Persiapan produksi

- Gunakan host/container platform dengan HTTPS load balancer, managed PostgreSQL dan Redis bila memungkinkan.
- Simpan rahasia di pengelola kredensial deployment. Berikan nilai ke proses saat kontainer dijalankan.
- Konfigurasi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, dan `DB_SSLMODE=require` bila provider mendukung.
- `TRUSTED_PROXIES` hanya CIDR proxy resmi.
- Saat setiap replika PHP-FPM dimulai, skrip `infra/php/start-fpm.sh` membuat cache konfigurasi dan rute. Compose menempatkan berkas tersebut pada `tmpfs` privat per replika dengan izin baca dan tulis hanya untuk pengguna aplikasi. Perubahan konfigurasi berlaku setelah replika dibuat ulang.
- Jalankan `docker compose run --rm migrate` dengan role migrator.
- Sebelum migrasi, alur rilis menjalankan `php artisan kolabriva:check-production` untuk memeriksa mode produksi, HTTPS, kuki aman, dan konfigurasi pengirim SMTP. Uji pengiriman ke kotak masuk sasaran secara terpisah.
- Terapkan migrasi `000016` untuk foto profil. Semua replika membaca foto yang telah diperkecil dari PostgreSQL. Aktifkan GD dan EXIF pada PHP serta pastikan cache perantara meneruskan permintaan `/api/profile/avatars/*` ke aplikasi.
- Jalankan worker terpisah; pantau queue lag, failed jobs, memory, CPU, FPM saturation, Nginx 429/5xx, DB connections/locks, Redis memory, dan AI provider errors.
- Backup PostgreSQL secara otomatis, enkripsi backup, aktifkan PITR bila tersedia, dan uji restore berkala.

## Scale-out pada satu host Docker

Pada host yang dirilis oleh GitHub Actions, tetapkan `IMAGE_TAG=$(git rev-parse HEAD)` dan ekspor variabel itu sebelum menjalankan perintah Compose yang membuat ulang kontainer. Pipeline memberi tag SHA commit yang sama kepada image PHP, Nginx, dan Laravel Rust.

Contoh setelah semua service sehat:

```bash
docker compose up -d --scale app=3 --scale worker=2
```

Nginx upstream memakai Docker DNS resolver untuk mencari instance `app`. Ini bukan high availability lintas host. Untuk multi-host gunakan orchestrator/load balancer yang sesuai, Redis bersama, PostgreSQL terkelola, dan shared object storage. Perhatikan connection budget: `pm.max_children` pada setiap container dikalikan jumlah replika menentukan potensi koneksi PHP-FPM ke database.

## PostgreSQL connections

Tetapkan maksimum koneksi dengan menghitung web workers + queue workers + scheduler + migrator + monitoring. Tambahkan PgBouncer jika dibutuhkan, tetapi uji transaction pooling dengan Laravel session/transaction semantics. Jangan menaikkan `pm.max_children` tanpa menghitung memori dan kapasitas DB.

## Pemulihan versi aplikasi

Sebelum mengganti versi, catat SHA rilis yang sedang melayani pengguna dan simpan image rilis itu di host atau registri. Periksa kompatibilitas skema dengan versi sebelumnya. Untuk rilis yang mengubah struktur data, gunakan migrasi bertahap dan cadangan yang sudah diuji pemulihannya.

Jika pemeriksaan kesehatan versi baru gagal, jalankan perintah berikut pada host rilis dengan `PREVIOUS_SHA` berisi SHA yang telah diperiksa.

```sh
git checkout --detach "$PREVIOUS_SHA"
export IMAGE_TAG="$PREVIOUS_SHA"
docker compose up -d --no-build --wait --wait-timeout 180
docker compose exec -T web wget -q -O - http://127.0.0.1/api/ready
```

Periksa kembali proses masuk, dasbor, dan antrean setelah layanan kembali sehat. Pemulihan data akibat migrasi yang mengubah isi tabel mengikuti prosedur basis data yang telah dilatih pada salinan staging.

## Koneksi PHP-FPM dan PostgreSQL

Compose mengaktifkan `DB_FPM_REUSE=true` pada layanan aplikasi. Setiap proses PHP-FPM dapat menggunakan kembali satu koneksi runtime PostgreSQL. Saat mengambil koneksi, aplikasi membatalkan transaksi yang masih terbuka dan menjalankan `DISCARD ALL`. Konteks institusi dan pengguna berlaku selama transaksi yang menangani permintaan. Migrasi, Artisan, scheduler, dan pekerja antrean menggunakan koneksi biasa.

Atur jumlah proses per replika melalui `FPM_MAX_CHILDREN`. Nilai minimum delapan sesuai dengan jumlah proses siaga maksimum pada konfigurasi ini. Dengan dua replika dan 20 proses per replika, sediakan ruang hingga 40 koneksi runtime. Dengan delapan proses per replika, perhitungannya menjadi 16. Sisakan koneksi untuk pekerja antrean, migrasi, pemantauan, dan administrasi. Jika deployment memakai PgBouncer dalam mode transaksi, setel `DB_FPM_REUSE=false` dan uji ulang isolasi pengguna serta latensinya.

## CDN, aset publik, dan data akun

- Simpan aset publik berversi dalam cache CDN, seperti CSS, JavaScript, ikon, font, dan gambar. Gunakan nama berkas berbasis hash untuk aset yang boleh disimpan dalam waktu lama.
- Lewatkan cache CDN untuk `/api/*`, `/app`, halaman akun, `/sanctum/*`, serta respons yang membawa kuki, token, atau data pribadi.
- Redis menyimpan sesi, antrean, dan cache aplikasi di sisi server. PostgreSQL menyimpan data utama. Terbitkan versi aset baru atau hapus salinan lama dari CDN ketika aset berubah.

## Load testing

Contoh smoke-load dengan k6:

```bash
k6 run -e BASE_URL=https://staging.example.id tests/load/public-smoke.js
```

Skrip mengukur halaman publik `/` dan pemeriksaan kesehatan `/up`. Skenario terpisah di bawah mengukur waktu respons API ruang kerja setelah pengguna masuk.

Profil k6 menetapkan target p95 di bawah 1,5 detik. Catat juga tingkat kegagalan, laju permintaan, pemakaian CPU, panjang antrean PHP-FPM, serta jumlah koneksi PostgreSQL pada infrastruktur yang diukur.

## 100 pengguna terautentikasi (staging)

Pada GitHub Actions, alur **Kolabriva CI → Run workflow** menyediakan pilihan pengujian beban. Jika dipilih, CI menyiapkan seratus akun sementara, menjalankan dua replika PHP-FPM, lalu memeriksa halaman publik dan API dengan k6.

`tests/load/authenticated-api.js` membaca profil, proyek, direktori mahasiswa, notifikasi, dan portofolio. Setiap pengguna virtual masuk dengan akun uji tersendiri yang sudah terverifikasi dan memiliki keanggotaan aktif. Atur `BASE_URL` ke alamat staging dan `TEST_ACCOUNTS_FILE` ke berkas privat yang dihasilkan oleh `php tests/load/prepare.php 100`. Jalankan k6 dari akar repositori.

```bash
BASE_URL="$BASE_URL" TEST_USERS_JSON="$(cat "$TEST_ACCOUNTS_FILE")" k6 run tests/load/authenticated-api.js
```

Hasil 100 pengguna virtual berlaku untuk konfigurasi, data, dan pola akses pada saat pengukuran. [Hasil uji Kolabriva](QA-RESULTS.md) · [Variabel lingkungan k6](https://grafana.com/docs/k6/latest/using-k6/environment-variables/)

## CDN dan data autentikasi

Nginx mengirim ETag dan meminta revalidasi untuk aset publik. PHP menambahkan versi mtime pada CSS dan entry point JavaScript. Modul turunan dan landing Rust memakai URL aset stabil. Pada CDN, teruskan revalidasi untuk URL stabil dan atur CORS untuk font serta modul JS. HTML pribadi, login, Sanctum dan API mengirim `Cache-Control: private, no-store`.

## Kredensial dan fixture

Pada Laragon, operator dapat menjalankan `php artisan kolabriva:local-admin alamat@example.test` dari `server/` dan memasukkan sandi saat diminta. Perintah menggunakan koneksi migrator dan hanya tersedia pada lingkungan lokal. Akun pratinjau komputer disimpan di `%LOCALAPPDATA%\Kolabriva\Preview\akun-lokal.txt`. Staging menggunakan identitas sintetis. Operator produksi menggunakan kredensial tersendiri.

Untuk rilis yang memuat galeri, perubahan keanggotaan, modul bawaan dan gambar dalam formulir, terapkan migrasi hingga `000023` dengan koneksi migrator sebelum mengganti replika aplikasi. Cadangkan PostgreSQL beserta gambar, salinan yang telah diterbitkan, arsip keanggotaan, konfigurasi modul dan entri fitur. Cache CDN hanya untuk aset statis berversi. Teruskan permintaan data institusi, gambar unggahan dan konsol ke aplikasi. [Kebijakan CMS anggota](../server/database/migrations/2026_12_11_000019_scope_workspace_cms.php) · [Kebijakan katalog modul](../server/database/migrations/2026_12_12_000021_create_campus_modules.php) · [Migrasi sampul](../server/database/migrations/2026_12_12_000023_create_campus_feature_covers.php)

Pada staging lokal, penggantian dua replika PHP-FPM secara bersamaan sempat menghasilkan HTTP 502. Ganti replika secara bergiliran. Periksa `/api/ready` pada replika baru sebelum menghentikan replika berikutnya. Pergantian Nginx pada satu port masuk juga perlu diperhitungkan dalam jendela rilis.

### Masuk dengan Google di Laragon

1. Masuk ke [Google Auth Platform](https://console.cloud.google.com/auth/overview) dengan akun yang akan memiliki proyek. Pilih atau buat proyek Kolabriva.
2. Isi nama aplikasi **Kolabriva**, alamat surel dukungan, dan kontak pengembang. Untuk uji coba dengan akun Google pribadi, pilih audiens **External** dan tambahkan alamat akun penguji pada **Audience → Test users**.
3. Pada [halaman Clients](https://console.cloud.google.com/auth/clients), pilih **Create client → Web application**. Tambahkan alamat berikut pada **Authorized redirect URIs** untuk pratinjau Laragon yang berjalan di port 8765.

   ```text
   http://127.0.0.1:8765/auth/google/callback
   ```

4. Unduh JSON klien web, kemudian simpan sebagai `server/.env.google-client.json`. Berkas ini dikecualikan dari Git dan image Docker. Saat `APP_ENV=local`, aplikasi dapat membaca berkas tersebut langsung. Jika memakai cache konfigurasi, jalankan `php artisan config:clear` dari direktori `server`.
5. Buka [formulir masuk lokal](http://127.0.0.1:8765/login) dan pilih **Lanjutkan dengan Google**. Untuk alamat lain atau produksi, daftarkan URI callback yang sesuai dan isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, serta `GOOGLE_REDIRECT_URI` pada konfigurasi deployment.

Apabila akun Google baru memakai alamat yang dikelola penyedia surel lain, Kolabriva mengirim tautan konfirmasi tambahan. Pada Laragon, buka pesan di Mailpit menggunakan peramban tempat pendaftaran dimulai. Tautan berlaku sepuluh menit. Google memeriksa kecocokan URI callback dengan klien yang didaftarkan pemilik proyek. [Panduan OAuth untuk aplikasi web](https://developers.google.com/identity/protocols/oauth2/web-server)

### Akun uji beban

Compose memberikan password superuser kepada bootstrap PostgreSQL, password migrator kepada job `migrate`, dan password runtime kepada HTTP serta worker. Jalankan `docker compose run --rm migrate` untuk migrasi dan seed.

Jalankan `php tests/load/prepare.php 100` pada database pengembangan atau staging yang sudah dimigrasi. Skrip mengembalikan path file JSON sementara dengan kredensial acak bagi akun terverifikasi dalam tenant uji terpisah. Masukkan isinya ke `TEST_USERS_JSON`. Profil menambah kira-kira satu pengguna per tiga detik, mempertahankan 100 pengguna selama 90 detik, dan memberi jeda lima detik antariterasi. Setiap VU mempertahankan cookie sendiri. `TEST_VUS` dan `HOLD_DURATION` dapat disesuaikan untuk smoke test.

## Gated production deploy

Workflow `.github/workflows/deploy.yml` hanya dipicu manual dari branch `main`. Ia memeriksa bahwa commit yang sama memiliki CI run sukses, menggunakan GitHub Environment `production`, lalu menjalankan build, migrasi melalui `pgsql_migrator`, dan `docker compose up --wait` lewat SSH. Konfigurasikan secrets `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH`, `DEPLOY_SSH_PRIVATE_KEY`, dan `DEPLOY_KNOWN_HOSTS`. Simpan `.env` produksi hanya di host, bukan dalam repository. Lakukan backup dan pastikan migrasi memakai pola expand/contract sebelum memakai workflow ini. Ini template rollout; belum dihubungkan ke server tertentu atau diuji deploy karena kredensial dan host belum disediakan.
## Tinjauan penutupan akun

Operator berwenang menjalankan `php artisan kolabriva:account-closure` melalui koneksi migrator. Perintah ini menampilkan hingga 100 permintaan tertua yang belum selesai. Periksa satu kasus dan riwayat keputusan dengan `php artisan kolabriva:account-closure UUID`.

Setelah meninjau proyek bersama, sengketa, dan kebijakan retensi yang berlaku, gunakan `--action=retain` untuk mencatat alasan penundaan atau `--action=anonymize` untuk memproses data pribadi. Sertakan identitas operator dalam `--operator` dan referensi keputusan internal dalam `--note`. Hindari menuliskan data pribadi dalam catatan.

Anonimisasi mengganti identitas akun, mencabut kredensial, serta menghapus profil, tampilan, notifikasi, dan percakapan AI di institusi pilot terkait. Catatan proyek bersama, kontribusi, audit, data pada penyedia eksternal dan backup perlu ditangani menurut kebijakan institusi. Gunakan nomor permintaan untuk memberi kabar kepada pemohon melalui kanal pilot. Tetapkan kontak dan kebijakan retensi sebelum memproses data nyata.
