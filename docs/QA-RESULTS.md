# Hasil verifikasi Kolabriva

**11 dan 12 Desember 2026.** Pengujian memakai akun sintetis di institusi uji tersendiri. Lingkungan pengembangan memakai PHP 8.5.12 Laragon, PostgreSQL 18 dan Laravel Rust 0.3.0 di WSL2.

## Alur produk dan antarmuka

### Gambar di dalam formulir pengelola

Suite Laravel dan PostgreSQL 18 lulus **41 pengujian dengan 1.223 asersi** setelah migrasi `000023`. Waktu eksekusi 4 menit 24,745 detik. Chromium di Laragon dan staging lokal menjalankan alur buat, lihat, sunting, terbitkan, lepas gambar dan hapus dari kedua formulir. Gambar beserta teks alternatif juga dibaca melalui akun anggota setelah fitur terbit. [Tes integrasi gambar](../server/tests/Feature/AdminMediaMembershipTest.php) · [Tes peramban kedua formulir](../tests/browser/form-images.cjs) · [Formulir di ponsel](previews/form-fitur-gambar-mobile.png)

- Pada halaman daftar, **Lihat** membaca kembali rincian CMS atau fitur dari server. Pengujian Chromium memeriksa detail berteks panjang pada lebar 320 dan 1.440 piksel, memastikan tidak ada luapan horizontal dan mengembalikan fokus ke tombol **Lihat** sesudah Escape.
- Di galeri, rotasi 90° mengubah foto 1.536 × 1.024 menjadi 1.024 × 1.536 piksel. Potongan persegi berukuran 1.024 × 1.024 dan hasil lanskap berukuran 1.024 × 576 piksel. Pengujian mengambil sampel piksel dan memeriksa bahwa simpan dengan versi kedaluwarsa menghasilkan HTTP 409. [Tes pengolahan gambar](../tests/browser/support/gallery-pixels.cjs)
- Pengujian backend mengirim berkas rusak bersama perubahan teks. Transaksi mempertahankan teks dan gambar sebelumnya. Saat modul dijeda atau fitur ditarik, alamat gambar anggota juga mengikuti pembatasan akses. [Kebijakan gambar PostgreSQL](../server/database/migrations/2026_12_12_000023_create_campus_feature_covers.php)
- Audit aksesibilitas ruang pengelola lulus pada 26 keadaan di enam rute. Empat keadaan di antaranya memeriksa editor pangkas yang dibuka dengan papan ketik di dalam formulir CMS dan fitur, pada ponsel bertema terang dan desktop bertema gelap. [Audit pengelola](../tests/browser/admin-accessibility.cjs)
- Firefox 162 dan WebKit 27.2 di Windows membuka kedua formulir dan menyunting PNG transparan 96 × 64 piksel. Rotasi menghasilkan 64 × 96, pangkasan persegi 64 × 64 dan lanskap 64 × 36 piksel. Warna latar hasil suntingan mengikuti hasil JPEG server. Membatalkan formulir lalu membukanya kembali tidak menyisakan lampiran draf.

Staging lokal memakai migrasi `000023` dan dua replika PHP-FPM. Penggantian dua replika sekaligus pada percobaan awal sempat menghasilkan HTTP 502. Pada rilis berikutnya, replika diganti bergiliran dan kesiapan masing-masing diperiksa. Sebanyak 226 berkas aplikasi cocok di kedua replika dan 73 aset yang disajikan Nginx cocok dengan sumber. Sesudah rilis, 24 dari 24 pemeriksaan kesiapan melalui Nginx mendapat HTTP 200. Angka ini mengukur kesiapan sesudah rilis.

Empat rangkaian Chromium pada staging akhir lulus, mencakup gambar dalam kedua formulir, pengelolaan modul bawaan, akses anggota dan pengelolaan galeri. Setelah pengujian CRUD, `/api/ready` pada masing-masing replika juga menyatakan siap.

### Pemeriksaan bentuk navbar dan profil baru

