# Checklist QA dan rilis Kolabriva

Pemeriksaan lokal terakhir berlangsung pada 11 Desember 2026 menggunakan akun sintetis. Centang menunjukkan langkah yang telah diperiksa pada lingkungan yang disebutkan. Untuk setiap pengujian staging, catat versi aplikasi, konfigurasi, waktu, hasil dan penanggung jawab di laporan rilis. [Hasil verifikasi](QA-RESULTS.md) · [Cakupan FR-001-027](MVP-COVERAGE.md)

## Antarmuka dan aksesibilitas

- [x] Periksa kontur navbar berdasarkan piksel yang dirender pada enam jenis halaman di Chromium, Firefox dan WebKit. Periksa pula bahwa animasi pembuka hanya tampil sekali dalam tab serta mengikuti pengaturan gerak.

- [x] Uji perubahan susunan dan navigasi di kedua sisi batas 700 dan 1100 piksel. Bandingkan posisi kerangka dengan data pada ponsel, tablet, dan desktop.
- [x] Operasikan pencarian di bilah atas menggunakan keyboard. Periksa pilihan proyek dan teman, tutup dialog notifikasi dan profil, lalu pastikan fokus kembali ke tombol pembuka.
- [x] Uji ketiga pintasan Studio AI. Setiap pintasan menyiapkan draf sesuai pilihan dan menunggu pengguna menekan kirim.
- [x] Jalankan pemeriksaan responsif pada 19 rute dan 12 lebar layar serta audit axe pada 150 keadaan. Periksa lima rute dan empat dialog pengelola pada 18 keadaan tambahan. Catat sampel kontras untuk permukaan kaca di laporan QA.
- [x] Ukur kolom pertanyaan dan tombol kirim Studio AI dengan pesan pendek, sedang dan panjang. Periksa batas pertumbuhan dua kali tinggi awal, lalu pemulihan setelah teks dihapus.
- [x] Dari tenant sintetis, uji terbit dan tarik komponen dasbor beserta gambarnya. Buat layanan berisian, kirim catatan sebagai anggota, lalu uji aksesnya dari akun lain sebelum menarik layanan.

- [x] Periksa landing, masuk, daftar, lupa sandi, reset, privasi, ketentuan, pedoman dan bantuan di Chromium pada lebar 320, 360, 390, 660, 768, 1024, 1280 dan 1440 px.
- [x] Periksa sembilan rute ruang kerja pada delapan lebar tersebut, termasuk detail proyek, modal profil dan filter terbuka pada 320 px. Pemeriksaan tidak menemukan halaman yang meluap secara horizontal.
- [x] Setelah penyempurnaan kaca, buka dasbor pada halaman baru di lebar 320, 390, 768, 1024, dan 1440 px pada kedua tema. Seluruh lebar sesuai area layar. Padding kiri dan kanan ponsel seimbang. Pada 390 dan 1440 px, aturan axe untuk kontras warna, nama tombol, dan nama tautan lulus pada kedua tema.
- [x] Periksa tema terang dan gelap, perubahan blur melalui keyboard, aksi Terapkan, pembatalan dengan Escape dan pemulihan preferensi akun dari PostgreSQL setelah mengosongkan penyimpanan lokal.
- [x] Periksa Plus Jakarta Sans, fokus setelah dialog ditutup, validasi formulir, zoom 200% pada lima halaman publik, serta umpan balik ketika formulir publik dikirim saat offline.
- [x] Jalankan pemeriksaan axe pada login terang, dasbor terang dan gelap, serta dialog tampilan mobile. Hasil dan cakupan aturan tercatat di laporan QA.
- [x] Periksa desain terpadu pada 19 rute dan tujuh lebar layar. Uji 80 keadaan dengan axe, lalu periksa 32 keadaan ekstrem kaca. Ukur bidang tekan pemilih periode pada 320, 390, dan 1440 piksel. Hasilnya 118 × 44 piksel pada ketiga lebar tersebut.
- [ ] Lakukan audit manual WCAG 2.2 AA melalui keyboard dan pembaca layar pada seluruh alur. Periksa urutan fokus, pengumuman error, skala teks tinggi, nilai kaca ekstrem dan pengurangan gerak.
- [ ] Periksa transisi splash, pemulihan dari jaringan lambat, dan semua status kosong atau gagal pada Safari/iOS serta Android fisik. Pastikan keyboard virtual, safe area dan navigasi bawah tidak menutupi tindakan utama.

## Akun dan akses

