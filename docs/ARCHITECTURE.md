# Arsitektur dan pemisahan data

## Foto profil dan notifikasi

Editor foto memakai komponen yang sama di menu akun dan formulir profil. Pratinjau dibuat di perangkat. Saat pengguna menyimpan, pengendali menerima unggahan akun aktif, layanan gambar mengolah piksel, lalu PostgreSQL mengganti foto serta alamatnya dalam satu transaksi. Kunci asing pada profil juga menghapus fotonya ketika profil dihapus. [Editor foto](../server/public/assets/workspace/avatar-editor.js) · [Layanan gambar](../server/app/Services/RasterImage.php) · [Migrasi dan kebijakan akses](../server/database/migrations/2026_12_11_000016_create_profile_avatars.php)

Panel preferensi menangani pilihan nada, volume, dan pembatalan. Modul audio menjadwalkan nada melalui Web Audio di perangkat pengguna. Ruang kerja menggunakan pengaturan tersimpan saat menerima notifikasi baru. [Panel preferensi](../server/public/assets/shared/preferences.js) · [Pemutaran nada](../server/public/assets/shared/notification-audio.js)

## Penerbitan oleh pengelola

Controller CMS menyimpan teks, lokasi, status terbit dan versi gambar di PostgreSQL. Halaman publik membaca komponen terbit milik institusi pilot di `/api/public/content`. Halaman anggota membaca bagian `workspace-*` milik institusi dalam sesi di `/api/campus/content`. Judul dan gambar bawaan tetap tersedia saat daftar kosong atau layanan gagal.

| Lokasi CMS | Perubahan yang terlihat |
|---|---|
| Jenis `hero` | Judul, deskripsi, gambar dan tombol utama di halaman pengenalan |
| `landing-scenarios`, `landing-workflow`, `landing-audience` | Isi bagian Jelajahi, Cara kerja dan Untuk siapa |
| `auth-illustration` | Gambar perencana dan teks tiket pada halaman masuk dan daftar |
| `workspace-studio` | Judul, keterangan dan gambar Studio AI di beranda anggota |
| `workspace-discover-people`, `workspace-discover-projects` | Judul, keterangan dan gambar kartu penemuan |
| Bagian publik tambahan atau jenis `navigation` | Kartu informasi atau tautan navigasi kampus |

Perancang fitur menyimpan definisi isian bertipe dan catatan pengguna secara terpisah. Pengguna aktif mengisi layanan terbit. Pengelola mengubah konfigurasi dan mengelola entri di institusinya. Validasi server dan kebijakan PostgreSQL berlaku pula pada akses langsung melalui URL. [Rute](../server/routes/site-console.php) · [Migrasi konsol](../server/database/migrations/2026_12_11_000017_create_site_console.php) · [Cakupan publik dan anggota](../server/database/migrations/2026_12_11_000019_scope_workspace_cms.php)

## Katalog modul dan pustaka media

Katalog mencakup Studio AI, penemuan proyek, ruang proyek, teman, portofolio, notifikasi dan formulir kampus. Setiap kampus mewarisi konfigurasi awal. PostgreSQL menyimpan perubahan per kampus pada `campus_modules`. Halaman anggota, menu dan API memakai status yang sama. Halaman akun dan pengaturan selalu dapat dibuka agar pengguna tetap dapat mengelola akses dan privasinya. [Katalog](../server/app/Domain/Admin/CampusModules.php) · [Penjaga rute](../server/app/Http/Middleware/EnsureModuleEnabled.php)

Formulir CMS, layanan kampus dan modul bawaan menggunakan editor lampiran yang sama. Pratinjau unggahan, potongan dan putaran dibuat di perangkat. Permintaan simpan membawa teks dan perubahan lampiran dalam satu transaksi. Pemilihan dari galeri menyalin gambar serta teks alternatif ke publikasi. Gambar CMS mengikuti komponen. Sampul fitur dan modul disimpan di PostgreSQL dengan versi dan kebijakan akses tersendiri. Katalog hanya membaca metadata sampul. [Editor lampiran](../server/public/assets/admin/attachment-editor.js) · [Penyimpanan sampul](../server/database/migrations/2026_12_12_000023_create_campus_feature_covers.php)

Pengeluaran pengguna menghapus keanggotaan aktif dan mencatatnya untuk pemulihan. Rekam pekerjaan proyek tetap terhubung dengan identitas yang berhak. [Migrasi galeri dan keanggotaan](../server/database/migrations/2026_12_12_000020_create_campus_media_and_membership_archive.php)

## Dari kolom pencarian ke ruang proyek

Saat membuka dasbor, Laravel mengambil hingga empat proyek yang boleh dibaca akun melalui kueri direktori. Templat memakai jumlah proyek itu untuk membentuk kerangka pemuatan. Peramban menggunakan data yang sama pada tampilan pertama dan membaca kembali direktori saat dasbor diperbarui. [Pengendali ruang kerja](../server/app/Http/Controllers/WorkspaceController.php) · [Kerangka dasbor](../server/resources/views/workspace/skeleton.blade.php)

Modul navigasi menangani tombol pembuka, fokus, dan dialog akun. Modul pencarian mengirim dua permintaan setelah pengguna mengetik setidaknya dua karakter dan berhenti selama 250 milidetik. Kedua permintaan memakai sesi dan rute direktori yang juga melayani halaman Jelajahi dan Teman. [Navigasi](../server/public/assets/workspace/navigation.js) · [Pencarian](../server/public/assets/workspace/header-search.js)