| Perubahan ruang pengelola | Hasil pengujian |
|---|---|
| Galeri dan CMS | Unggah, baca, sunting, ganti berkas, hapus dan pilih dari galeri berhasil melalui antarmuka. Gambar beserta teks alternatif pada konten tetap tersedia sesudah sumber dihapus. Browser memeriksa galeri pada 320, 390, 900 dan 1440 piksel. [Tes galeri dan pengguna](../tests/browser/admin-gallery.cjs) |
| Pengguna dan data | Akun sintetis berhasil dibuat, dibaca, disunting dan dikeluarkan dari kampus. Jeda, pengeluaran, pemulihan dan pengaktifan kembali diperiksa terpisah. Pemeriksaan juga mencakup pembersihan profil saat penutupan akun anggota yang sudah dikeluarkan. |
| Modul bawaan | Admin memperbarui nama dan urutan Studio AI, menjeda, menghapus dari kampus, dan memasangnya kembali. Saat modul ditarik, anggota memperoleh 404 pada halaman dan API, sedangkan pengelola tetap dapat membuka modul. Kampus lain mempertahankan pengaturannya. [Uji modul](../tests/browser/native-modules.cjs) |
| Beranda dengan modul terbatas | Pada empat lebar layar, konfigurasi yang hanya menyisakan Teman memperlihatkan label baru dan membatasi pencarian ke sumber yang aktif. Saat seluruh modul dimatikan, profil dan pengaturan tetap terjangkau. |
| Aksesibilitas galeri | Empat keadaan tambahan diperiksa saat galeri berisi gambar dan saat dialog foto terbuka. Tidak ada pelanggaran otomatis terkonfirmasi pada pemeriksaan tersebut. |

Pemeriksaan navbar membaca tepi yang dirender peramban pada halaman pengenalan, masuk, bantuan, karya bersama, dasbor anggota dan ruang pengelola. Penanda warna sementara pada kaca memungkinkan pengukuran kedalaman, kesimetrian, dan sambungan kedua bahu pada lebar 320, 390, 768 dan 1440 piksel. Tangkapan layar pratinjau menggunakan warna aplikasi yang sebenarnya. [Tes bentuk navbar](../tests/browser/navigation-contour.cjs) · [Ponsel](previews/navigasi-mobile.png) · [Desktop](previews/navigasi-desktop.png)

Chromium, Firefox dan WebKit di Windows lulus 72 pemeriksaan kontur (enam jenis halaman pada empat lebar di setiap mesin). Ketiganya juga memeriksa kemunculan logo pada pembukaan pertama, perpindahan ke halaman berikutnya, dan preferensi pengurangan gerak. [Kaca ponsel dalam mode gelap](previews/navigasi-mobile-gelap.png)

Empat akun sintetis dimulai tanpa baris profil, masing-masing berperan sebagai anggota, moderator, pengurus kampus dan pengelola situs. Seluruhnya dapat menyimpan biodata, mengunggah WebP, mengganti foto, dan menghapusnya. Hasil yang tampil adalah JPEG 384 × 384 piksel. Berkas yang gagal validasi menghasilkan HTTP 422. Alamat versi lama dan foto yang tidak boleh dibaca oleh akun lain menghasilkan HTTP 404. Pada revisi profil sebelum penambahan galeri, suite Laravel/PostgreSQL lulus 35 tes dengan 942 asersi. Setelah penambahan pemeriksaan preferensi mode kerja, uji profil terfokus lulus dengan 56 asersi.

### Hasil revisi ruang pengelola, beranda dan Studio AI

Dalam pengujian pengiriman notifikasi, dua akun sintetis mengirim dan menerima permintaan pertemanan. Chromium memeriksa bahwa Kristal, Denyut dan Mekar masing-masing menghasilkan rangkaian tiga nada sesuai pilihan yang tersimpan. Pemeriksaan ulang daftar tidak memutar peristiwa lama. Ketika suara dimatikan, pemberitahuan visual tetap muncul. [Uji pengiriman dan nada](../tests/browser/notification-delivery.cjs)

