# Cakupan MVP Kolabriva

Pemetaan per 11 Desember 2026 mengikuti FR-001 hingga FR-027 pada spesifikasi induk. “Browser” merujuk pada Chromium yang memakai akun sintetis dan PostgreSQL lokal. Checkout kode, pengujian lokal, dan uji layanan pihak ketiga memiliki bukti yang berbeda. [Spesifikasi induk](KOLABRIVA-PRODUCT-MASTER-SPECIFICATION.md) · [Hasil QA](QA-RESULTS.md)

## Akun dan profil

| FR | Kebutuhan dan jalur implementasi | Bukti atau pekerjaan tersisa |
|---|---|---|
| FR-001 | Daftar melalui email dan sandi, `POST /register` | Tes fitur membuat akun dengan undangan dan persetujuan. Browser memeriksa isian undangan dan persetujuan. |
| FR-002 | Sesi masuk dan keluar, `POST /login` dan `POST /logout` | Dua sesi HTTP dapat masuk dan membaca profil. Setelah logout API mengembalikan 401. Pengiriman cookie melalui HTTPS publik perlu diuji pada origin deployment. |
| FR-003 | Verifikasi email, tautan bertanda tangan `/email/verify/{id}/{hash}` dan pengiriman ulang | Akun sintetis mendaftar dan menerima surat melalui SMTP lokal. Tautan dari Mailpit dibuka pada sesi pendaftaran dan akun dapat mengakses API terproteksi. Alur reset sandi dengan surat kedua juga berhasil. Pengiriman ulang, kedaluwarsa tautan, dan penerimaan melalui penyedia surat publik masih perlu diuji pada deployment tujuan. |
| FR-004 | Google, `POST /auth/google/start` dan callback `/auth/google/callback` | Simulasi Socialite memeriksa identitas dan undangan. Dengan klien Google milik proyek, tombol masuk dan daftar membuka layar resmi Google dan mengirim alamat callback Laragon yang terdaftar. Persetujuan dan callback dengan identitas pribadi masih menunggu uji pemilik akun. |
| FR-005 | Ubah profil dan keahlian melalui `PATCH /api/profile`. Pilih atau hapus foto sendiri melalui `/api/profile/avatar` di menu akun atau formulir profil. | Panduan menyimpan keahlian serta jam tersedia. Uji foto mencakup pratinjau, pembatalan, penyeragaman format, pergantian dan penghapusan. |
| FR-006 | Visibilitas profil, pilihan privat atau kampus di panduan profil | Uji PostgreSQL dengan role runtime menyembunyikan profil privat pengguna lain dan profil tenant lain. |

Implementasi autentikasi, pengaturan profil dan pengujian tersimpan di [rute web](../server/routes/web.php), [panduan profil](../server/public/assets/workspace/profile.js), [tes alur kolaborasi](../server/tests/Feature/CollaborationFlowTest.php), dan [tes isolasi PostgreSQL](../server/tests/Feature/PostgresRlsIsolationTest.php).

## Penemuan proyek, orang, dan pembentukan tim