- [x] Dari akun pengelola, buat, baca, sunting dan keluarkan anggota sintetis. Periksa akses setelah dijeda, dikeluarkan, dipulihkan dan diaktifkan kembali.
- [x] Periksa gambar galeri dan salinannya di CMS, akses dari akun anggota, penggantian berkas, konfirmasi penghapusan dan data setelah penghapusan.
- [x] Buat draf CMS dan fitur beserta gambar pada formulir yang sama. Baca hasilnya di **Lihat**, uji **Batal**, ganti dari galeri, terbitkan, lepas gambar, lalu hapus konten atau fitur. Periksa bahwa kegagalan menyimpan gambar juga membatalkan perubahan teks. [Tes kedua formulir](../tests/browser/form-images.cjs)
- [x] Sunting, jeda, hapus dan tambahkan kembali modul bawaan. Periksa menu, halaman anggota, API langsung, data kampus lain dan akses pengelola.

- [x] Periksa registrasi berundangan dan persetujuan. Tes fitur memeriksa notifikasi verifikasi, penolakan API sebelum verifikasi dan tautan verifikasi bertanda tangan.
- [x] Daftarkan akun sintetis pada pratinjau Laragon, buka tautan verifikasi dari kotak masuk SMTP Mailpit, dan periksa akses akun. Minta pengaturan ulang sandi, buka tautan pada surat kedua, simpan sandi baru, dan masuk kembali.
- [x] Periksa penolakan sandi yang terlalu pendek, reset dengan token pengujian, login ulang memakai sandi baru, logout dan respons 401 sesudah logout.
- [x] Periksa callback Google menggunakan provider simulasi dan alur fallback email saat kredensial Google belum dikonfigurasi.
- [x] Uji tombol masuk dan daftar dengan klien Google milik proyek pada dua sesi Chrome. Periksa layar masuk Google, URI callback, serta pemisahan nilai `state` kedua sesi.
- [x] Uji batas delapan permintaan Google per sesi dengan dua sesi pada alamat IP yang sama. Periksa bahwa sesi kedua masih dapat memulai alurnya. Uji penolakan akun nonaktif dan penautan identitas yang bertentangan, serta persyaratan konfirmasi kotak masuk pada alamat eksternal baru.
- [x] Uji penutupan akun dengan PostgreSQL. Dua pengujian dan 44 asersi memeriksa persetujuan, kode email sekali pakai yang terikat pada akun dan sesi, kedaluwarsa, pencabutan sesi, anonimisasi, serta kelangsungan akses pengguna lain.
- [ ] Uji Google dengan identitas sungguhan pada callback deployment. Periksa pembatalan, email belum terverifikasi, percobaan menautkan akun berbeda dan undangan yang tidak sah.
- [ ] Periksa penerimaan email pada kotak masuk eksternal, pengiriman ulang verifikasi, token kedaluwarsa, rotasi sesi pada login, atribut cookie di belakang TLS, serta pembatasan percobaan dari beberapa akun di satu jaringan kampus.

## Proyek, teman dan AI

- [x] Jalankan alur peramban dengan dua akun. Pemilik menerbitkan proyek, mahasiswa melamar, pemilik menerima, tim mengerjakan tugas dan berdiskusi, lalu pemilik menyelesaikan proyek. Anggota melihat rekam kontribusi terverifikasi.
- [x] Periksa draf privat, sunting dan terbitkan proyek, perubahan tahap, pengiriman hasil karya, permintaan revisi, dan pengarsipan melalui tes fitur PostgreSQL. Rekam kontribusi memuat peran, periode, pihak yang mengonfirmasi, dan bukti.
- [x] Periksa melalui tes API bahwa tugas terbuka menghalangi penyelesaian. Periksa keputusan menerima atau menolak pengajuan dan undangan, termasuk status pengguna yang masih menunggu.
- [x] Periksa pencarian nama melalui peramban serta skill melalui API, permintaan teman dan penerimaan, blokir dan buka blokir, pelaporan dan riwayat kasus, serta notifikasi proyek dan koneksi.
- [x] Periksa panduan profil tiga langkah dan penambahan karya mandiri. Tes API memeriksa bahwa karya privat disembunyikan dari profil kampus yang dilihat anggota lain.
- [x] Uji akses karya untuk koneksi yang sudah diterima serta tautan publik per karya. Periksa rotasi, pencabutan, dan batas data yang ditampilkan pada tautan publik. Periksa pengajuan koreksi dan riwayat keputusan moderator.
- [x] Uji Copilot dengan penyedia simulasi, galat penyedia 503 dan isolasi riwayat dua akun. Browser memeriksa bahwa pesan pada percakapan yang gagal tetap dapat dibuka dan percakapan dapat dihapus.
- [x] Kirim pesan dari akun uji ke penyedia Dattio dan terima jawaban dengan HTTP 200. Pengujian UC-07 juga menerima empat usulan tugas dan token konfirmasi yang bertanda tangan.
- [ ] Uji batas waktu, kuota, respons di luar skema, dan konfirmasi draf pilihan di staging. Periksa pemisahan instruksi sistem dan konten yang dikirim anggota.
- [ ] Uji bunyi notifikasi pada perangkat fisik dengan audio aktif dan dimatikan, kedatangan dua notifikasi berurutan, perangkat dalam mode senyap, dan perubahan status baca pada dua sesi.