| Pemeriksaan | Hasil yang diamati |
|---|---|
| Akses pengelola | Akun lokal yang diminta masuk ke `/admin` dan dapat membuka ruang anggota. Anggota biasa mendapat HTTP 403 pada konsol dan API pengelola. |
| Laravel dan PostgreSQL | Seluruh 34 tes lulus dengan 890 asersi dalam 1 menit 44,734 detik pada PHP 8.5.12 dan PostgreSQL 18. Rangkaian ini mencakup RLS, gambar, CMS, keenam jenis data pengelola, formulir kampus serta penolakan login keanggotaan nonaktif sebelum sesi dibuat. Validasi dan audit dependensi terkunci Composer juga lulus. |
| Operasi pengelola | Chromium menguji draf CMS, unggah gambar, terbit, batal tarik, tarik, hapus, perancang isian, entri dan portofolio. Pada lebar 390, 900 dan 1440 piksel, tidak ditemukan luapan horizontal. [Uji ruang pengelola](../tests/browser/admin.cjs) |
| Aksesibilitas | Audit aplikasi mencakup 150 keadaan dengan nol pelanggaran terkonfirmasi dan luapan maksimum 0 piksel. Audit tambahan pada lima rute serta empat dialog pengelola mencakup 18 keadaan, pada ponsel terang dan desktop gelap, dengan nol pelanggaran terkonfirmasi. Penilaian kontras pada permukaan bergradasi juga membutuhkan pemeriksaan manual. [Audit aplikasi](../tests/browser/accessibility.cjs) · [Audit ruang pengelola](../tests/browser/admin-accessibility.cjs) |
| Publikasi CMS | Admin mengunggah gambar, menerbitkan kartu Studio AI, mengubah judul dan menarik kartu. Akun anggota menerima judul serta gambar dari API kampus. Alamat gambar menghasilkan 404 setelah penarikan. Perender halaman publik, masuk dan daftar diuji dengan jawaban CMS simulasi pada 390 dan 1440 piksel agar isi situs pilot terjaga. [Uji sinkronisasi CMS](../tests/browser/campus-content.cjs) |
| Layanan buatan kampus | Dari ponsel, anggota membuka layanan terbit, membuat dan menyunting catatan, mengosongkan isian opsional, lalu menghapus catatan. Akun lain melihat daftar catatan sendiri. Setelah pengelola menarik layanan, akses anggota menghasilkan 404. [Uji tiga akun](../tests/browser/campus-features.cjs) |
| Studio AI | Pada tujuh lebar antara 320 dan 1440 piksel, kolom berada di atas tombol selebar kolom. Tinggi terukur untuk teks pendek, sedang dan panjang adalah 68, sekitar 102 dan 136 piksel. [Ponsel](previews/studio-ai-mobile.png) · [Desktop](previews/studio-ai-desktop.png) |
| Kestabilan beranda | Pada 12 lebar layar, 19 rute lulus 228 pemeriksaan responsif. Pada sampel 0, 1, 3 dan 4 proyek, 84 pasangan posisi kerangka dan konten memiliki selisih maksimum 0,03 piksel. |
| Staging lokal | Setelah migrasi hingga `000019`, 62 aset HTTP cocok dengan berkas sumber. HTML pengenalan dari Laravel Rust lokal dan Nginx staging sama persis (11.840 bita). CMS publik merespons 200 dan pengunjung `/admin` diarahkan ke halaman masuk. Unggahan foto 4 MiB berhasil, sedangkan 4 MiB ditambah satu bita mendapat 422. Enam pembacaan foto bersesi berhasil dan URL lama mendapat 404 setelah foto dihapus. |

### Pengujian alur produk selama pengembangan

Kedua replika PHP-FPM diuji satu per satu melalui Nginx. Masing-masing merespons `/api/ready` dengan status siap dan cocok dengan seluruh 202 berkas aplikasi yang diperiksa. Kedua replika juga memanggil layanan Rust terautentikasi dan memperoleh skor 100 untuk kandidat sintetis dengan keahlian yang sesuai. Pengujian ini menggunakan identitas staging tersendiri.