| FR | Kebutuhan dan jalur implementasi | Bukti atau pekerjaan tersisa |
|---|---|---|
| FR-007 | Buat atau terbitkan proyek dari formulir, `POST /api/projects`, `/api/project-drafts` dan `/api/projects/{id}/publish` | Pemilik menerbitkan proyek lewat peramban. Akun kedua berhasil membuka detail. Tes fitur memeriksa penyimpanan dan penyuntingan draf privat sebelum terbit. |
| FR-008 | Baca daftar dan detail proyek yang diizinkan, `GET /api/projects` dan `/api/projects/{id}` | Browser menguji detail proyek terbuka dan ruang anggota. Uji kebijakan memeriksa kepemilikan serta batas tenant. Matriks baca negatif untuk setiap relasi detail masih perlu dilengkapi. |
| FR-009 | Cari, filter, urutkan dan paginasi melalui `/app/explore` | Tes fitur menggabungkan skill, cara kerja, status dan urutan judul. Layout filter diperiksa saat panel terbuka pada 320 px. Seluruh kombinasi filter dan batas halaman masih perlu diuji dengan dataset yang lebih besar. |
| FR-010 | Ajukan diri, `POST /api/projects/{id}/apply` | Browser akun calon anggota mengirim lamaran dan pemilik menerima permintaan. Tes fitur memeriksa status `pending`. |
| FR-011 | Keputusan pemilik, `POST /api/applications/{id}/accept` atau `/decline` | Penerimaan diuji lewat browser dan tes fitur. Penolakan serta notifikasi hasilnya diuji pada API. |
| FR-012 | Undang anggota, pencarian kandidat dan `POST /api/projects/{id}/invite` | Tes fitur memilih kandidat, mengirim undangan dari akun pemilik dan beralih ke akun penerima. |
| FR-013 | Tanggapi undangan, `POST /api/projects/{id}/accept-invitation` atau `/decline-invitation` | Tes fitur menguji penerimaan, penolakan dan perubahan daftar menunggu. Tes RLS mencegah calon anggota menaikkan perannya sendiri. Persaingan dua penerima untuk satu slot terakhir perlu uji konkurensi terpisah. |
| FR-014 | Cari teman atau skill melalui `/app/people` dan `GET /api/people` | Dua akun browser menemukan profil dari pencarian nama. Tes fitur menemukan skill Fotografi dan memeriksa profil yang diblokir tidak muncul di direktori. |
| FR-015 | Kirim serta terima koneksi melalui `/api/people/{id}/connect` dan `/api/connections/{id}/accept` | Dua akun menyelesaikan permintaan pertemanan lewat browser. Alur blokir, buka blokir, dan laporan juga diperiksa. |

Parameter filter, aturan keanggotaan dan keputusan proyek dapat ditelusuri di [rute API](../server/routes/api.php), [pengelolaan proyek](../server/app/Http/Controllers/Api/ProjectController.php), [keputusan proyek](../server/app/Http/Controllers/Api/ProjectDecisionController.php), dan [direktori teman](../server/app/Http/Controllers/Api/PeopleController.php).

## Ruang proyek, bukti kontribusi, notifikasi, dan AI

| FR | Kebutuhan dan jalur implementasi | Bukti atau pekerjaan tersisa |
|---|---|---|
| FR-016 | Papan tugas, `POST /api/projects/{id}/tasks` dan `PATCH /api/tasks/{id}` | Peramban menambahkan tugas dan mengubah statusnya menjadi selesai. Dattio mengembalikan empat usulan nyata dan token konfirmasi bertanda tangan pada uji UC-07. Tes fitur memeriksa konversi usulan yang dipilih pemilik menjadi tugas. |
| FR-017 | Komentar anggota, `POST /api/projects/{id}/comments` | Anggota mengirim komentar melalui peramban dan pemilik melihatnya pada ruang proyek yang sama. Tes fitur memeriksa penguncian komentar setelah penutupan. |
| FR-018 | Anggota menyerahkan hasil dan pemilik meninjau revisi atau mengonfirmasi penyelesaian, `POST /api/projects/{id}/stage` dan `/complete` | Tes fitur memeriksa pengiriman bukti HTTPS dan permintaan revisi. API mengembalikan 409 saat ada tugas terbuka. Setelah seluruh tugas selesai, pemilik berhasil menutup proyek lewat peramban. |
| FR-019 | Catat kontribusi anggota aktif saat penyelesaian | Tes API memeriksa jumlah rekam, status `verified`, peran, periode, pihak yang mengonfirmasi, dan bukti. Anggota dapat melihat rekam proyek melalui portofolio. |
| FR-020 | Kelola karya, visibilitas, tautan per karya, dan permintaan koreksi dari `/app/portfolio` | Peramban menambah karya mandiri. Tes PostgreSQL memeriksa akses privat, kampus, dan koneksi yang sudah diterima, berikut pembatasan data, rotasi, dan pencabutan tautan publik. Pemilik dapat memantau pengajuan koreksi melalui Laporan saya. Moderator mencatat keputusan dengan tetap menyimpan rekam terverifikasi asli. |
| FR-021 | Pusat notifikasi, `GET /api/notifications`, aksi baca dan polling ketika aplikasi terbuka | Browser pemilik menerima notifikasi lamaran. Tes API memeriksa notifikasi koneksi, keputusan proyek dan moderasi. Pengiriman ketika browser ditutup berada pada rencana Web Push FR-033. |
| FR-022 | Pilih Kristal, Denyut, atau Mekar, dengarkan contoh, atur volume, dan aktifkan bunyi di panel Tampilan & suara. | Pengaturan suara berlaku pada akun. Uji perangkat fisik diperlukan untuk menilai volume pengeras suara dan perilaku mode senyap. |
| FR-023 | Copilot, `POST /api/ai/chat` dan riwayat percakapan privat | Akun uji mengirim pesan melalui aplikasi dan menerima jawaban Dattio dengan HTTP 200. Tes simulasi mencakup kegagalan penyedia. Peramban memeriksa respons 503, riwayat tersimpan, dan penghapusan percakapan. |
| FR-024 | Pemeringkatan kandidat, `/api/projects/{id}/candidates` dan endpoint internal Rust `/v1/match` | Tes fitur memeriksa urutan kandidat dan tes unit PHP memeriksa pemeringkatan cadangan. Modul Rust memiliki pengujian normalisasi skill dan urutan skor seri. Kualitas rekomendasi untuk mahasiswa pilot masih memerlukan evaluasi. |

