# Skenario penggunaan Kolabriva

Nama dan contoh proyek di bawah merupakan ilustrasi. Nomor skenario mengacu ke bagian 58-71 [spesifikasi produk](KOLABRIVA-PRODUCT-MASTER-SPECIFICATION.md).

| Skenario | Perjalanan pengguna | Hasil yang dapat diperiksa |
|---|---|---|
| UC-01 · Proyek berbayar | Mahasiswa masuk, memilih proyek berbayar di Jelajah, membaca ruang lingkup dan anggaran, lalu mengajukan diri. Pemilik menerima atau menolak pengajuan. | Mahasiswa melihat keputusan di notifikasi. Anggota yang diterima dapat membuka workspace. Kesepakatan pembayaran berlangsung di luar Kolabriva. |
| UC-02 · Teman lintas prodi | Nara membuka pencarian di bilah atas dan mengetik keahlian yang dibutuhkan. Ia memilih Dimas di kelompok Teman, membaca profil di dialog, lalu mengirim permintaan. Dimas membuka notifikasi pada akunnya. | Koneksi terbentuk setelah persetujuan Dimas. Direktori, pencarian, dan profil menggunakan pengaturan visibilitas serta blokir yang sama. |
| UC-03 · Kru kegiatan | Pengurus menerbitkan kebutuhan dokumentasi pameran, menetapkan tenggat, keahlian dan kapasitas, menilai pelamar, lalu membagi tugas. | Panitia melihat tugas dan komentar di proyek yang mereka ikuti. |
| UC-04 · Tim kompetisi | Pemilik mencari kandidat berdasarkan skill, meninjau alasan kecocokan, dan mengundang. Kandidat memilih menerima atau menolak. | Undangan tertunda dapat ditinjau. Anggota aktif dihitung sesuai kapasitas setelah menerima. |
| UC-05 · Proyek UMKM | Pemilik usaha membuat brief katalog digital, menetapkan anggaran, memilih anggota, dan bersama tim meninjau hasil di workspace. | Keputusan penyelesaian tercatat. Portofolio membedakan konfirmasi pemilik dari klaim pribadi. |
| UC-06 · Menyusun brief | Dari kartu Studio AI di bagian atas beranda, mahasiswa memilih Susun kerangka. Studio menampilkan draf pesan. Mahasiswa menambahkan tujuan dan batasan, mengirimnya, lalu menyunting saran untuk proyek. | Membuka pintasan menyiapkan draf. Pengguna menentukan pesan yang dikirim dan isi proyek yang diterbitkan. Riwayat milik akun dapat dibuka atau dihapus kembali. |
| UC-07 · Menyusun tugas | Pemilik meminta usulan tugas dari brief proyek. Ia memeriksa judul dan memilih tugas yang ingin disimpan. | Tugas baru membutuhkan konfirmasi manusia. Penyedia yang sedang tidak tersedia memberikan kesempatan untuk mencoba kembali. |
| UC-08 · Bukti kontribusi | Anggota memperbarui status tugas. Pemilik memeriksa anggota dan pekerjaan, kemudian mengonfirmasi penyelesaian. | Rekam kontribusi diberikan kepada anggota aktif. Pengguna mengatur visibilitas rekamnya di Portofolio. |
| UC-09 · Mengatur tampilan | Pengguna membuka Tampilan & suara, memilih palet atau mengikuti sistem, lalu mengubah intensitas, transparansi, blur, kecerahan, dan saturasi. | Kartu pratinjau berubah langsung. Batal dan Escape membatalkan perubahan. Terapkan menyimpan preferensi, termasuk pengurangan gerak, untuk akun atau perangkat tamu. |
| UC-10 · Notifikasi bersuara | Dimas membuka Tampilan & suara, mendengarkan contoh nada Mekar, mengatur volume dan memilih Terapkan. Saat aplikasi terbuka, Nara mengirim permintaan koneksi. | Indikator notifikasi berubah dan nada pilihan berbunyi jika audio aktif. Dimas dapat membuka permintaan dari notifikasi. Mematikan suara mempertahankan indikator visual. |
| UC-11 · Laporan | Mahasiswa membuka sebuah proyek atau profil, memilih Laporkan dan memberikan keterangan. Moderator tenant yang diberi hak meninjau laporannya. | Laporan mendapat identitas kasus privat. Status dapat dilihat pelapor dan keputusan moderator masuk catatan audit. |
| UC-12 · Penutupan akun | Dari Pengaturan, pemilik akun membaca dampaknya, meminta kode ke alamat surel terverifikasi, lalu memasukkan kode dan menyetujui penutupan. Alur ini tersedia bagi akun Google dan akun berkata sandi. | Akses dinonaktifkan, sesi saat ini diakhiri, dan nomor permintaan ditampilkan. Operator mencatat keputusan retensi atau menjalankan anonimisasi data pribadi. Rekam proyek bersama, audit, dan cadangan ditinjau sesuai kebijakan yang disetujui. |