Pengendali proyek mencocokkan judul, ringkasan, kategori berbahasa Indonesia, dan keahlian. Pengendali direktori menerapkan filter nama dan profil. Keduanya mendukung batas tiga hasil per kelompok untuk bilah atas. Ketika kata kunci berubah, peramban membatalkan permintaan sebelumnya dan hanya menampilkan hasil untuk kata kunci terakhir. Memilih proyek membuka ruang proyek. Memilih teman membuka profil di dialog. [Proyek](../server/app/Http/Controllers/Api/ProjectController.php) · [Teman](../server/app/Http/Controllers/Api/PeopleController.php)

## Perjalanan satu permintaan

1. Peramban memperoleh kuki sesi Laravel dan token CSRF melalui Sanctum.
2. Lapisan `auth:sanctum` dan `verified` memeriksa sesi serta status verifikasi alamat surel.
3. `EnsureTenantContext` mengambil identitas dan institusi dari akun yang masuk. Pada awal transaksi PostgreSQL, aplikasi menetapkan `app.user_id` dan `app.tenant_id`, kemudian memeriksa keanggotaan aktif.
4. Pengendali memvalidasi masukan dan memeriksa izin tindakan. Setiap kueri yang menyentuh tabel terlindungi juga tunduk pada kebijakan keamanan baris PostgreSQL (*row-level security* atau RLS).
5. Untuk pemeringkatan kandidat, Laravel mengirim kebutuhan keahlian dan daftar kandidat ke Rust melalui jaringan privat. Header `X-Service-Key` mengautentikasi layanan pemanggil. Jika layanan Rust sedang berhenti, Laravel menghitung peringkat menggunakan aturan cadangan.
6. Untuk permintaan AI, `AIChatService` memanggil penyedia dari server. Kunci API tersimpan pada konfigurasi server.

## Peran PostgreSQL

| Peran | Tanggung jawab |
|---|---|
| `postgres` | Menyiapkan klaster dan peran basis data. |
| `kolabriva_migrator` | Memiliki tabel, menjalankan migrasi skema, dan mengisi data awal. |
| `kolabriva_runtime` | Menjalankan kueri aplikasi dengan `NOSUPERUSER` dan `NOBYPASSRLS`. |

Migrasi menerapkan `ENABLE ROW LEVEL SECURITY` dan `FORCE ROW LEVEL SECURITY` pada tabel institusi, termasuk keanggotaan, profil, proyek, lamaran, tugas, komentar, koneksi, portofolio, notifikasi, serta percakapan AI. Hasil pemeriksaan pemilik tabel, atribut peran, dan kebijakan tersedia dalam [laporan verifikasi](QA-RESULTS.md).

Proses masuk mencari identitas di tabel global `users` sebelum institusi aktif diketahui. Tabel ini berada di luar RLS. Ketika API menampilkan seseorang kepada anggota lain, aplikasi membatasi pencarian menurut institusi, visibilitas profil, status blokir, serta kolom yang diperlukan. Tinjau kembali pemisahan tabel identitas sebelum membuka layanan untuk banyak institusi.

## Batas perlindungan RLS

Server aplikasi memiliki wewenang untuk menetapkan identitas melalui `set_config`. Kebocoran kredensial PostgreSQL atau eksekusi SQL bebas melalui aplikasi dapat merusak batas kepercayaan ini.

- Gunakan parameter terikat pada Eloquent dan PDO untuk setiap nilai dari pengguna. Susun klausa dinamis dari daftar kolom dan operasi yang diizinkan aplikasi.
- Simpan kredensial basis data di server. Gunakan peran runtime yang terpisah dari pemilik skema.
- Tetapkan identitas dalam transaksi permintaan. Pada PHP-FPM, bersihkan keadaan koneksi sebelum menyerahkannya ke permintaan berikutnya.
- Tinjau kebijakan ketika menambah tabel, relasi, atau jenis notifikasi. Untuk penulisan yang menyentuh akun lain, periksa hubungan proyek, kepemilikan, atau persetujuan koneksi yang memberi wewenang.
- Verifikasi kebijakan pada PostgreSQL, periksa catatan audit, serta uji pemulihan cadangan sebelum rilis.

## Tanggung jawab layanan

| Layanan | Bagian yang ditangani |
|---|---|
| Laravel PHP | Sesi, akun, profil, proyek, lamaran, pertemanan, tugas, portofolio, notifikasi, moderasi, serta permintaan AI. |
| Laravel Rust 0.3.0 | Halaman publik di Compose dan pencocokan kandidat. Endpoint internal `/v1/match` menerima ID dan keahlian kandidat yang sudah dipilih oleh aplikasi. |
| PostgreSQL | Data utama, transaksi, hubungan antardata, serta kebijakan keamanan baris. |
| Redis | Sesi, antrean pekerjaan, batas permintaan, dan cache aplikasi yang dipakai bersama oleh replika. |
| Nginx | Titik masuk HTTP, penyajian aset publik, pembatasan permintaan, serta penerusan ke Rust atau PHP-FPM. |

## Menambah kapasitas

Replika Laravel memakai Redis bersama sehingga permintaan berikutnya dari pengguna dapat dilayani replika lain. Hitung batas koneksi PostgreSQL dari jumlah proses PHP-FPM, pekerja antrean, dan kebutuhan operasi. Ukur indeks serta waktu kueri pada data yang menyerupai pilot. Layanan Rust dapat ditambah secara terpisah jika pencocokan membebani CPU.

CDN dapat menyimpan aset publik berversi, termasuk rekaman nada yang sama bagi semua pengguna. Halaman akun, foto profil, API, token CSRF, dan kuki sesi melewati cache bersama. Cadangan PostgreSQL menyertakan foto yang tersimpan. Penyimpanan objek privat menjadi pilihan untuk lampiran proyek pada tahap berikutnya. Parameter layanan dan pengukuran beban tercantum di [panduan deployment](DEPLOYMENT.md) dan [laporan QA](QA-RESULTS.md).