Tabel ini merangkum pengujian alur produk selama pengembangan. Jumlah layar, pengukuran tata letak, dan hasil untuk desain saat ini tercatat dalam [revisi responsif per perangkat](#revisi-responsif-per-perangkat).

| Pemeriksaan | Hasil pengujian |
|---|---|
| Autentikasi HTTP | Dua sesi terpisah memperoleh cookie CSRF, masuk, membaca profil dan dashboard, lalu keluar. Setelah keluar, API merespons 401. |
| Masuk dan daftar dengan Google | Kedua tombol menerima HTTP 200 dari Laravel dan membuka layar masuk `accounts.google.com` di Chrome. Permintaan otorisasi memuat alamat callback lokal yang terdaftar, memakai kode otorisasi, serta memiliki nilai `state` berbeda di dua sesi. Persetujuan dengan identitas pribadi dan pertukaran kode dari Google masih menunggu uji pemilik akun. |
| Surel melalui SMTP | Chromium mendaftarkan akun sintetis melalui port 8765 (HTTP 201), membuka tautan bertanda tangan dari Mailpit, lalu mengakses profil terverifikasi. Pesan kedua berisi tautan pemulihan. Pengguna berhasil mengganti sandi dan masuk kembali. Pengiriman berlangsung melalui SMTP lokal pada port 1025. |
| Halaman publik | Landing, masuk, daftar, lupa sandi, atur ulang sandi, privasi, ketentuan, pedoman dan bantuan diuji di 320, 360, 390, 660, 768, 1024, 1280 dan 1440 px. Tidak ditemukan overflow horizontal atau galat JavaScript pada pemeriksaan itu. |
| Dashboard dan ruang proyek | Sembilan rute diuji pada delapan lebar layar. Dua akun menerbitkan proyek, mengirim dan menerima lamaran, membuat tugas, mengubah status, mengirim komentar, menutup proyek, dan melihat kontribusi pada portofolio akun anggota. |
| Teman dan moderasi | Dua akun menemukan profil, mengirim dan menerima koneksi. Laporan mendapat nomor kasus. Blokir dan buka blokir diperiksa lewat antarmuka. |
| AI | Akun uji di Chromium mengirim pertanyaan sintetis ke Dattio melalui Laravel dan menerima HTTP 200 dengan jawaban berisi 165 karakter. Dari proyek yang sama, tujuan yang disetujui pengguna menghasilkan empat usulan tugas dan token konfirmasi. Skenario kegagalan penyedia, penolakan akses, serta penyimpanan pilihan diuji terpisah. |
| Bunyi notifikasi | Chromium menyelesaikan pemutaran nada pratinjau dan nada ketika pemeriksaan notifikasi menerima satu peristiwa baru yang disimulasikan. Pemeriksaan ini memakai Web Audio, tanpa menilai volume pengeras suara perangkat fisik. |
| Penutupan akun | Dua tes PostgreSQL dengan 44 asersi menguji konfirmasi melalui surel, kedaluwarsa kode, pencabutan akses, pemisahan akun, dan keputusan operator. |
| Tampilan | Mode cerah dan gelap, mode sistem, rentang kaca, perubahan langsung, penyimpanan dan pembatalan tersedia. Setelah mode gelap dan pengurangan gerak disimpan, mengosongkan localStorage dan memuat ulang memulihkan preferensi dari PostgreSQL. Escape membatalkan pratinjau berikutnya. |
| Font | Plus Jakarta Sans WOFF2 disajikan dari origin aplikasi. Browser memuat font pada login, dashboard dan panel pengaturan. Lisensi ada di `server/public/assets/fonts/`. |
| Aksesibilitas | Pemindaian axe untuk aturan WCAG 2 A/AA, 2.1 AA dan 2.2 AA pada login terang, dashboard terang dan gelap, serta dialog tampilan mobile menghasilkan nol pelanggaran otomatis. Navigasi keyboard, fokus sesudah Escape, validasi form, dan zoom 200% pada lima halaman publik diperiksa terpisah. |

Seluruh gambar di [previews](previews/) merupakan tangkapan aplikasi yang dirender peramban. Identitas dan aktivitas pada dasbor berasal dari data uji PostgreSQL. Visual mahasiswa memasang karya cetak dibuat khusus untuk Kolabriva menggunakan ImageGen. [Visual studio](../server/public/assets/media/campus-workshop.webp)

### Revisi responsif per perangkat

#### Foto profil, nada, dan organisasi kode

Suite PostgreSQL/Laravel yang mencakup foto dan nada lulus dalam satu pemanggilan dengan 28 tes dan 595 asersi. Tes memeriksa format JPEG, PNG, dan WebP, orientasi EXIF, pelindungan foto lama saat input ditolak, pembatasan akses antarprofil, serta pemulihan pengaturan suara dari data akun versi sebelumnya. [Tes foto dan preferensi](../server/tests/Feature/ProfileMediaTest.php)

Staging dengan dua replika PHP-FPM menerima unggahan tepat 4 MiB melalui Nginx. Unggahan berlebih satu bita menghasilkan HTTP 422. Enam pembacaan bersesi berhasil dan alamat sebelumnya menghasilkan HTTP 404 setelah pemilik menghapus foto.

Dasbor juga diuji dengan 0, 1, 3, dan 4 proyek pada lebar 390, 900, dan 1440 piksel. Tujuh bagian diukur sebelum dan sesudah pemuatan pada tiap kombinasi. Dari 84 perbandingan, selisih terbesar 0,03 piksel pada desktop. Posisi bagian pada ponsel dan tablet tetap sama. Pengujian mencakup judul panjang dan riwayat aktivitas kosong.

- Dua akun sintetis di Chromium memeriksa pembatalan pratinjau, pilihan format, unggah, penggantian, dan penghapusan. Foto berukuran 384 × 384 piksel muncul di header dan dapat dibaca oleh akun kampus yang berhak. URL lama memberikan HTTP 404 setelah penggantian dan penghapusan. Saat penyimpanan disimulasikan gagal dengan HTTP 503, pengguna dapat mencoba lagi melalui keyboard dengan pratinjau yang sama. [Uji dua sesi](../tests/browser/profile-photo.cjs) · [Tampilan editor](previews/foto-profil-mobile.png)
- Setelah memuat ulang aplikasi, satu akun mengirim permintaan koneksi ke akun lain. Peramban penerima memutar satu rangkaian nada Mekar dengan tiga frekuensi terukur, yaitu 523, 659, dan 784 Hz. Permintaan berikutnya tetap muncul ketika suara dimatikan. Firefox dan Chromium memutar motif Web Audio, sedangkan WebKit di Windows berhasil memulai pemutaran WAV lokal. Pengujian memeriksa keluaran mesin audio peramban. Volume pengeras suara fisik belum diukur. [Uji nada](../tests/browser/notification-sound.cjs) · [Panel suara](previews/nada-notifikasi-mobile.png)
- Firefox dan WebKit juga memeriksa formulir publik, urutan fokus, pembatalan preferensi, serta tiga tata letak. Pada alur ruang kerja, pemeriksaan mencakup draf percakapan AI saat berpindah percakapan, filter aktif setelah pencarian, dan keadaan kosong notifikasi. [Uji lintas mesin peramban](../tests/browser/public-engines.cjs)
- Setelah migrasi di staging lokal, semua 19 tabel yang dilindungi RLS juga memaksa RLS dan dimiliki peran migrator. Peran runtime tidak memiliki hak superuser atau BYPASSRLS. Tabel foto menerapkan kebijakan baca profil dan kebijakan tulis pemilik. [Migrasi foto](../server/database/migrations/2026_12_11_000016_create_profile_avatars.php)

#### Tata letak dan interaksi responsif

Suite Laravel di basis data pengujian PostgreSQL lulus dengan 23 tes dan 504 asersi. Pengujian pencarian mencakup kecocokan judul, keterampilan, dan label kategori serta pembatasan hasil sesuai akun peminta.

Chromium meluluskan 228 pemeriksaan pada 19 rute dan 12 lebar layar, termasuk 699/700 dan 1099/1100 piksel di batas perubahan navigasi. Pada lebar 390, 900, dan 1440 piksel, navigasi yang terlihat masing-masing adalah dok bawah, rel ikon selebar 76 piksel, dan bilah samping berlabel selebar 186 piksel. Bilah atas tetap di y = 0 setelah halaman berisi data digulir sejauh 480, 480, dan 421 piksel. [Pratinjau dan alur](../README.md#memeriksa-hasil)

Pada pemeriksaan sebelum penambahan ruang pengelola, audit axe pada 20 rute meliputi 138 keadaan, termasuk 18 dengan kontrol bilah atas terbuka. Audit mencatat nol pelanggaran otomatis dan luapan horizontal maksimum 0 piksel. Pada 108 keadaan, axe memerlukan penilaian terpisah untuk kontras sebagian elemen. Pengukuran sampel teks pada latar kaca dan gambar tercantum di bawah. [Audit aksesibilitas](../tests/browser/accessibility.cjs)

Untuk akun uji, tujuh bagian dasbor diukur sebelum dan sesudah respons data pada ketiga lebar tersebut. Selisih posisi vertikal pada seluruh 21 pasangan adalah 0 piksel. Tiga pintasan AI menghasilkan draf yang berbeda dan dapat disunting sebelum dikirim. [Uji geometri](../tests/browser/dashboard-geometry.cjs)

Chromium membuka hasil pencarian asli dari akun uji, membuka dialog profil ponsel dan memeriksa bahwa dua kelompok isian proyek berada berdampingan pada desktop. Kotak pencarian menerima fokus langsung di bilah atas dan dapat ditutup dengan Escape. [Pencarian desktop](previews/pencarian-desktop.png) · [Dialog ponsel](previews/menu-profil-mobile.png)

Pada halaman pengenalan, 174 sampel di enam lebar layar memberikan rasio kontras terendah 4,55:1. Pada halaman masuk, 208 sampel dari dua tema serta nilai ekstrem pengaturan kaca memberikan rasio terendah 5,26:1 untuk judul dan 6,65:1 untuk teks kecil. Untuk daftar hasil pencarian, pengukuran piksel dilakukan dengan intensitas kaca 100%, transparansi 90%, dan blur 0. Delapan sampel teks status, judul kelompok, detail hasil, serta tautan daftar lengkap menghasilkan rasio terendah 5,56:1. Angka tersebut berlaku pada teks dan latar yang diukur.

Staging lokal menyajikan 36 aset yang cocok dengan sumber. HTML beranda Rust sepanjang 11.655 bita cocok dengan templat. Dua replika PHP melayani 18 pembacaan yang menampilkan identitas sesuai sesi. Sembilan tangkapan halaman pengenalan, masuk, dan daftar berasal dari staging pada tiga lebar layar.

### Riwayat verifikasi rancangan satu kolom

- Pada dasbor berisi data uji, posisi vertikal salam, agenda, fokus, jelajah, proyek terbaru, dan aktivitas sama sebelum dan sesudah respons API diterima. Selisih terukur 0 piksel pada keenam bagian di layar 390 dan 1440 piksel. [Uji geometri](../tests/browser/dashboard-geometry.cjs)
- Playwright memeriksa 19 rute pada tujuh lebar layar dari 320 sampai 1440 piksel, termasuk urutan Tab formulir, tombol tampilkan sandi, perpindahan fokus pada agenda, serta draf AI dan komentar saat permintaan berlangsung. [Uji antarmuka](../tests/browser/smoke.cjs)
- Audit axe mencakup 80 keadaan halaman dan 32 kombinasi tampilan kaca. Hasilnya nol pelanggaran otomatis yang terkonfirmasi maupun luapan horizontal. Pada foto dan lapisan kaca, sebagian pemeriksaan kontras memerlukan pengukuran tersendiri. [Audit aksesibilitas](../tests/browser/accessibility.cjs)
- Di halaman pengenalan, 138 sampel dari dua tema pada enam lebar layar menghasilkan rasio kontras terendah 4,83:1. Pada halaman masuk, 224 sampel menghasilkan rasio terendah 5,11:1. Nilai terendah untuk teks kecil adalah 6,44:1.
- Pengukuran tambahan pada 390 dan 1440 piksel menemukan judul dan kontrol pertama tetap pada posisinya di Jelajahi, Proyek Saya, Teman Kampus, Notifikasi, Pengaturan, dan Studio AI. Pada akun uji yang sama, posisi setelah ringkasan proyek berubah 5 dan 2 piksel. Posisi kartu setelah profil portofolio berubah 16 dan 2 piksel.
- Tombol Terapkan tetap berada di dalam area pandang saat isi dialog digulir pada ukuran 320 × 568, 844 × 390, dan 1440 × 900. Setelah Batal, fokus kembali ke pembuka dialog. Halaman 404 pada ketiga ukuran menyediakan tautan kembali ke beranda.
- Pada staging lokal, isi 29 aset yang diterima melalui Nginx cocok dengan berkas sumber. Halaman pengenalan yang disajikan Rust berukuran 10.595 bita dan cocok dengan sumber templat. Endpoint kesiapan Laragon dan staging merespons HTTP 200.
- Pada ponsel 390 × 844 piksel, sampel diambil dari kartu fokus, judul agenda, serta judul dan label kartu pratinjau setelah gambar selesai didekode. Pengujian memakai dua tema dengan transparansi 90%, intensitas 100%, saturasi 180%, serta pasangan blur/kecerahan 0 px/70% dan 40 px/130%. Rasio terendah untuk judul fokus adalah 5,38:1. Label kecil pratinjau mencapai minimum 6,21:1. Hasil ini berlaku untuk huruf serta bidang yang diukur.
- Saat pembacaan pengaturan akun ditahan, dialog tetap langsung terbuka. Uji Chromium memilih tema gelap sebelum respons diterima, menekan Terapkan, lalu memeriksa bahwa nilai lain dari akun tersimpan utuh. Escape memulihkan nilai yang telah disimpan dan mengembalikan fokus ke pembuka dialog. [Uji sinkronisasi pengaturan](../tests/browser/preferences.cjs)

### Hasil pada rancangan antarmuka sebelumnya

- Chrome memeriksa urutan judul dan area navigasi dasbor pada 390 dan 1440 piksel. Ketika respons API ditahan, kesembilan rute ruang kerja menampilkan kerangka sesuai halaman. Contoh keadaan ini tersedia pada [ponsel](previews/dashboard-loading-mobile.png) dan [desktop](previews/dashboard-loading-desktop.png).
- Suite Playwright memeriksa 19 rute pada lebar 320, 360, 390, 768, 1024, 1280, dan 1440 piksel. Pemeriksaan mencakup kesamaan urutan kontrol masuk, ruang kerja, detail proyek, Studio AI, serta pemulihan fokus setelah validasi formulir. Saat respons simpan ditahan, pengiriman ganda dan penutupan dialog dapat dicegah. [Pengujian interaksi](../tests/browser/interactions.cjs)
- Audit axe memeriksa 20 halaman pada dua tema dan dua lebar layar, sebanyak 80 keadaan. Audit selesai tanpa pelanggaran yang terkonfirmasi secara otomatis atau luapan horizontal. Matriks terpisah menguji 32 keadaan panel kaca dan dasbor. Pada latar foto dan kaca, axe menandai sebagian pemeriksaan kontras untuk penilaian manual. [Pengujian aksesibilitas](../tests/browser/accessibility.cjs)
- Pada layar 390 × 844, warna teks kartu pratinjau diukur terhadap piksel latar yang dirender di bawah huruf. Pengukuran memakai kedua tema, transparansi 90%, intensitas 100%, saturasi 180%, serta pasangan blur/kecerahan 0 px/70% dan 40 px/130%. Setelah bidang baca diperkuat, rasio terendah dari sampel label kecil adalah 6,52:1 dan dari judul pratinjau 12,75:1. Hasil ini berlaku untuk elemen, foto, dan nilai yang diukur.
- Pada formulir masuk, 224 sampel teks dan kondisi pada lebar 390 dan 1440 piksel memiliki rasio terendah 4,82:1. Sampel mencakup teks pengantar dan label yang tampak di layar pada kedua tema dan beberapa nilai ekstrem kaca. Ikon dan teks contoh di dalam isian berada di luar pengukuran ini.

## Pemeriksaan kode dan pembatasan akses

- Pada PostgreSQL 18, seluruh 23 pengujian Laravel lulus dengan 498 asersi. Cakupannya meliputi proyek, usulan tugas AI, penutupan akun, koreksi kontribusi, serta pencabutan tautan portofolio. Pengujian Google mencakup penautan identitas, penolakan akun nonaktif, konfirmasi surel untuk alamat eksternal, dan pemisahan kuota dua sesi dari satu IP. Uji SMTP memeriksa pemulihan pengiriman dan enkripsi antrean. Uji penggunaan ulang koneksi memeriksa pembatalan transaksi dan pemisahan pengguna pada satu koneksi fisik.
- PostgreSQL 18.1 melaporkan 18 dari 18 tabel dengan data institusi mengaktifkan dan memaksa RLS. Terdapat 64 kebijakan. Seluruh 27 tabel dimiliki oleh role migrasi yang terpisah dari role aplikasi.
- Role aplikasi tidak memiliki hak superuser, BYPASSRLS, pembuatan basis data, pembuatan role, ataupun pembuatan objek di skema publik. Akses katalog institusi terbatas pada pembacaan. Tabel identitas, pemulihan sandi, sesi, cache, dan antrean memiliki hak tersendiri sesuai kebutuhan Laravel.
- Dua pengujian unit pencocokan Laravel Rust lulus. Pemeriksaan format Rust dan Clippy dengan `-D warnings` lulus. Manifest Composer valid dan audit dependensi PHP terkunci tidak melaporkan advisori.
- `actionlint` memeriksa alur GitHub Actions untuk CI dan deployment. Pada staging lokal, delapan kontainer berjalan dengan dua replika PHP-FPM. Nginx menyajikan halaman publik Laravel Rust, halaman masuk, font lokal, dan endpoint kesiapan. Konten landing yang disajikan cocok dengan sumber HTML yang digabungkan. API pengguna tanpa sesi mengembalikan HTTP 401.
- Arsip logis staging berhasil dipulihkan dengan `pg_restore --exit-on-error` ke basis data terpisah dalam klaster PostgreSQL 18.7 yang sama. Jumlahnya cocok untuk 100 akun sintetis, 4 proyek, 12 tugas, dan 11 migrasi. Pemulihan logis ini memakai peran yang sudah tersedia di klaster.
- Pada Laragon, cadangan fisik yang dienkripsi dengan DPAPI dipulihkan dan dijalankan di port terpisah. Hasilnya cocok dengan sumber untuk 104 pengguna, 2 institusi, 11 migrasi, serta data proyek dan portofolio yang dapat diakses akun uji. [Lokasi dan cara kerja cadangan](../README.md#pengembangan-di-laragon)

## Pengukuran beban

| Layanan yang diukur | Hasil |
|---|---|
| Landing dan health Laravel Rust di loopback | k6 mencapai 100 VU, 10.666 respons HTTP, nol kegagalan, 88,5 permintaan/detik, p95 62,36 ms. Skenario ini membaca HTML dan health tanpa memuat berkas gambar seperti browser. |
| API terautentikasi, server CLI satu proses pada Windows | Profil k6 mencapai 97 VU dan berhenti setelah timeout login. Dari 517 permintaan, 6 gagal. p95 lima endpoint dashboard mencapai 49,73 detik. Lingkungan ini gagal memenuhi target 1,5 detik dan tidak cocok untuk pengujian kapasitas deployment. |
| API terautentikasi, dua replika PHP-FPM di balik Nginx, koneksi PostgreSQL baru per permintaan | k6 mencapai 100 VU. Seluruh 7.340 permintaan mendapat respons yang berhasil dan 7.240 pemeriksaan lulus. Laju rata-rata 17,60 permintaan/detik. Untuk lima endpoint dasbor, median 2,39 detik, p95 5,71 detik, dan p99 8,03 detik. Target p95 1,5 detik terlewati. |
| API yang sama, dengan koneksi PostgreSQL dipakai ulang per proses PHP-FPM | k6 mencapai 100 VU. Dari 9.895 permintaan, nol gagal dan 9.795 pemeriksaan lulus. Laju rata-rata 24,13 permintaan/detik. Median 1,43 detik, p95 3,26 detik, dan p99 4,50 detik. Pada pengujian terpisah dengan tiga akun bergantian, seluruh 18 respons menampilkan identitas yang sesuai. |
| Dua replika PHP-FPM dengan koneksi PostgreSQL dipakai ulang dan cache konfigurasi serta rute privat pada tiap replika | Pada 100 VU, seluruh 15.400 permintaan berhasil dan 15.300 pemeriksaan lulus. Laju rata-rata 37,70 permintaan/detik. Median 454 milidetik, p95 1,76 detik, dan p99 2,45 detik. |
| Dua replika PHP-FPM dengan delapan proses per replika, koneksi dipakai ulang, serta cache konfigurasi dan rute | Seratus akun uji menghasilkan 16.315 permintaan HTTP, nol kegagalan dan 16.215 pemeriksaan berhasil. Laju rata-rata 39,89 permintaan/detik. Untuk gabungan lima endpoint, median 391,28 milidetik, p95 1,46 detik, dan p99 2,01 detik. Pada fase 100 pengguna aktif, 5.494 pembacaan memiliki p95 1,46 detik. Jika dilihat secara terpisah, p95 daftar proyek sebesar 1,57 detik dan direktori mahasiswa 1,52 detik. [Ringkasan k6](validation/load/04-fpm-8-workers.json) |

Ringkasan k6 per konfigurasi menyimpan jumlah permintaan, pemeriksaan respons, dan distribusi waktu respons. [Data pengukuran](validation/load/)

Pada PHP CLI 8.5.12 Windows di mesin pengembangan, OPcache CLI aktif pernah menghasilkan galat 500 di inisialisasi `Randomizer` setelah permintaan berulang. Menjalankan server pengembangan dengan `-d opcache.enable_cli=0` memulihkan login dan pembacaan API lintas sesi. Konfigurasi ini khusus server bawaan PHP saat pengembangan.

## Pengujian yang memerlukan pihak luar

Klien Google milik proyek telah diuji hingga layar masuk Google. Pemilik akun dapat menyelesaikan persetujuan dari halaman daftar untuk menguji alur kembali ke Kolabriva. Pengiriman ke alamat surel publik memerlukan identitas pengirim dan akun penyedia. Jalur SMTP lokal hingga pembukaan tautan telah diuji melalui Mailpit. Dattio telah diuji melalui endpoint yang sesuai dengan penerbitan kunci dan model `deepseek-v4-flash`. Integrasi memakai HTTPS dengan validasi sertifikat. Pengujian CDN publik, pemulihan lintas host, Safari pada perangkat fisik, pembaca layar, dan penerimaan mahasiswa pilot masih terbuka.

Prosedur uji ulang ada di [README](../README.md), [deployment](DEPLOYMENT.md), [checklist QA](QA-CHECKLIST.md), dan [skenario penggunaan](USE-CASES.md).
