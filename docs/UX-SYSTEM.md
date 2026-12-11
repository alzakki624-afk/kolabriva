# Sistem desain dan pengalaman pengguna Kolabriva

## Penerapan pada aplikasi

| Pratinjau Kolabriva | Penerapan |
|---|---|
| [Material kaca pada navigasi](previews/navigasi-mobile-gelap.png) | Permukaan membiaskan warna latar. Sorot tipis di tepi atas, bayangan dalam di tepi bawah, dan gradasi sudut memberi kedalaman. |
| [Dasbor ponsel](previews/dashboard-mobile.png) | Kanvas biru es polos, navigasi bawah, tujuh kapsul tanggal, dan kartu proyek dengan tindakan utama yang dapat dijangkau. |
| [Dasbor desktop](previews/dashboard-desktop.png) | Bilah samping berlabel dan tiga kolom kartu. Studio AI membuka komposisi, disertai proyek fokus, agenda, dan aktivitas. |
| [Formulir ponsel](previews/login-mobile.png) | Tiket proyek dan identitas tim tampak dari balik lembar masuk atau daftar. |
| [Formulir desktop](previews/login-desktop.png) | Ilustrasi perencana proyek dan formulir berada dalam dua bidang berdampingan. |

## Kaca, warna, dan tipografi

Semua halaman memuat Plus Jakarta Sans dari server aplikasi. Kanvas terang memakai biru es, tinta biru tua, dan aksen kobalt. Mode gelap memakai kanvas biru malam dengan aksen biru muda. Gradasi sempit mengikuti keliling kaca. Bagian tengah meneruskan warna latar melalui blur dan lapisan transparan. Bidang di belakang keterangan dan isian lebih rapat agar tulisan terbaca. Pilihan **Sistem** mengikuti tema perangkat. Preferensi lokal diterapkan sebelum halaman ditampilkan.

| Kontrol | Rentang | Nilai awal |
|---|---|---|
| Intensitas kaca | 0 sampai 100% | 86% |
| Transparansi | 20 sampai 90% | 62% |
| Blur latar | 0 sampai 40 piksel | 18 piksel |
| Kecerahan | 70 sampai 130% | 105% |
| Saturasi | 100 sampai 180% | 155% |

Perubahan langsung terlihat pada kartu pratinjau dan permukaan halaman. **Terapkan** menyimpan pilihan. **Batal** dan tombol Escape memulihkan tampilan sebelumnya. Tamu menyimpan pilihan di peramban. Pengguna yang masuk menyimpannya pada akun dan institusi aktif. Suara notifikasi bersifat opsional. Pengurangan gerak dapat diaktifkan lewat aplikasi atau pengaturan perangkat.

## Alur dan tata letak

Bilah atas menggunakan satu siluet untuk bidang kaca dan pantulan di tepi bawah. Ujung kiri dan kanan membulat, lalu bagian tengah turun 14 piksel dengan dua bahu simetris. Efek kabur mengikuti bidang yang sama. Daftar pencarian, menu akun dan cincin fokus berada di luar bidang dekoratif sehingga dapat melewati tepinya. Pengujian memeriksa piksel pada kedua bahu ketika lebar layar berubah. [Bentuk kaca](../server/public/assets/shared/navigation-contour.svg) · [Pemeriksaan bentuk di peramban](../tests/browser/navigation-contour.cjs)

Logo pembuka tampil sekali setiap sesi tab. Animasi berlangsung 720 milidetik dan berakhir lebih awal ketika pengguna mengetuk atau menekan tombol. Preferensi pengurangan gerak melewati animasi. Kerangka pemuatan mengikuti letak kartu pada lebar layar saat itu. Header publik, ruang anggota dan ruang pengelola memakai material kaca dengan lengkung dangkal di bawahnya.

Studio AI menempatkan label dan kolom pertanyaan di atas tombol kirim. Keduanya memakai lebar ruang yang tersedia. Kolom setinggi 68 piksel saat kosong dan tumbuh mengikuti teks hingga 136 piksel. Sesudah batas tercapai, pengguna dapat menggulir teks dan tetap menjangkau tombol kirim.

Ruang pengelola memiliki empat tujuan setelah ringkasan, yaitu konten, pengguna, data dan fitur. Editor panjang dapat digulir. Tindakan tarik dan hapus menyebutkan objek yang dipilih dan meminta konfirmasi. [Pengelola di ponsel](previews/admin-mobile.png) · [Pengelola di desktop](previews/admin-desktop.png)