Implementasi dan pengujiannya tersedia pada [ruang proyek](../server/public/assets/workspace/project-room.js), [layanan AI](../server/app/Services/AIChatService.php), [perencana tugas](../server/app/Services/TaskPlanner.php), [notifikasi](../server/app/Http/Controllers/Api/NotificationController.php), [matching Rust](../matcher/src/matching.rs), dan [tes ranking PHP](../server/tests/Unit/MatchingServiceTest.php).

## Tampilan dan aksesibilitas

| FR | Kebutuhan dan jalur implementasi | Bukti atau pekerjaan tersisa |
|---|---|---|
| FR-025 | Pilih terang, gelap atau ikuti sistem melalui panel Tampilan dan suara | Browser menerapkan mode gelap, memuat kembali preferensi tersimpan dan membatalkan pratinjau berikutnya dengan Escape. Dashboard terang dan gelap memiliki preview. |
| FR-026 | Atur intensitas kaca, transparansi, blur, kecerahan, dan saturasi | Pemeriksaan ekstrem mencakup 32 kombinasi panel, dasbor, tema, ukuran layar, dan nilai kaca. Pratinjau terlihat saat nilai diubah melalui papan ketik. Rasio kontras sampel terhadap piksel latar tercatat di [hasil verifikasi](QA-RESULTS.md). Pemeriksaan pada perangkat fisik dan skenario yang memerlukan penilaian manual masih terbuka. |
| FR-027 | Kurangi gerak lewat preferensi akun dan pengaturan sistem | Browser memulihkan pilihan pengurangan gerak setelah muat ulang dan pemeriksaan UI memakai emulasi reduced motion. Evaluasi kenyamanan gerak dengan pengguna pada perangkat fisik masih terbuka. |

Kontrol visual, penyimpanan, dan pemeriksaan browser tersedia di [preferensi tampilan](../server/public/assets/shared/preferences.js), [controller preferensi](../server/app/Http/Controllers/Api/AppearanceController.php), dan [smoke test Chromium](../tests/browser/smoke.cjs).

FR-028 hingga FR-038 memiliki prioritas NEXT, LATER, atau OPEN pada spesifikasi induk. Fitur tersebut dan keputusan pilot yang membutuhkan pihak kampus tercantum dalam [spesifikasi induk](KOLABRIVA-PRODUCT-MASTER-SPECIFICATION.md). Gerbang operasional dan pengujian yang tersisa tercantum pada [checklist rilis](QA-CHECKLIST.md).

Ruang pengelola pilot tersedia di `/admin`. Cakupannya meliputi CMS, galeri gambar, siklus keanggotaan, data operasional satu institusi, pengaturan tujuh modul bawaan serta layanan baru yang dirancang dari isian bertipe. Onboarding institusi baru, penagihan dan kontrak layanan berada pada fase perluasan. [Skenario penerbitan layanan](USE-CASES.md#dari-draf-menjadi-layanan-kampus) · [Skenario pengelolaan gambar dan modul](USE-CASES.md#mengelola-gambar-kegiatan-dan-ketersediaan-modul)
