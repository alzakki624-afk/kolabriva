# Keamanan akun, data, dan rilis

## Kontrol pada aplikasi

Ruang pengelola mensyaratkan sesi terverifikasi dan keanggotaan aktif dengan peran `site_admin` pada institusi terkait. Peran ini diberikan melalui akses operator. Katalog operasional membatasi kolom yang dapat diubah. Peninjauan laporan, penonaktifan akun dan rekam kontribusi memiliki aturan masing-masing. Definisi layanan menyimpan jenis isian dan pilihan sebagai data. Catatan anggota dan gambar internal mengikuti RLS. Tindakan pengelola tercatat di log audit. [Katalog operasional](../server/app/Domain/Admin/ResourceCatalog.php) · [Penjaga akses konsol](../server/app/Http/Middleware/EnsureSiteAdministrator.php)

- Aplikasi memakai sesi Sanctum dan perlindungan CSRF. API ruang kerja memeriksa sesi, verifikasi alamat surel, serta keanggotaan institusi.
- Pendaftaran dan pengaturan ulang sandi memerlukan sedikitnya 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.
- Percobaan masuk, pendaftaran, pemulihan sandi, pemakaian AI, serta perubahan proyek memiliki batas permintaan. Jalur Google mengizinkan delapan permintaan per sesi per menit, dengan batas gabungan 120 permintaan per alamat IP per menit. Dua mahasiswa yang berbagi Wi-Fi kampus masing-masing memiliki kuota sesi sendiri.
- Jalur Google memeriksa identitas penyedia dan status akun sebelum membuat sesi. Akun Google yang sudah tertaut dikenali melalui pengenal tetap `sub`. Pada pendaftaran dengan alamat yang dikelola penyedia surel lain, pengguna juga membuktikan akses kotak masuk lewat tautan Kolabriva yang berlaku sepuluh menit di sesi pendaftaran. [Panduan identitas Google](https://developers.google.com/identity/gsi/web/guides/verify-google-id-token)
- Security headers: CSP, frame denial, nosniff, referrer policy, permissions policy, dan HSTS pada HTTPS.
- Password/token/internal matcher key tidak disediakan melalui frontend.
- Validasi server-side, ORM parameter binding, hidden model secrets, serta escaping output frontend.
- PostgreSQL role terpisah dan RLS forced untuk data tenant tertentu.
- Foto profil mengikuti visibilitas akun, institusi, dan pemblokiran melalui RLS. Server memeriksa format, ukuran berkas, dan dimensi gambar, lalu menyimpan JPEG 384 × 384 piksel hasil pemrosesan di PostgreSQL. Metadata asli dibuang. Penggantian dan penghapusan mencabut URL lama. Respons foto menggunakan `Cache-Control: private, no-store`.
- Rust matching service memeriksa service key secara constant-time dan membatasi request body.

## Keanggotaan, media, dan modul pada pilot

Admin mengelola data dalam institusinya. Pengeluaran dan penonaktifan anggota mempunyai tindakan serta catatan audit tersendiri. Penghapusan keanggotaan mencabut akses dan menyembunyikan profil anggota dari direktori. Proses penutupan akun juga dapat membersihkan data pribadi milik mantan anggota. Gambar galeri memerlukan sesi pengelola dan disajikan dengan alamat berversi. Gambar yang sudah dipakai CMS mengikuti lingkup dan status publikasi komponen. Modul yang dijeda atau dikeluarkan menutup akses melalui halaman maupun API anggota, termasuk tautan berbagi portofolio terkait. [Kebijakan modul](../server/database/migrations/2026_12_12_000021_create_campus_modules.php) · [Uji galeri dan keanggotaan](../server/tests/Feature/AdminMediaMembershipTest.php)

## Wajib sebelum production

1. Generate dan simpan secret berbeda melalui secret manager. Jangan commit `.env`, APP_KEY, OAuth secret, DB passwords, AI key, matcher key, atau invitation code.
2. Aktifkan HTTPS, `SESSION_SECURE_COOKIE=true`, dan HSTS hanya setelah proxy/TLS dikonfigurasi dengan benar.
3. Atur trusted proxy ke IP/CIDR reverse proxy yang sesungguhnya; jangan percaya semua proxy.
4. Ganti `MAIL_MAILER=log` dengan mail provider dan uji email verification/reset.
5. Audit dependency pada composer.lock dan Cargo.lock, sematkan image ke digest, scan image/SBOM, dan update dependency dengan proses terkontrol.
6. Jalankan migration/seed dengan migrator role, bukan runtime role.
7. Pastikan runtime role `NOBYPASSRLS`, bukan owner, bukan superuser; verifikasi role via `pg_roles` setelah deployment.
8. Review semua policy RLS dan controller authorization dengan test negatif IDOR lintas user/tenant.
9. Verifikasi faktor kedua dan pembatasan akses operator pada lingkungan rilis. Uji kembali laporan penyalahgunaan, penutupan akun, dan catatan keputusan moderator menggunakan akun dengan peran yang sesuai.
10. Untuk lampiran proyek pada tahap berikutnya, siapkan penyimpanan privat, pemindaian berkas, pemeriksaan tipe dan ukuran, serta pemeriksaan akses unduhan.
11. Tambahkan payment provider berizin, settlement/reconciliation, refund/dispute flow, dan idempotency sebelum transaksi uang nyata dibuka.
12. Jalankan DAST, dependency scanning, penetration test, backup/restore drill, incident response, dan privacy notice.

## Ancaman yang perlu diuji

- IDOR: ubah `public_id`, task ID, connection ID, notification ID, dan portfolio ID.
- Broken access control: bukan anggota proyek mencoba membaca task/comment/workspace.
- Cross-tenant access: pengguna kampus A meminta record kampus B.
- Mass assignment: kirim `tenant_id`, `owner_id`, `status`, `verification_status`, atau `user_id` yang bukan hak pengguna.
- Brute force, credential stuffing, invitation-code enumeration, dan OAuth account linking.
- Stored/reflected XSS pada project title, brief, comment, profile, AI output, dan notification body.
- SSRF pada URL evidence/AI base URL dan abuse endpoint AI.
- Rate-limit evasion, request body abuse, denial of service, dan resource exhaustion.
- Prompt injection dan kebocoran pesan AI lintas percakapan.

## Security testing note

RLS integration test dalam suite harus berjalan terhadap PostgreSQL sesungguhnya dengan runtime role. SQLite tidak memvalidasi kebijakan RLS PostgreSQL. CI pipeline adalah baseline, bukan sertifikasi keamanan atau jaminan bebas kerentanan.