## Dari teman menjadi rekan proyek

```mermaid
flowchart TD
    A["Mahasiswa melengkapi keahlian di profil"] --> B["Pemilik proyek menemukan calon anggota"]
    B --> C["Calon anggota menerima undangan"]
    C --> D["Tim menyepakati tugas dan tenggat"]
    D --> E["Anggota menyerahkan hasil"]
    E --> F{"Pemilik menyetujui hasil?"}
    F -->|Perlu revisi| D
    F -->|Ya| G["Pemilik menutup proyek"]
    G --> H["Anggota melihat kontribusi di portofolio"]
```

## Alur yang memerlukan kewenangan pengelola


- **UC-13 · Wewenang pengurus.** Pengelola pilot masuk ke **Pengguna**, memilih akun kampus, lalu mengatur akses anggota, moderator atau pengurus kampus. Pemberian hak ke ruang pengelola dilakukan oleh operator. Perubahan operasional masuk dalam jejak audit.
- **UC-14 · Universitas baru.** Perjanjian institusi, onboarding tenant, harga, dan SLA mengikuti keputusan bisnis serta validasi pilot dalam spesifikasi induk.

## Dari draf menjadi layanan kampus

1. Di **Fitur → Formulir kampus**, pengelola membuat fitur “Persiapan pameran”. Ia menambahkan isian nama kegiatan, tanggal dan lokasi. Dalam formulir yang sama, ia mengunggah poster, mengisi teks alternatif dan menyimpan draf. **Lihat** menampilkan sampul dan daftar isian untuk diperiksa sebelum terbit.
2. Setelah terbit, Nara membuka **Fitur kampus** di ruang anggota. Ia mengisi formulir dari ponsel, menyimpan catatan dan memperbarui lokasi. Anggota lain hanya melihat catatan mereka sendiri.
3. Pengelola meninjau entri dari ruang pengelola. Saat kegiatan ditutup, ia menarik fitur. Direktori dan alamat formulir anggota mengikuti status baru. Catatan masih tersedia bagi pengelola.
4. Untuk mengumumkan kegiatan berikutnya, pengelola membuka **Konten situs**, memilih bagian halaman lalu memasang foto dari galeri. Ia mencoba pangkasan baru dan memilih **Batal**. Saat konten dibuka lagi, foto lama masih terpasang. Untuk menerbitkan pengumuman tanpa foto, ia memilih **Sunting → Hapus dari formulir**, lalu menyimpan. Gambar sumber tetap tersedia di galeri.

[Tes formulir dari ponsel](../tests/browser/campus-features.cjs) · [Tes publikasi komponen dan gambar](../tests/browser/campus-content.cjs)

## Mengelola gambar kegiatan dan ketersediaan modul

1. Pengelola mengunggah foto pameran ke **Gambar**, mengisi judul serta teks alternatif, lalu membukanya untuk memeriksa detail. Ia memilih gambar tersebut dari editor CMS sebelum menerbitkan pengumuman. Perubahan berikutnya pada galeri mempertahankan salinan yang telah terpasang pada pengumuman.
2. Dari **Fitur → Modul bawaan**, ia membuka Studio AI, memperbarui nama dan mengubah urutan menu. Saat modul dijeda, anggota kehilangan akses melalui halaman dan API. Pengelola masih dapat membukanya untuk memeriksa layanan. Modul yang dikeluarkan dari kampus muncul di daftar yang dapat ditambahkan kembali.
3. Dari **Pengguna**, ia menjeda sementara akses seorang anggota. Untuk mengeluarkan anggota dari institusi, pengelola memilih tindakan pengeluaran yang terpisah. Pemulihan keanggotaan mempertahankan hubungan dengan rekam kerja sebelumnya.

[Tes pengelolaan modul](../tests/browser/native-modules.cjs) · [Tes galeri dan pengguna](../tests/browser/admin-gallery.cjs)