## PostgreSQL dan otorisasi

- [x] Tes fitur membuka koneksi runtime dan memeriksa `rolsuper = false` serta `rolbypassrls = false`.
- [x] Katalog PostgreSQL pada basis data pengembangan mengonfirmasi kepemilikan role migrasi pada 27 tabel serta RLS aktif dan dipaksa pada ke-18 tabel berlingkup institusi.
- [x] Tes RLS memeriksa profil privat, profil tenant lain, percobaan menambahkan diri sebagai anggota proyek, perubahan peran membership dan upaya mengubah proyek pemilik lain. Tes fitur juga memeriksa isolasi riwayat AI, visibilitas karya dan akses laporan.
- [x] Periksa pemilik, `relrowsecurity`, dan `relforcerowsecurity` pada semua 19 tabel terlindungi sesudah migrasi foto di staging lokal. Periksa hak superuser dan BYPASSRLS peran runtime pada klaster yang sama.
- [ ] Lengkapi matriks akses lintas akun dan tenant untuk semua endpoint, termasuk perubahan ID proyek, pengajuan, tugas, komentar, koneksi, portofolio dan notifikasi. Uji pengiriman field kepemilikan, tenant, peran, status dan verifikasi yang tidak diizinkan.
- [x] Uji penggunaan ulang satu koneksi fisik pada PostgreSQL dan pembatalan transaksi. Periksa bahwa konteks pengguna, institusi, dan tautan berbagi sebelumnya sudah terhapus. Periksa identitas tiga akun secara bergantian pada PHP-FPM.
- [ ] Jalankan skenario paralel untuk permintaan koneksi ganda, lamaran berulang, slot anggota terakhir, dan konfirmasi penyelesaian serentak.

## Infrastruktur dan penerimaan pilot

- [x] Jalankan beban lokal pada halaman publik serta endpoint API dengan akun terpisah. Catat target, lingkungan, jumlah respons gagal dan p95 setiap skenario di [hasil verifikasi](QA-RESULTS.md).
- [x] Jalankan skenario lima pembacaan dasbor pada dua replika PHP-FPM di staging WSL2. Seratus akun aktif memenuhi ambang p95 gabungan di bawah 1,5 detik. Distribusi setiap endpoint dan fase beban penuh tersimpan di [ringkasan pengukuran](validation/load/04-fpm-8-workers.json).
- [ ] Jalankan kembali smoke publik dan profil 100 pengguna terautentikasi pada staging yang menyerupai deployment. Catat throughput, error, p50/p95/p99, antrean PHP-FPM, koneksi dan lock PostgreSQL, Redis, serta queue lag. Setujui kapasitas setelah ambang skenario terpenuhi.
- [ ] Uji rollout dengan beberapa replika, pengalihan trafik saat instance gagal, TLS, CIDR trusted proxy dan limit edge. Periksa cache CDN untuk aset serta header private/no-store pada respons personal.
- [ ] Periksa hasil CI untuk commit rilis yang akan diterapkan. Tinjau lockfile, audit dependensi, pemindaian image dan secret, SBOM serta pengujian keamanan deployment.
- [x] Pulihkan cadangan terenkripsi Laragon ke klaster terpisah dan periksa kesesuaian data melalui akun aplikasi. Pulihkan arsip logis PostgreSQL staging ke basis data terpisah.
- [ ] Uji pemulihan ke waktu tertentu, pemulihan lintas host, pengembalian versi rilis, alarm galat, dan prosedur penanganan insiden pada infrastruktur tujuan.
- [ ] Lakukan UAT bersama perwakilan mahasiswa, organisasi dan UMKM. Catat persetujuan kelembagaan, pengelolaan data dan keputusan pembukaan pilot sesuai cakupan deployment.

Konfigurasi role, skenario load test dan prosedur deployment tersedia pada [arsitektur](ARCHITECTURE.md), [keamanan](SECURITY.md), [panduan deployment](DEPLOYMENT.md), dan [skenario penggunaan](USE-CASES.md).