Foto profil dapat diubah dari menu profil atau langkah pertama formulir profil. Pratinjau persegi memperlihatkan bagian gambar yang akan disimpan. Setelah penyimpanan atau penghapusan, bilah atas dan komponen akun yang sedang terlihat mengikuti pilihan tersebut.

Untuk notifikasi, bunyi melengkapi penanda visual. Tombol **Dengarkan contoh** memutar pilihan pengguna. **Batal** membuang perubahan dan **Terapkan** menyinkronkan nada serta volume ke akun.

- Pola navigasi, label formulir, dan posisi tombol mengikuti kebiasaan pengguna web (hukum Jakob). Tombol utama dan navigasi ponsel mempunyai sasaran sentuh yang mudah dijangkau (hukum Fitts).
- Formulir pendaftaran dan panduan profil mengelompokkan isian yang saling berkaitan. Langkah pendek mengurangi banyaknya pilihan yang perlu dipertimbangkan sekaligus (hukum Hick, hukum Miller, dan prinsip kedekatan).
- Proyek menampilkan status tugas, tenggat, serta tindakan berikutnya. Penanda kemajuan membantu anggota melanjutkan pekerjaan yang tertunda (efek Zeigarnik).
- Judul, tombol utama, dan pengelompokan kartu mengarahkan perhatian ke pekerjaan yang sedang dibuka. Keterangan saat daftar kosong menyebutkan tindakan yang tersedia.
- Di bawah 700 piksel, dasbor menumpuk kartu Studio AI, agenda, dan fokus proyek. Pada 700-1099 piksel, rel navigasi berikon mendampingi kisi dua kolom. Mulai 1100 piksel, bilah samping menampilkan label dan kisi memiliki tiga kolom. Kerangka pemuatan menggunakan ukuran kartu pada kisi yang sedang aktif.
- Bilah atas tetap terlihat selama halaman digulir. Pencarian proyek dan teman terbuka langsung di bilah tersebut. Hasil mendukung panah, Tab, Enter, serta Escape. Permintaan untuk kata kunci yang telah berubah dibatalkan.
- Notifikasi dan menu profil memakai dialog modal di dekat tombol pada layar lebar dan lembar bawah pada ponsel. Pengaturan kaca memakai panel samping di desktop, dialog tengah di tablet, dan lembar bawah di ponsel. Tombol Batal dan Terapkan tetap terjangkau ketika isinya digulir. Fokus kembali ke pembuka setelah dialog ditutup.
- Formulir proyek yang panjang dibagi menjadi dua kelompok berdampingan di desktop. Pada ponsel, pengguna dapat menggulir isian dan tetap menjangkau tombol penutup. Masuk melalui surel atau Google memakai alur autentikasi yang sama pada semua perangkat.
- Tombol memiliki keadaan fokus, sorot, tekan, dan sibuk. Kesalahan isian muncul di dekat isian terkait. Pemberitahuan sementara memakai wilayah status yang dapat dibaca teknologi bantu.

Pengelompokan bidang, label yang tetap terlihat, dan urutan baca vertikal mengikuti panduan aksesibilitas W3C. [Formulir yang dapat diakses](https://www.w3.org/WAI/tutorials/forms/) · [Tata letak yang mengalir kembali](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html)

Perilaku Tab, Shift+Tab, Escape, dan pengembalian fokus mengikuti pola dialog modal. Bilah atas diberi ruang gulir agar kontrol yang menerima fokus tetap terlihat. [Pola dialog modal W3C](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/) · [Visibilitas fokus](https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum.html)

Bahasa antarmuka mengacu pada EYD Edisi V. Kriteria interaksi mengacu pada heuristik kegunaan Nielsen dan WCAG 2.2. [EYD Edisi V](https://ejaan.kemendikdasmen.go.id/) · [Heuristik kegunaan](https://www.nngroup.com/articles/ten-usability-heuristics/) · [WCAG 2.2](https://www.w3.org/TR/WCAG22/)

[Lihat tangkapan layar aplikasi](../README.md#memeriksa-hasil), [hasil pengujian](QA-RESULTS.md), dan [pemeriksaan perangkat yang masih diperlukan](QA-CHECKLIST.md).
