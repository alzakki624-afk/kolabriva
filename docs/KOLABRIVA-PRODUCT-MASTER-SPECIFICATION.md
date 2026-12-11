# KOLABRIVA - Product Master Specification

> **Dokumen induk produk, pengalaman pengguna, desain, arsitektur, keamanan, operasi, dan rencana validasi.**
>
> Nama kerja: **KOLABRIVA**  
> Positioning: **The Student Project Economy**  
> Tagline: **From Ideas to Opportunities.**  
> Pasar pilot: **UIN Sultan Syarif Kasim Riau (UIN Suska Riau)**  
> Versi dokumen: **1.2 - 12 Desember 2026**  
> Status: **Spesifikasi produk dan rancangan implementasi; bukan sertifikasi kesiapan produksi.**
> Panjang dokumen: sekitar 5.000 baris Markdown dan lebih dari 23.000 kata.

---

## Cara membaca dokumen ini

### Implementasi pilot terkini

Di Laragon, anggota masuk ke ruang kerja dan pengelola situs masuk ke ruang pengelola tersendiri di `/admin`. Dalam satu institusi, pengelola dapat menerbitkan komponen, gambar, navigasi dan formulir layanan, mengelola akses anggota serta menangani data operasional. Melalui menu akun, pengelola juga dapat menjalankan alur anggota dan memperbarui profil sendiri. Pengelolaan kontrak serta penyediaan institusi baru mengikuti fase perluasan. [Panduan penggunaan](../README.md#ruang-pengelola) · [Skenario penerbitan](USE-CASES.md#dari-draf-menjadi-layanan-kampus)

Semua akun dapat mengubah foto, memilih nada notifikasi dan menyesuaikan material kaca. Tata letak ponsel, tablet dan desktop memakai referensi perangkat masing-masing. Perilaku yang dapat diperiksa langsung meliputi bilah atas melekat dengan tepi bawah melengkung, pencarian yang memanjang, Studio AI dengan kolom bertumbuh, dan kerangka pemuatan yang mengikuti susunan kartu. [Tampilan aplikasi](../README.md#memeriksa-hasil) · [Hasil verifikasi](QA-RESULTS.md)

Revisi antarmuka 11 Desember 2026 memakai komposisi tersendiri untuk ponsel, tablet, dan desktop. Dasbor mendahulukan Studio AI. Navigasi atas tetap terlihat saat menggulir. Pencarian terbuka di tempat, sedangkan profil dan notifikasi terbuka dalam dialog. Kanvas memakai warna polos. Foto dan material kaca digunakan pada bagian yang memiliki fungsi. Saat data belum tersedia, kerangka mengikuti komposisi halaman pada lebar aktif. [Penerapan dan pratinjau](UX-SYSTEM.md)

Status implementasi setiap kebutuhan pilot tercantum pada [peta FR-001 sampai FR-027](MVP-COVERAGE.md). [Hasil verifikasi](QA-RESULTS.md) mencatat skenario yang telah dijalankan, lingkungan pengujian dan hal yang masih memerlukan validasi.

Dokumen ini menjadi sumber acuan utama untuk keputusan produk KOLABRIVA. Dokumen disusun agar product owner, UI/UX designer, frontend engineer, backend engineer, database engineer, AI engineer, QA, DevOps, dan calon mitra institusi menggunakan definisi yang sama.

Setiap ketentuan dibedakan ke dalam empat label berikut:

- **[MVP]** - kebutuhan yang harus ada pada versi pilot pertama.
- **[NEXT]** - fitur tahap berikutnya setelah kebutuhan inti terbukti.
- **[LATER]** - fitur ekspansi yang belum boleh menghambat MVP.
- **[OPEN]** - keputusan yang membutuhkan riset, persetujuan, konfigurasi, atau validasi lebih lanjut.

Dokumen ini juga membedakan tiga status implementasi:

1. **Ada dalam starter** - struktur atau perilakunya sudah tersedia pada source starter yang diperiksa.
2. **Direncanakan dalam spesifikasi** - rancangan yang harus dibuat atau diperkuat sebelum produk digunakan secara nyata.
3. **Belum diverifikasi** - tidak boleh dianggap sudah bekerja sebelum dibuktikan melalui test, staging, atau deployment.

> **Penting:** KOLABRIVA bukan layanan resmi UIN Suska Riau dan bukan produk yang telah disetujui universitas. Nama, logo, identitas visual, data akademik, integrasi sistem kampus, serta penggunaan fasilitas universitas memerlukan izin yang sesuai. Invite code dalam starter bukan bukti status mahasiswa.

---

## Daftar isi

- [Bagian I. Arah Produk](#bagian-i-arah-produk)
- [Bagian II. Ekosistem Fitur dan Pengalaman](#bagian-ii-ekosistem-fitur-dan-pengalaman)
- [Bagian III. Peta Halaman dan Alur Lengkap](#bagian-iii-peta-halaman-dan-alur-lengkap)
- [Bagian IV. Sistem Desain dan Standar UX](#bagian-iv-sistem-desain-dan-standar-ux)
- [Bagian V. Use Case dan Acceptance Criteria Produk](#bagian-v-use-case-dan-acceptance-criteria-produk)
- [Bagian VI. Kebutuhan Fungsional dan Model Data](#bagian-vi-kebutuhan-fungsional-dan-model-data)
- [Bagian VII. Teknologi dan Arsitektur](#bagian-vii-teknologi-dan-arsitektur)
- [Bagian VIII. Privasi, Data Governance, dan Operasi](#bagian-viii-privasi-data-governance-dan-operasi)
- [Bagian IX. Performa, Skalabilitas, dan Reliability](#bagian-ix-performa-skalabilitas-dan-reliability)
- [Bagian X. QA, Testing, CI/CD, dan Deployment](#bagian-x-qa-testing-cicd-dan-deployment)
- [Bagian XI. Kompetitor, Diferensiasi, dan Strategi Pasar](#bagian-xi-kompetitor-diferensiasi-dan-strategi-pasar)
- [Bagian XII. Monetisasi dan Keberlanjutan Bisnis](#bagian-xii-monetisasi-dan-keberlanjutan-bisnis)
- [Bagian XIII. Validasi dan Product Analytics](#bagian-xiii-validasi-dan-product-analytics)
- [Bagian XIV. Roadmap dan Keputusan](#bagian-xiv-roadmap-dan-keputusan)
- [Bagian XV. Struktur Repository dan Panduan Engineering](#bagian-xv-struktur-repository-dan-panduan-engineering)
- [Bagian XVI. Glosarium dan Rujukan](#bagian-xvi-glosarium-dan-rujukan)

---

# BAGIAN I. ARAH PRODUK

## 1. Ringkasan eksekutif

KOLABRIVA adalah platform kolaborasi dan ekonomi proyek mahasiswa. Produk ini mempertemukan kebutuhan nyata dengan mahasiswa yang mempunyai kemampuan, minat, waktu, dan pengalaman yang sesuai. KOLABRIVA membantu pengguna melewati seluruh siklus proyek: menemukan kebutuhan, membuat brief, membentuk tim, membagi pekerjaan, menyelesaikan hasil, mengonfirmasi kontribusi, dan menyimpan rekam jejak kerja.

KOLABRIVA tidak didefinisikan sebagai marketplace freelance semata. Marketplace hanya salah satu jalur nilai. Produk ini juga membantu mahasiswa mencari teman kolaborasi, partner kompetisi, rekan penelitian, kru kegiatan, mentor sebaya, dan kesempatan mengembangkan kemampuan.

### 1.1 Masalah utama yang ingin ditangani

Dalam kehidupan kampus, kebutuhan proyek dan kemampuan mahasiswa sering tersebar di banyak tempat. Informasi dapat muncul di grup WhatsApp, Instagram, komunikasi organisasi, jaringan teman, poster, atau percakapan langsung. Setelah orang ditemukan, koordinasi dapat berpindah lagi ke banyak grup dan dokumen. Pengalaman yang diperoleh mahasiswa juga tidak selalu terdokumentasi dengan rapi.

KOLABRIVA mengusulkan satu alur yang lebih tertata untuk kebutuhan tersebut. Platform tidak berusaha menggantikan semua alat komunikasi dan akademik. Platform menyediakan tempat yang jelas untuk menemukan peluang, mengajukan diri, membentuk tim, mengelola pekerjaan, dan merekam kontribusi.

### 1.2 Nilai utama

- **Untuk mahasiswa:** akses ke proyek, teman kolaborasi, kesempatan berpenghasilan, pengalaman, dan bukti kontribusi.
- **Untuk organisasi kampus:** pencarian anggota dan kru, pengelolaan proyek, pembagian tugas, dan dokumentasi kontribusi.
- **Untuk UMKM/perusahaan:** akses ke talenta mahasiswa untuk kebutuhan pekerjaan yang ruang lingkupnya jelas.
- **Untuk universitas:** gambaran aktivitas proyek dan pengembangan kompetensi, jika institusi berlangganan dan memberikan izin penggunaan data.

### 1.3 Produk yang bukan menjadi tujuan

KOLABRIVA tidak bertujuan menjadi pengganti iRaise, iLearn, SIASY, portal KKN, portal beasiswa, sistem perpustakaan, email kampus, WhatsApp, Instagram, LinkedIn, atau sistem rekrutmen perusahaan secara keseluruhan.

KOLABRIVA tidak boleh mengklaim sebagai kanal resmi universitas tanpa perjanjian tertulis. KOLABRIVA juga tidak boleh membuat klaim bahwa setiap profil, skill, pengalaman, atau identitas telah disertifikasi universitas kecuali terdapat proses verifikasi resmi yang disetujui.

## 2. Identitas dan positioning produk

### 2.1 Nama kerja

**KOLABRIVA** adalah nama kerja produk pada dokumen ini. Nama ini dipilih untuk membangun identitas yang berbeda dari istilah generik marketplace atau nama produk lain yang telah ada.

Sebelum nama dipakai secara komersial, lakukan:

1. Penelusuran merek pada basis data DJKI.
2. Penelusuran nama badan usaha dan nama produk.
3. Pemeriksaan domain utama dan domain alternatif.
4. Pemeriksaan akun media sosial utama.
5. Pemeriksaan kemungkinan konflik dengan produk perangkat lunak lain.
6. Pemeriksaan kelas merek yang sesuai dengan layanan perangkat lunak, platform digital, pendidikan, dan layanan bisnis.

**Nama ini belum dinyatakan bebas konflik atau terdaftar.**

### 2.2 Positioning statement

> Untuk mahasiswa, organisasi, dan mitra bisnis yang membutuhkan kolaborasi serta penyelesaian pekerjaan, KOLABRIVA adalah platform proyek mahasiswa yang menghubungkan kebutuhan dengan orang yang tepat, membantu tim bekerja sampai selesai, dan mengubah kontribusi menjadi rekam jejak yang dapat digunakan untuk membuka peluang berikutnya.

### 2.3 Brand promise

KOLABRIVA berjanji membantu pengguna menemukan orang, peluang, dan ruang kerja yang relevan; bukan menjamin pekerjaan, pendapatan, kelulusan kompetisi, penerimaan magang, atau keberhasilan bisnis.

### 2.4 Tagline

**From Ideas to Opportunities.**

Terjemahan nilai: ide tidak berhenti di percakapan; ide dapat menjadi proyek, kolaborasi, hasil, pengalaman, dan peluang.

### 2.5 Kepribadian merek

- Cerdas, tetapi tidak menggurui.
- Profesional, tetapi tetap dekat dengan mahasiswa.
- Terbuka terhadap lintas fakultas dan latar belakang.
- Transparan tentang status proyek dan verifikasi.
- Modern secara visual, tetapi tidak mengorbankan keterbacaan.
- Aman dan bertanggung jawab dalam penggunaan data.

## 3. Konteks penggunaan di UIN Suska Riau

KOLABRIVA dirancang untuk diuji pada kehidupan mahasiswa UIN Suska Riau, bukan menganggap semua mahasiswa memiliki kebiasaan yang sama. Universitas memiliki beberapa fakultas, program studi, organisasi, komunitas, kegiatan, dan layanan digital. Kebutuhan pengguna harus dipetakan per segmen dan dibuktikan melalui wawancara serta pilot.

### 3.1 Situasi kampus yang relevan

Contoh situasi yang dapat menjadi pintu masuk validasi:

- Organisasi membutuhkan desainer poster, dokumentasi, editor video, moderator, panitia, atau pengelola media sosial.
- Mahasiswa ingin ikut kompetisi tetapi membutuhkan anggota dengan keahlian yang berbeda.
- Mahasiswa memiliki ide aplikasi atau bisnis tetapi belum menemukan programmer, desainer, atau rekan bisnis.
- Mahasiswa membutuhkan partner penelitian atau proyek lintas program studi.
- UMKM di sekitar kampus membutuhkan bantuan desain, foto produk, video pendek, website, pencatatan, atau promosi digital.
- Mahasiswa memiliki kemampuan tertentu tetapi belum memiliki portofolio yang menjelaskan peran dan hasil kerjanya.
- Organisasi ingin mendokumentasikan kontribusi panitia dan anggota setelah kegiatan selesai.

Daftar tersebut adalah **hipotesis kebutuhan**, bukan bukti bahwa seluruh mahasiswa mengalami masalah yang sama atau bahwa kebutuhan tersebut belum memiliki solusi lain.

### 3.2 Batas hubungan dengan sistem resmi kampus

KOLABRIVA tidak boleh mengambil data dari sistem akademik kampus tanpa izin. Integrasi dengan iRaise, iLearn, SIASY, SSO, portal KKN, CDC, atau sistem lain hanya dilakukan melalui API atau mekanisme resmi yang disetujui pemilik sistem.

Pada pilot awal, identitas mahasiswa dapat diverifikasi melalui prosedur manual yang telah disepakati dengan penyelenggara pilot. Invite code hanya membatasi pendaftaran ke program pilot; invite code tidak membuktikan seseorang mahasiswa aktif.

### 3.3 Lokasi dan konteks lokal

Pengguna dapat memilih apakah proyek bersifat:

- Tatap muka di lokasi yang dijelaskan.
- Hybrid.
- Remote.
- Tidak ditentukan sampai pemilik proyek memilih kandidat.

Jangan menampilkan lokasi real-time mahasiswa sebagai default. Lokasi umum atau pilihan area hanya digunakan bila diperlukan dan disetujui pengguna.

## 4. Problem statement dan hipotesis

### 4.1 Problem statement P-01 - kebutuhan sulit ditemukan

Pihak yang memiliki pekerjaan sering mengumumkan kebutuhan melalui banyak kanal. Mahasiswa yang cocok mungkin tidak melihat pengumuman tersebut, sementara pengumuman yang sama dapat berulang di beberapa grup.

**Hipotesis:** satu papan peluang dengan filter yang relevan dapat menurunkan waktu pencarian dan meningkatkan jumlah kandidat yang sesuai.

### 4.2 Problem statement P-02 - pencarian partner tidak terstruktur

Mahasiswa yang memiliki ide atau target kompetisi belum tentu mengenal orang dari fakultas lain dengan kemampuan yang dibutuhkan.

**Hipotesis:** profil skill, minat, pengalaman, dan ketersediaan dapat membantu pengguna menemukan calon rekan yang relevan.

### 4.3 Problem statement P-03 - koordinasi proyek tersebar

Setelah anggota ditemukan, pembagian pekerjaan dapat berlangsung melalui berbagai percakapan, spreadsheet, atau dokumen.

**Hipotesis:** workspace proyek yang ringan dapat mengurangi kebingungan mengenai siapa mengerjakan apa dan kapan tenggatnya.

### 4.4 Problem statement P-04 - kontribusi tidak terdokumentasi

Mahasiswa dapat menyelesaikan pekerjaan, tetapi tidak mempunyai ringkasan yang mudah dibawa ke portofolio atau profil profesional.

**Hipotesis:** rekam kontribusi yang disetujui pemilik proyek dapat membantu mahasiswa menjelaskan pengalaman nyata.

### 4.5 Problem statement P-05 - keterampilan belum terhubung dengan peluang

Profil skill yang hanya berupa daftar kata belum tentu membantu menemukan pekerjaan yang relevan.

**Hipotesis:** pemetaan skill dan kebutuhan proyek dapat menghasilkan rekomendasi yang lebih terarah.

### 4.6 Validasi wajib

Untuk setiap hipotesis, tim harus memperoleh bukti:

- Cerita kejadian nyata dari pengguna.
- Frekuensi kejadian dalam periode tertentu.
- Cara yang digunakan sekarang.
- Biaya waktu atau uang dari solusi saat ini.
- Dampak jika kebutuhan tidak terpenuhi.
- Kesediaan mencoba workflow baru.
- Kesediaan membayar dari pihak yang memperoleh nilai ekonomi.

Jangan menyimpulkan kebutuhan pasar hanya dari jawaban “menarik” atau “saya mau mencoba”.

## 5. Prinsip produk

1. **Project-first, not feature-first.** Setiap modul harus mendukung perjalanan proyek.
2. **One clear next action.** Setiap halaman harus menonjolkan satu tindakan utama.
3. **Useful before beautiful.** Glass effect tidak boleh mengalahkan keterbacaan dan pemahaman.
4. **Verified means explainable.** Setiap label verifikasi harus menjelaskan siapa yang mengonfirmasi dan apa yang diverifikasi.
5. **Free core access for students.** Fitur dasar mahasiswa tidak boleh memungut biaya untuk sekadar melihat peluang atau membuat profil.
6. **Human confirmation for consequential actions.** AI memberi saran; manusia tetap mengonfirmasi undangan, penerimaan anggota, penyelesaian, dan rekam kontribusi.
7. **Privacy by design.** Data pribadi tidak ditampilkan hanya karena tersedia di database.
8. **Secure by default.** Izin akses ditolak secara default sampai terbukti sah.
9. **Progressive disclosure.** Tampilkan informasi yang dibutuhkan pada tahap saat itu.
10. **No dark patterns.** Tidak menggunakan tekanan palsu, kelangkaan palsu, atau tombol menyesatkan.
11. **Accessible motion.** Animasi dapat dikurangi atau dimatikan.
12. **Responsive by content.** Layout berubah mengikuti kebutuhan konten dan ruang, bukan hanya mengecilkan desktop.
13. **Honest AI.** Sistem menandai hasil AI sebagai saran dan tidak mengarang status pekerjaan atau verifikasi.
14. **Measured reliability.** Performa, keamanan, dan kualitas harus diuji di staging dan produksi.
15. **Evidence before expansion.** Fitur baru hanya ditambahkan jika masalah dan nilai pengguna dapat dibuktikan.

## 6. Segmen pengguna dan peran

### 6.1 Student Member

Mahasiswa yang membuat profil, mencari peluang, mencari rekan, mengajukan diri, mengerjakan tugas, dan membangun portofolio.

### 6.2 Project Owner

Mahasiswa, panitia, organisasi, UMKM, atau pihak lain yang memiliki proyek dan bertanggung jawab atas brief, pemilihan anggota, status, serta konfirmasi hasil.

### 6.3 Project Member

Pengguna yang telah menerima undangan atau diterima pada proyek. Anggota dapat melihat ruang kerja sesuai peran dan akses yang ditetapkan.

### 6.4 Organization Manager

Pengguna yang diberi wewenang mengelola profil organisasi, kebutuhan proyek, anggota pengelola, dan proyek organisasi. Wewenang ini tidak otomatis didapat hanya dengan mendaftar sebagai mahasiswa.

### 6.5 Business Client

UMKM atau perusahaan yang membuat proyek berbayar atau kebutuhan kolaborasi. Status bisnis memerlukan pemeriksaan yang sesuai agar penyedia proyek tidak mudah menyamar.

### 6.6 Campus Administrator

Petugas institusi yang memiliki akses hanya jika ada perjanjian dan konfigurasi tenant resmi. Admin universitas tidak otomatis dapat melihat percakapan AI pribadi, data privat, atau dokumen yang tidak berhubungan dengan tugasnya.

### 6.7 Platform Administrator

Tim operator yang mengelola keamanan platform, tenant, abuse report, dan konfigurasi sistem. Akses ke data pengguna harus berbasis kebutuhan, tercatat, dan dibatasi.

### 6.8 Guest

Pengunjung publik yang belum login. Guest dapat melihat landing page dan konten publik yang memang disetel publik. Guest tidak dapat melihat data privat, anggota proyek privat, notifikasi, atau percakapan.

## 7. Hak akses ringkas

| Kapabilitas | Guest | Student | Project Owner | Org Manager | Business Client | Campus Admin |
|---|---:|---:|---:|---:|---:|---:|
| Melihat landing | Ya | Ya | Ya | Ya | Ya | Ya |
| Melihat proyek publik | Terbatas | Ya | Ya | Ya | Ya | Sesuai izin |
| Membuat profil | Tidak | Ya | Ya | Ya | Profil bisnis | Sesuai izin |
| Mengajukan proyek | Tidak | Ya | Ya | Ya | Ya | Opsional |
| Mengelola proyek sendiri | Tidak | Ya | Ya | Ya | Ya | Sesuai mandat |
| Mengelola anggota proyek | Tidak | Jika owner | Ya | Sesuai proyek | Jika owner | Sesuai mandat |
| Mengakses workspace | Tidak | Anggota | Owner | Sesuai proyek | Sesuai proyek | Tidak otomatis |
| Melihat portofolio sendiri | Tidak | Ya | Ya | Ya | Jika akun pribadi | Tidak otomatis |
| Mengelola organisasi | Tidak | Tidak | Jika ditunjuk | Ya | Jika ditunjuk | Sesuai mandat |
| Melihat tenant lain | Tidak | Tidak | Tidak | Tidak | Tidak | Tidak otomatis |

Tabel ini adalah rancangan peran. Implementasi final harus memakai Policy/Gate di Laravel dan RLS PostgreSQL sebagai lapisan tambahan.

## 8. Prinsip verifikasi identitas dan keahlian

### 8.1 Status identitas

Gunakan status yang berbeda dan mudah dipahami:

- `unverified`: email atau identitas belum selesai diverifikasi.
- `email_verified`: alamat email telah diverifikasi.
- `pilot_member_verified`: keanggotaan pilot diperiksa melalui prosedur pilot.
- `institution_verified`: status diverifikasi melalui mekanisme resmi institusi yang disetujui.
- `business_reviewed`: organisasi/bisnis telah melewati pemeriksaan platform.

Jangan menggunakan label “verified student” hanya karena alamat email berakhiran domain tertentu, kecuali domain dan proses itu memang telah disetujui universitas.

### 8.2 Status keterampilan

Skill dapat memiliki jenis bukti:

- `self_declared`: ditambahkan oleh pengguna sendiri.
- `project_evidenced`: didukung oleh proyek dalam KOLABRIVA.
- `peer_endorsed`: dikonfirmasi pihak lain, jika fitur endorsement telah diluncurkan.
- `assessment_passed`: lulus penilaian yang dikelola pihak kompeten.
- `institution_confirmed`: dikonfirmasi melalui proses institusi resmi.

Skill tidak boleh diberi label terverifikasi hanya karena pengguna mengisi profil.

---

# BAGIAN II. EKOSISTEM FITUR DAN PENGALAMAN

## 9. Peta modul utama

KOLABRIVA dibagi menjadi modul yang saling terhubung melalui project lifecycle.

1. Identity & Profile - akun, profil, preferensi, dan privasi.
2. Opportunity Board - proyek, kebutuhan, dan kesempatan.
3. People Network - mencari teman, partner, mentor sebaya, dan koneksi.
4. Smart Matching - rekomendasi kandidat dan peluang.
5. Team & Workspace - undangan, anggota, task, komentar, dan status.
6. Contribution Portfolio - catatan kontribusi dan bukti kerja.
7. AI Project Copilot - membantu brief, pembagian peran, dan perencanaan.
8. Notification Center - notifikasi dalam aplikasi dan preferensi suara.
9. Organization & Business - profil organisasi, bisnis, dan pengelolaan permintaan.
10. Administration & Trust - moderasi, pelaporan, audit, dan kontrol tenant.
11. Settings & Personalization - tema, glass controls, aksesibilitas, privasi, dan keamanan.

## 10. Siklus proyek sebagai pusat produk

Setiap proyek memiliki lifecycle yang konsisten.

1. `draft` - pemilik sedang menyiapkan kebutuhan.
2. `published` - proyek terlihat oleh audiens yang dipilih.
3. `reviewing` - pemilik memeriksa kandidat.
4. `forming_team` - anggota dipilih atau diundang.
5. `active` - tim bekerja pada proyek.
6. `submitted` - hasil akhir diajukan untuk diperiksa.
7. `revision_requested` - pemilik meminta perbaikan dengan alasan.
8. `completed` - pemilik mengonfirmasi hasil dan semua syarat terpenuhi.
9. `cancelled` - proyek dihentikan oleh pihak yang berwenang.
10. `archived` - proyek lama tidak lagi aktif.

Status yang dapat dilihat pengguna harus memiliki label manusiawi. Jangan mengekspos enum teknis secara langsung ke UI.

### 10.1 Peraturan transisi

- Draft dapat dipublikasikan hanya jika field wajib lengkap.
- Proyek publik tidak dapat mengubah owner tanpa proses transfer yang diaudit.
- Aplikasi tidak otomatis membuat pengguna menjadi anggota.
- Undangan tidak otomatis membuat penerima menjadi anggota aktif.
- Anggota menjadi aktif setelah menerima undangan atau diterima dari aplikasi.
- Task yang belum selesai harus ditangani sebelum proyek dinyatakan selesai, kecuali pemilik memberikan alasan dan aturan bisnis mengizinkan pengecualian.
- Rekam portofolio dibuat setelah owner mengonfirmasi proyek dan kontribusi anggota.
- Proyek selesai tidak dapat diedit secara bebas; perubahan pasca-selesai harus memakai mekanisme koreksi yang tercatat.
- Pemilik tidak boleh mengubah hasil evaluasi secara diam-diam setelah anggota menerima notifikasi.

## 11. Opportunity Board - papan proyek dan peluang [MVP]

### 11.1 Tujuan

Menampilkan kebutuhan proyek yang dapat diikuti mahasiswa dan peluang yang relevan bagi kemampuan atau minat mereka.

### 11.2 Kategori peluang

Kategori awal harus cukup jelas dan tidak terlalu banyak:

- Proyek profesional berbayar.
- Proyek kolaborasi mahasiswa.
- Kebutuhan organisasi atau kegiatan kampus.
- Kompetisi dan lomba.
- Penelitian dan pengembangan.
- Kegiatan sosial atau komunitas.
- Magang/volunteer, jika sumber dan ketentuannya diverifikasi.

Kategori dapat disederhanakan menjadi filter; jangan memaksa pengguna memilih dari daftar panjang tanpa konteks.

### 11.3 Field proyek

Field minimum:

- Judul proyek.
- Ringkasan satu atau dua kalimat.
- Deskripsi dan ruang lingkup.
- Kategori.
- Jenis proyek: berbayar atau kolaboratif.
- Skill/peran yang dibutuhkan.
- Jumlah anggota dibutuhkan.
- Lokasi atau mode kerja.
- Deadline pengajuan.
- Estimasi durasi.
- Rentang anggaran jika berbayar.
- Deliverable atau hasil yang diharapkan.
- Pemilik dan organisasi terkait.
- Syarat dasar kandidat.
- Status proyek.

### 11.4 Filter

- Keyword.
- Kategori.
- Skill.
- Proyek berbayar/kolaboratif.
- Remote/hybrid/on-site.
- Fakultas atau komunitas target jika proyek memang terbatas.
- Deadline.
- Status masih menerima anggota.

### 11.5 Kartu proyek

Urutan informasi:

1. Nama organisasi atau pemilik.
2. Judul proyek.
3. Ringkasan.
4. Skill utama.
5. Mode kerja.
6. Deadline.
7. Kompensasi bila ada.
8. Status kebutuhan anggota.
9. Tombol “Lihat detail” atau “Ajukan diri”.

Kartu tidak boleh menyembunyikan kondisi penting di bawah badge dekoratif. Jika proyek unpaid, tampilkan dengan bahasa jelas.

### 11.6 Detail proyek

Halaman detail menampilkan brief lengkap, hasil yang diharapkan, peran yang tersedia, jadwal, kompensasi, proses seleksi, pemilik, dan kebijakan komunikasi.

Tindakan utama mengikuti konteks:

- Mahasiswa yang belum mengajukan diri: **Ajukan diri**.
- Pemilik: **Kelola proyek**.
- Kandidat yang sudah mengajukan: **Lihat status pengajuan**.
- Anggota aktif: **Buka workspace**.
- Proyek yang sudah ditutup: tampilkan status dan alasan penutupan jika tersedia.

### 11.7 Empty state

Jika belum ada proyek:

- Berikan pesan “Belum ada proyek yang cocok dengan filter ini.”
- Sediakan tombol hapus filter.
- Sarankan memperluas skill/kategori.
- Untuk pemilik, sediakan CTA “Buat proyek pertama”.
- Jangan membuat proyek palsu hanya agar feed terlihat ramai.

### 11.8 Sort dan ranking

Urutan default dapat mengutamakan relevansi, namun harus transparan.

Opsi:

- Paling relevan.
- Terbaru.
- Deadline terdekat.
- Paling banyak kebutuhan anggota.

Jangan mengurutkan berdasarkan pembayaran atau promosi tersembunyi tanpa label.

## 12. People Network - mencari teman dan partner [MVP]

### 12.1 Tujuan

Membantu mahasiswa menemukan rekan kolaborasi berdasarkan skill, minat, program studi, proyek, dan ketersediaan.

### 12.2 Search people

Pengguna dapat mencari berdasarkan:

- Nama tampilan.
- Skill.
- Minat.
- Fakultas.
- Program studi.
- Pengalaman proyek.
- Kesediaan menerima kolaborasi.

Pencarian tidak menampilkan email, nomor telepon, alamat, lokasi presisi, atau data privat.

### 12.3 Kartu profil publik

Tampilkan hanya:

- Foto/avatar yang dipilih untuk publik.
- Pengguna dapat memilih foto dari perangkat, memeriksa potongan persegi, menyimpan, mengganti, dan menghapusnya dari menu profil. Akses foto mengikuti visibilitas profil di kampus.
- Nama tampilan.
- Fakultas/program studi jika pengguna mengizinkan.
- Skill terpilih.
- Minat kolaborasi.
- Ringkasan pengalaman proyek publik.
- Indikator status verifikasi yang dijelaskan.
- Tombol “Lihat profil”.

### 12.4 Permintaan koneksi

Status:

- `pending` - menunggu keputusan.
- `accepted` - koneksi diterima.
- `declined` - permintaan ditolak.
- `blocked` - salah satu pihak memblokir pihak lain.

Hindari mengirim ulang permintaan identik ketika permintaan sebelumnya masih pending.

### 12.5 Cari teman berdasarkan tujuan

Pilihan tujuan yang dapat dipakai sebagai filter:

- Mencari teman proyek.
- Mencari partner kompetisi.
- Mencari teman belajar.
- Mencari partner bisnis.
- Mencari kolaborator riset.
- Mencari mentor sebaya.

Pilihan ini bukan kategori pengguna permanen. Pengguna boleh mengubahnya kapan saja.

### 12.6 Batasan komunikasi

MVP memiliki koneksi dan notifikasi, bukan direct message real-time penuh. Jangan menampilkan ikon chat yang seolah berfungsi jika belum tersedia.

Tahap berikutnya dapat menambahkan pesan privat, tetapi harus disertai blokir, report, anti-spam, kontrol siapa yang boleh mengirim pesan, dan retensi pesan.

## 13. Smart Matching Engine [MVP sederhana]

### 13.1 Tujuan

Mencocokkan proyek dengan mahasiswa dan sebaliknya berdasarkan kesesuaian skill, ketersediaan, pengalaman, dan minat.

### 13.2 Input kandidat

- Skill yang diminta proyek.
- Skill kandidat.
- Minat kandidat.
- Ketersediaan waktu.
- Pengalaman proyek relevan.
- Mode kerja yang disetujui.
- Kebutuhan wajib proyek.
- Status akun dan batasan akses.

### 13.3 Rumus awal

Rumus baseline yang dapat diuji:

`score = 0.55 × skill_fit + 0.25 × availability_fit + 0.20 × experience_fit`

Semua komponen dinormalisasi ke rentang 0-1 sebelum dihitung. Skor akhir dapat ditampilkan dalam rentang 0-100 untuk memudahkan interpretasi, tetapi bukan probabilitas keberhasilan.

### 13.4 Filter keras

Kandidat tidak boleh direkomendasikan jika:

- Akun ditangguhkan.
- Pengguna memblokir pemilik proyek atau sebaliknya.
- Proyek tidak menerima pendaftaran.
- Pengguna tidak memenuhi persyaratan wajib yang sah.
- Pengguna tidak menyetujui mode kerja yang ditentukan.
- Batas jumlah kandidat telah terpenuhi.

### 13.5 Explainability

Jangan hanya menampilkan “Match 92%”. Beri alasan seperti:

- “Skill desain poster cocok dengan kebutuhan proyek.”
- “Waktu tersedia sesuai deadline.”
- “Pernah berkontribusi pada proyek dokumentasi.”

Hindari memberi alasan yang tidak berasal dari data. Sediakan cara memperbaiki profil jika rekomendasi kurang tepat.

### 13.6 Fairness

Jangan menggunakan agama, gender, suku, kesehatan, disabilitas, orientasi seksual, atau atribut sensitif untuk menentukan peringkat kandidat.

Fakultas atau program studi hanya digunakan jika benar-benar relevan dan dijelaskan oleh pemilik proyek. Sistem harus memeriksa bias rekomendasi secara berkala.

## 14. Project Workspace [MVP]

### 14.1 Tujuan

Menjadi ruang kerja inti setelah tim terbentuk.

### 14.2 Bagian workspace

- Overview proyek.
- Anggota dan peran.
- Task board.
- Aktivitas terbaru.
- Diskusi/komentar proyek.
- Informasi deadline.
- Deliverable.
- Status proyek.

### 14.3 Task

Field task:

- Judul.
- Detail.
- Penanggung jawab.
- Status.
- Tenggat.
- Urutan.
- Tanggal dibuat dan diperbarui.

Status task:

- `todo`.
- `in_progress`.
- `review`.
- `done`.
- `blocked`.

Tugas hanya dapat diubah oleh pemilik atau anggota yang memiliki izin pada task tersebut. Semua perubahan penting dicatat pada activity log.

### 14.4 Komentar

Komentar harus:

- Memiliki panjang maksimal.
- Disanitasi sebagai teks biasa atau dirender melalui format aman.
- Tidak menerima HTML/JS mentah.
- Dapat dilaporkan.
- Dibatasi oleh rate limit.
- Hanya terlihat oleh anggota proyek yang berhak.

### 14.5 Penyelesaian proyek

Pemilik dapat menyelesaikan proyek jika kondisi wajib terpenuhi. Sistem menampilkan ringkasan sebelum konfirmasi:

- Jumlah task selesai.
- Task yang belum selesai.
- Anggota aktif.
- Deliverable yang sudah diserahkan.
- Konsekuensi penyelesaian.

Pemilik mengonfirmasi dengan tombol yang jelas seperti **“Konfirmasi proyek selesai”**, bukan label ambigu “OK”.

### 14.6 Rekam kontribusi

Setelah proyek dikonfirmasi selesai, sistem membuat rekam kontribusi untuk anggota aktif yang benar-benar tercatat dalam proyek. Rekam mencakup:

- Nama proyek.
- Peran.
- Deskripsi kontribusi.
- Skill terkait.
- Periode proyek.
- Konfirmasi pemilik.
- Tautan bukti yang aman jika tersedia.

Rekam kontribusi ini menyatakan pemilik proyek mengonfirmasi partisipasi. Ini tidak otomatis menjadi sertifikat universitas, rekomendasi akademik, atau bukti kompetensi independen.

## 15. Contribution Portfolio [MVP]

### 15.1 Tujuan

Menyediakan ringkasan pengalaman proyek yang dapat ditampilkan pada profil atau dibagikan.

### 15.2 Kategori record

- Kontribusi proyek.
- Karya personal.
- Sertifikat yang diunggah pengguna.
- Pengalaman organisasi.
- Pengalaman kompetisi.

Jenis bukti harus dibedakan dengan jelas. Pengguna tidak boleh menandai sertifikat yang dibuat sendiri sebagai verifikasi institusi.

### 15.3 Visibility

Pilihan:

- Private.
- Hanya koneksi.
- Public link.

Default awal disarankan `private` sampai pengguna memilih untuk membagikan.

### 15.4 Penghapusan dan koreksi

Pengguna dapat meminta koreksi data. Rekam yang telah dikonfirmasi tidak boleh diubah secara diam-diam. Jika salah, simpan riwayat koreksi dan informasikan pihak terkait.

### 15.5 Export

[ NEXT ] PDF profile/portfolio dengan pilihan bidang yang dibagikan. File harus dihasilkan server-side melalui proses aman dan tidak boleh memasukkan informasi privat secara default.

## 16. AI Project Copilot

### 16.1 Positioning AI

AI adalah asisten kerja untuk membantu pengguna berpikir, menyusun, merapikan, dan merencanakan proyek. AI bukan pengambil keputusan otomatis untuk penerimaan anggota, validasi skill, penilaian kontribusi, atau pembayaran.

### 16.2 Use cases utama

- Mengubah ide mentah menjadi project brief.
- Menyarankan tujuan dan deliverable.
- Memecah proyek menjadi task.
- Menyarankan peran/skill yang diperlukan.
- Menyusun deskripsi peluang yang jelas.
- Membantu merangkum progres proyek.
- Menemukan risiko dan dependency.
- Membantu menyusun portofolio dari data proyek yang boleh digunakan.
- Menyusun checklist persiapan kompetisi atau kegiatan.
- Menjelaskan cara memakai platform.

### 16.3 AI tidak boleh

- Mengklaim pengguna memiliki skill yang belum terbukti.
- Mengubah status proyek atau anggota tanpa konfirmasi.
- Membuat atau mengubah transaksi finansial tanpa persetujuan.
- Mengambil data lintas tenant.
- Menampilkan prompt sistem, API key, atau secret.
- Meminta password, OTP, token, nomor rekening, atau data sensitif yang tidak diperlukan.
- Membuat penilaian otomatis yang diskriminatif.
- Menulis tugas akademik untuk diserahkan seolah-olah kerja asli pengguna.
- Menghasilkan sertifikat palsu atau bukti pengalaman palsu.

### 16.4 Alur AI

1. Pengguna membuka Copilot.
2. UI menjelaskan data apa yang mungkin digunakan.
3. Pengguna memasukkan prompt.
4. Backend memverifikasi akun, tenant, rate limit, dan hak akses.
5. Backend memuat hanya konteks proyek yang boleh digunakan.
6. Prompt dikirim ke provider yang dikonfigurasi server-side.
7. Respons disimpan sesuai kebijakan retensi.
8. UI menampilkan hasil sebagai draf/saran.
9. Pengguna dapat mengedit, menyalin, atau menerapkan bagian tertentu.
10. Perubahan permanen tetap memerlukan tindakan eksplisit.

### 16.5 AI privacy controls

Sediakan:

- Tombol hapus percakapan.
- Pengaturan retensi yang jelas.
- Peringatan untuk tidak memasukkan data sensitif.
- Informasi apakah pesan diproses provider eksternal.
- Batas akses berdasarkan tenant dan user.
- Audit log metadata tanpa menyimpan prompt sensitif secara berlebihan.

## 17. Notification Center

### 17.1 Jenis notifikasi

- Permintaan koneksi diterima.
- Permintaan koneksi baru.
- Pengajuan proyek baru.
- Pengajuan diterima/ditolak.
- Undangan proyek diterima/ditolak.
- Task ditugaskan.
- Deadline mendekat.
- Komentar baru pada proyek.
- Proyek diselesaikan.
- Rekam portofolio dibuat.
- Aktivitas keamanan akun.
- Informasi sistem penting.

### 17.2 Prioritas

- `critical`: keamanan akun, reset password, perubahan kredensial.
- `action_required`: undangan, approval, task yang harus ditindaklanjuti.
- `informational`: pembaruan proyek dan rekomendasi.
- `promotional`: informasi promosi yang dapat dimatikan.

Jangan memakai bunyi atau warna merah untuk semua notifikasi.

### 17.3 Suara notifikasi

Panel Tampilan & suara menyediakan tiga nada pendek, yaitu Kristal, Denyut, dan Mekar. Pengguna dapat mendengarkan contoh dan menyesuaikan volume sebelum menyimpan pilihan ke akun.

- Bunyi tidak boleh dimainkan sebelum interaksi pengguna jika browser menolak autoplay.
- Pengguna dapat mematikan suara kapan saja.
- Sediakan bunyi pendek, tidak keras, dan tidak mengganggu.
- Jangan mengandalkan bunyi sebagai satu-satunya penanda.
- Hormati preferensi sistem dan pengaturan aksesibilitas.
- Default untuk suara dapat `off` atau aktivasi eksplisit saat pertama kali pengguna mengaktifkan notifikasi.

### 17.4 Polling dan push

Starter menggunakan pembaruan notifikasi melalui polling. Polling bukan push notification native.

[ NEXT ] Web Push dapat ditambahkan dengan Service Worker, VAPID, izin browser, dan penyimpanan subscription yang aman. Pengguna harus dapat mencabut izin.

## 18. Organization & Business Workspace [NEXT]

### 18.1 Profil organisasi

- Nama organisasi.
- Deskripsi.
- Logo atau avatar.
- Jenis organisasi.
- Fakultas/lingkup jika relevan.
- Pengelola yang berwenang.
- Status pemeriksaan.
- Proyek aktif dan riwayat publik.

### 18.2 Profil bisnis

- Nama bisnis.
- Deskripsi kebutuhan.
- Kontak bisnis privat.
- Kategori usaha.
- Status review.
- Pemilik/pengelola.
- Riwayat proyek.

Data kontak bisnis tidak boleh terlihat publik kecuali pemilik memilih membagikannya.

### 18.3 Organization dashboard

- Proyek aktif.
- Kandidat menunggu review.
- Posisi/peran yang belum terisi.
- Task overdue.
- Proyek yang membutuhkan konfirmasi.
- Riwayat kontribusi anggota.
- Laporan penggunaan.

## 19. Trust, Safety, dan Moderation

### 19.1 Report

Pengguna dapat melaporkan:

- Proyek palsu atau menyesatkan.
- Penipuan pembayaran.
- Pelecehan atau spam.
- Profil palsu.
- Penggunaan karya tanpa izin.
- Perilaku yang melanggar ketentuan.
- Konten diskriminatif atau berbahaya.

### 19.2 Block

Block harus mencegah interaksi yang telah ditentukan dan dijelaskan, termasuk request koneksi dan kemungkinan rekomendasi langsung. Jangan menjanjikan block menghapus semua jejak publik yang sah jika tidak demikian.

### 19.3 Moderation workflow

1. Laporan diterima.
2. Sistem membuat case id.
3. Moderator memeriksa berdasarkan kebijakan.
4. Keputusan dan alasan dicatat.
5. Pihak yang relevan diberi pemberitahuan.
6. Banding tersedia untuk keputusan yang berdampak besar.
7. Data bukti disimpan sesuai retensi dan akses terbatas.

### 19.4 Anti-scam

- Label bahwa pembayaran belum difasilitasi jika belum ada payment provider.
- Edukasi untuk tidak mentransfer uang kepada akun yang tidak dikenal tanpa perjanjian.
- Pemeriksaan bisnis pada tahap yang sesuai.
- Pelaporan dan pembatasan akun.
- Jejak perubahan project brief dan kompensasi.
- Konfirmasi ruang lingkup dan deliverable.

---

# BAGIAN III. PETA HALAMAN DAN ALUR LENGKAP

## 20. Peta navigasi global

### 20.1 Navigasi publik

- Beranda.
- Cara kerja.
- Untuk mahasiswa.
- Untuk organisasi.
- Untuk bisnis/UMKM.
- Keamanan dan privasi.
- Masuk.
- Daftar.

### 20.2 Navigasi aplikasi setelah login

Menu utama disarankan maksimal tujuh item inti:

1. Overview.
2. Explore Projects.
3. Find People.
4. My Projects.
5. Portfolio.
6. AI Copilot.
7. Notifications.

Settings dapat dibuka melalui avatar/profile menu, bukan harus menjadi item utama yang setara dengan pekerjaan harian.

### 20.3 Navigasi desktop

- Desktop menampilkan navigasi samping berlabel. Tablet memakai rel ikon, sedangkan ponsel memakai navigasi bawah.
- Topbar berisi lokasi halaman/breadcrumb, pencarian, tombol tema bila relevan, pusat notifikasi, dan avatar.
- Main area menyesuaikan halaman.
- Kolom sekunder digunakan hanya saat memberi nilai, bukan untuk mengisi ruang kosong.

### 20.4 Navigasi mobile

- Header ringkas menampilkan logo/brand, judul atau sapaan, avatar, dan notifikasi.
- Bottom navigation memuat maksimal lima tujuan terpenting.
- Tujuan tambahan masuk ke menu “More” atau halaman profile/settings.
- Label ikon harus jelas; jangan hanya mengandalkan simbol abstrak.
- Bottom navigation memperhitungkan safe area perangkat.

## 21. Splash screen

### 21.1 Tujuan

Logo Kolabriva muncul di tengah latar polos sesuai tema saat pertama membuka aplikasi dalam sesi tab. Preferensi tema dan gerak dibaca sebelum tampilan pertama. Halaman tujuan dimuat di belakang animasi.

### 21.2 Elemen

- Simbol Kolabriva terletak di tengah.
- Latar mengikuti tema dan preferensi terakhir pengguna.
- Ketika data halaman masih diambil, kerangka pemuatan mengikuti bagian yang akan terisi.

### 21.3 Motion

- Logo muncul dengan opacity dan translate ringan.
- Permukaan glass memiliki satu pantulan/refraction lembut.
- Animasi identitas berlangsung 720 milidetik. Ketukan atau penekanan tombol mengakhirinya segera.
- Setelah aplikasi siap, pindah ke halaman target tanpa animasi tambahan yang menghambat.
- `prefers-reduced-motion: reduce` harus menghilangkan pergerakan dekoratif.

### 21.4 State

- Loading normal.
- Loading lambat.
- Offline.
- Session expired.
- Configuration error.

Jika gagal memuat data, tampilkan pesan dan opsi coba lagi. Jangan membuat splash yang berputar tanpa akhir.

## 22. Landing page desktop

### 22.1 Tujuan

Menjelaskan manfaat inti secara cepat dan mengarahkan pengguna ke daftar atau demo. Landing page tidak boleh terlihat seperti dashboard data.

### 22.2 Hero

Hero memuat:

- Wordmark dan nav publik.
- Headline yang menjelaskan nilai, bukan slogan kosong.
- Subheadline satu atau dua kalimat.
- CTA utama: “Mulai bangun proyek”.
- CTA sekunder: “Lihat cara kerja”.
- Visual produk orisinal yang memperlihatkan alur proyek, orang, dan task.

Contoh headline:

**Temukan orang yang tepat. Wujudkan proyek bersama.**

Subheadline:

“Tempat mahasiswa, organisasi, dan mitra bisnis menemukan kolaborator, mengelola proyek, dan membangun rekam kontribusi.”

### 22.3 Visual hero

- Gunakan screenshot/komponen produk yang benar-benar merepresentasikan antarmuka KOLABRIVA.
- Jangan menggunakan dashboard fitness, trading, dompet digital, atau aset generik yang tidak terkait.
- Jika menggunakan ilustrasi, gambarkan kolaborasi lintas disiplin: laptop, task card, project brief, profil kolaborator, dan portfolio artifact.
- Hindari komposisi terlalu padat dengan kartu yang tidak mempunyai fungsi.
- Jangan menampilkan metrik palsu seperti “10.000 mahasiswa aktif” tanpa data aktual.

### 22.4 Section landing

1. Hero.
2. Masalah yang diselesaikan.
3. Cara kerja tiga atau empat langkah.
4. Kelompok pengguna.
5. Modul utama yang disusun dalam kartu ringkas.
6. Contoh use case yang masuk akal untuk kampus.
7. Penjelasan keamanan, privasi, dan status pilot.
8. CTA akhir.
9. Footer dengan kontak, kebijakan privasi, syarat penggunaan, bantuan, dan informasi legal.

### 22.5 Landing page responsive

- Hero ponsel memakai satu adegan kampus. Pada desktop, teks dan contoh alur Studio AI dapat tampil berdampingan.
- Lebar teks dan posisi potongan foto menyesuaikan ruang yang tersedia.
- CTA utama lebar cukup untuk disentuh.
- Nav mobile berubah menjadi menu yang dapat dibuka/tutup dengan tombol berlabel.

## 23. Landing page mobile dan onboarding

### 23.1 Referensi komposisi

`image(1).png` memperlihatkan dua layar ponsel dalam satu presentasi: layar pengenalan di kiri dan layar aplikasi utama di kanan. Untuk produk sebenarnya, konsep ini diterjemahkan menjadi dua halaman terpisah, bukan menumpuk dua layar dalam satu viewport mobile.

### 23.2 Halaman pengenalan

- Latar foto/ilustrasi bertema kerja kolaboratif.
- Logo jelas pada area atas.
- Headline dengan satu frasa tebal sebagai emphasis.
- Deskripsi singkat yang menyatakan manfaat.
- CTA primer yang lebar di bagian bawah.
- Kontras teks dijaga dengan overlay yang konsisten.

### 23.3 Dashboard mobile

- Header sapaan dan avatar.
- Ringkasan jadwal/aktivitas atau proyek aktif.
- Kartu proyek penting.
- Kesempatan yang relevan.
- Aktivitas tim.
- Rekomendasi kolaborator.
- Navigasi bawah.

### 23.4 Adaptasi konten

Contoh fitness di gambar referensi tidak diadopsi sebagai fitur. Konsep “Training Plan” diganti menjadi “Project Plan” atau “Aktivitas Proyek”. Kartu latihan diganti menjadi kartu kebutuhan proyek, task, atau calon kolaborator.

## 24. Login desktop

### 24.1 Referensi

`image(2).png` memperlihatkan halaman autentikasi dua kolom: bidang visual di kiri dan form sign-in di kanan. Visual karakter 3D pada referensi tidak disalin; gunakan artwork orisinal yang menggambarkan kolaborasi, proyek, skill, atau jaringan.

### 24.2 Komposisi

- Container penuh dengan margin terukur.
- Pada desktop, ilustrasi proyek berada di kiri dan formulir di kanan. Pada ponsel, tiket proyek tampak di balik lembar formulir.
- Formulir mempunyai lebar baca yang terbatas. Pada layar kecil, tepinya mengikuti lebar perangkat dengan ruang untuk papan ketik.
- Link daftar berada dekat judul/form, bukan di lokasi yang sulit ditemukan.

### 24.3 Hierarki form

1. Judul “Masuk ke KOLABRIVA”.
2. Kalimat pendukung.
3. Label dan isian alamat surel.
4. Label kata sandi.
5. Isian sandi dengan tombol untuk menampilkan atau menyembunyikannya.
6. Pilihan untuk mengingat sesi.
7. Tautan pemulihan sandi.
8. Tombol utama “Masuk”.
9. Pemisah metode masuk.
10. Tombol “Lanjutkan dengan Google”.
11. Link ke pendaftaran.
12. Link syarat dan privasi.

### 24.4 State login

- Default.
- Input focus.
- Invalid email.
- Password required.
- Authentication loading.
- Incorrect credentials.
- Account unverified.
- Account suspended.
- Network error.
- Session success.

Pesan kesalahan harus membantu tanpa mengungkap apakah email tertentu terdaftar secara tidak perlu. Gunakan pesan generik pada proses reset password untuk mencegah account enumeration.

## 25. Login mobile

### 25.1 Referensi

`image(2).webp` menunjukkan form login/register yang berada pada bagian bawah/foreground, dengan elemen grafis utama di belakang panel. Referensi tersebut juga memuat teks “Welcome to Japan”; teks dan tema Jepang itu tidak diadopsi.

### 25.2 Adaptasi KOLABRIVA

- Background memperlihatkan abstraksi workspace proyek: lapisan kartu profil, task, dan proyek.
- Form berada pada glass sheet di foreground.
- Brand dan pesan singkat tampil pada bagian atas yang tetap terbaca.
- Form memiliki lebar hampir penuh, margin aman, dan tidak terpotong oleh keyboard.
- Tombol Google full-width dan tidak terpotong menjadi dua baris.
- Keyboard tidak menutupi CTA utama; halaman dapat scroll saat keyboard terbuka.

### 25.3 Perilaku

- Panel form boleh memiliki radius besar.
- Fokus input memindahkan viewport jika diperlukan.
- Tombol password visibility tetap memiliki ukuran target yang cukup.
- Error ditampilkan tepat di bawah input terkait.
- Tombol submit menampilkan loading dan mencegah pengiriman ganda.

## 26. Register desktop dan mobile

### 26.1 Tujuan

Mengumpulkan data secukupnya untuk membuat akun dan membentuk profil dasar tanpa membuat proses pendaftaran terlalu panjang.

### 26.2 Field awal

- Nama tampilan.
- Email.
- Password.
- Konfirmasi password.
- Kode undangan pilot, jika mode pilot mengharuskannya.
- Persetujuan syarat layanan.
- Pernyataan privasi.

Jangan meminta nomor induk mahasiswa, nomor telepon, alamat, tanggal lahir, atau data sensitif pada form pertama kecuali benar-benar diperlukan, ada dasar pemrosesan, dan pengguna diberi penjelasan.

### 26.3 Password

- Minimal panjang sesuai policy aplikasi; starter mengarahkan minimal 12 karakter.
- Jangan mensyaratkan pola rumit yang mendorong password mudah ditebak seperti `Password123!`.
- Cek password umum/bocor melalui mekanisme yang tidak mengirim plaintext ke layanan sembarangan.
- Simpan dengan algoritma password hashing yang kuat.
- Password tidak pernah dikirim ulang ke user atau dicatat dalam log.

### 26.4 Setelah daftar

1. Akun dibuat.
2. Email verifikasi dikirim.
3. UI menjelaskan langkah berikutnya.
4. Pengguna dapat meminta kirim ulang dengan rate limit.
5. Setelah verifikasi, pengguna melengkapi profil dasar.
6. Status keanggotaan kampus tetap dipisahkan dari email verification.

### 26.5 Register dengan Google

- Alur OAuth harus memakai state/nonce yang valid.
- Callback diverifikasi server-side.
- Jangan menerima `google_id` dari input browser sebagai bukti autentikasi.
- Tautkan akun existing melalui proses aman.
- Jika email Google belum terverifikasi atau claim tidak sesuai, jangan melanjutkan tanpa aturan verifikasi yang tepat.
- Tampilkan pilihan persetujuan sebelum membuat akun baru.

## 27. Reset password

- Form meminta email.
- Respons harus generik untuk mencegah enumerasi akun.
- Token reset berumur terbatas.
- Token satu kali pakai.
- Link tidak boleh dicatat utuh ke log analytics.
- Form password baru memvalidasi policy yang sama.
- Setelah reset, cabut session/token aktif sesuai kebijakan keamanan.
- Kirim notifikasi perubahan password.

## 28. Email verification

- Jelaskan manfaat dan konsekuensi verifikasi.
- Tautan bersifat signed dan mempunyai masa berlaku.
- Aksi resending dibatasi.
- Status email tidak sama dengan status mahasiswa terverifikasi.
- Jika link expired, pengguna dapat meminta link baru.
- Jangan memaksa pengguna mengulang seluruh proses register setelah email verification berhasil.

## 29. Dashboard desktop

### 29.1 Referensi visual

`image(1).webp` menjadi acuan navigasi samping dan kisi kartu di layar lebar. `image(1).png` menjadi acuan agenda, kanvas polos, dan navigasi ponsel. Metrik berasal dari kegiatan proyek kampus.

### 29.2 Struktur layout

- Navigasi utama berada di kiri. Bilah atas tetap terlihat ketika halaman digulir.
- Kolom pencarian memanjang di dalam bilah atas. Hasil proyek dan teman muncul tepat di bawah isian.
- Kisi desktop memuat tiga kolom dengan kartu Studio AI, proyek fokus, agenda, dan aktivitas. Tablet membagi konten dalam dua kolom.
- Kartu memiliki baseline alignment dan jarak konsisten.
- Konten tidak ditarik melebar hanya untuk mengisi ruang.

### 29.3 Widget prioritas dashboard

1. Greeting dan konteks pengguna.
2. Studio AI untuk rancangan proyek, peran tim, dan tugas.
3. Proyek aktif, progres, serta peluang yang cocok.
4. Pengajuan yang menunggu.
5. Task mendatang.
6. Aktivitas terbaru.
7. Rekomendasi orang/proyek.
8. Kelengkapan profil.

Jangan menampilkan virtual card, balance, total spending, atau data pembayaran jika fitur pembayaran belum dibangun.

### 29.4 Urutan tampilan dasbor

1. Sapaan, pencarian, dan kontrol akun di bilah atas.
2. Studio AI dengan pilihan untuk memulai rancangan proyek, pembagian peran, atau perencanaan tugas.
3. Agenda tujuh hari, proyek fokus, dan ringkasan aktivitas sesuai ruang yang tersedia.
4. Akses ke proyek, teman, pengajuan, portofolio, dan notifikasi.
5. Daftar proyek terbaru dengan tautan ke ruang proyek.

Jumlah kartu pada viewport awal dibatasi agar hierarki jelas. Pengguna dapat scroll untuk konten sekunder.

### 29.5 Data dashboard

Semua metrik harus dihitung dari data yang tersedia dan memiliki definisi. Contoh:

- “Proyek aktif” berarti proyek yang statusnya active dan user adalah anggota.
- “Task selesai” berarti task status done.
- “Menunggu review” berarti pengajuan yang belum diputuskan.
- “Portofolio terverifikasi” berarti rekam yang benar-benar memiliki confirmed_at/verified status yang sah.

Jangan menggunakan data demo pada production.

## 30. Dashboard mobile

### 30.1 Struktur

- Header berisi sapaan, avatar, dan notifikasi.
- Kartu highlight utama.
- Ringkasan aktivitas/proyek.
- Section peluang.
- Section orang yang mungkin cocok.
- Section aktivitas tim.
- Bottom navigation fixed tetapi tidak menutupi konten.

### 30.2 Kartu mobile

- Kartu dapat ditumpuk satu kolom atau carousel horizontal jika item memang sejenis.
- Jangan menyajikan terlalu banyak carousel berbeda pada satu halaman.
- Kartu harus memiliki heading singkat, metadata yang dapat discan, dan CTA yang jelas.
- Scroll horizontal harus memiliki affordance dan tetap dapat digunakan dengan keyboard/screen reader bila applicable.

### 30.3 Bottom navigation

Maksimal lima item. Rekomendasi:

- Home.
- Explore.
- Create (aksi pusat).
- People.
- Profile/More.

Notifications dapat berada pada header. Jika data usage menunjukkan notifikasi adalah tujuan harian yang sangat dominan, uji alternatif navigasi melalui riset.

### 30.4 Safe area

Gunakan padding `env(safe-area-inset-bottom)` untuk perangkat dengan home indicator. Pastikan modal, toast, dan bottom bar tidak menutupi CTA.

## 31. Explore Projects page

- Search bar.
- Filter button.
- Kategori ringkas.
- Sort menu.
- List/grid proyek.
- Paginasi atau infinite loading dengan batas jelas.
- Empty, loading, error, offline, dan no-result state.
- Detail proyek melalui halaman terpisah atau drawer pada desktop; mobile menggunakan full-screen detail atau sheet yang sesuai.

Jangan membuat filter terlalu banyak pada panel pertama. Gunakan progressive disclosure dan tombol reset filter.

## 32. Find People page

- Search people.
- Filter skill/fakultas/minat.
- Kartu orang.
- Status koneksi.
- Permintaan koneksi yang masuk.
- Rekomendasi kolaborator.
- Empty state yang mengundang pengguna melengkapi profil.

Jangan menampilkan jumlah follower atau leaderboard sebagai pusat nilai jika tidak relevan dengan tujuan kolaborasi.

## 33. My Projects page

Tab yang disarankan:

- Semua.
- Saya kelola.
- Saya ikuti.
- Menunggu keputusan.
- Selesai.

Setiap item menampilkan peran pengguna, status, progres, deadline, dan tindakan berikutnya.

## 34. Project detail page

Detail proyek memiliki heading, status, owner, ringkasan, skill, jenis kompensasi, deadline, kebutuhan anggota, ruang lingkup, deliverables, dan CTA.

Pada proyek berbayar, tampilkan pernyataan apakah pembayaran difasilitasi oleh KOLABRIVA atau disepakati di luar platform. Pada starter MVP, pembayaran tidak difasilitasi.

## 35. Workspace page

Desktop:

- Header proyek dan status.
- Tab Overview, Tasks, Discussion, Members, Files (jika upload aman sudah tersedia).
- Sidebar detail dengan deadline dan anggota.

Mobile:

- Header ringkas.
- Tab horizontal atau menu bagian.
- Task list bertumpuk.
- Form komentar tidak menutupi konten.

Gunakan label aksi yang spesifik seperti “Tandai selesai”, “Minta revisi”, “Undang anggota”, dan “Konfirmasi proyek selesai”.

## 36. Portfolio page

- Ringkasan profil.
- Skill yang ditampilkan.
- Project records.
- Karya personal.
- Pengalaman organisasi.
- Kontrol visibility.
- Tombol preview profil publik.
- Tombol export jika fitur sudah tersedia.

Jangan mencampurkan semua pengalaman ke satu label “terverifikasi”. Tampilkan asal bukti dan siapa yang melakukan konfirmasi.

## 37. AI Copilot page

- Header yang menjelaskan tugas AI.
- Prompt starter yang spesifik.
- Conversation history.
- Kolom pertanyaan berada di atas tombol kirim. Keduanya sama lebar. Tinggi kolom bertambah dari 68 hingga 136 piksel sesuai panjang teks, kemudian isi kolom dapat digulir.
- Indikator proses.
- Tombol stop/cancel jika didukung.
- Jawaban dengan format yang mudah disalin.
- Tombol “Gunakan sebagai draft” yang memerlukan konfirmasi.
- Peringatan privasi dan batas akurasi.

Tidak boleh menampilkan AI seolah mempunyai akses ke semua data kampus atau internet jika tidak diintegrasikan secara nyata.

## 38. Notifications page

- Tab semua/belum dibaca jika jumlah memerlukan filter.
- Group berdasarkan tanggal.
- Icon konsisten.
- Judul dan deskripsi ringkas.
- Waktu relatif dan tanggal absolut pada detail.
- Tombol mark as read.
- Tombol mark all read dengan konfirmasi jika berdampak luas.
- Pengaturan suara/push.
- Empty state dengan penjelasan.

## 39. Settings page

Kelompok pengaturan:

1. Appearance.
2. Liquid Glass.
3. Accessibility.
4. Notifications.
5. Privacy.
6. Account security.
7. Connected accounts.
8. Help and support.
9. About and legal.

Jangan mencampurkan setting tampilan dengan penghapusan akun atau pengaturan keamanan di satu daftar panjang tanpa grouping.

## 40. Modal, drawer, sheet, toast, dan tooltip

### 40.1 Modal desktop

- Gunakan untuk tugas yang memerlukan fokus, seperti konfirmasi destruktif atau form pendek.
- Memiliki judul dan konteks.
- Tombol close berada di tempat yang konsisten.
- Klik area backdrop menutup hanya jika aman dan tidak sedang submit.
- Escape menutup modal bila tidak ada operasi kritikal yang sedang berlangsung.
- Fokus ditahan di dalam modal dan dikembalikan ke pemicu setelah ditutup.

### 40.2 Bottom sheet mobile

- Cocok untuk pilihan ringkas, filter, dan detail sekunder.
- Tidak digunakan untuk form panjang yang lebih baik di halaman penuh.
- Tinggi sheet mengikuti konten dan batas viewport.
- Header dan close tetap mudah ditemukan.
- Area gesture tidak mengganggu input.

### 40.3 Toast

- Untuk konfirmasi non-kritis.
- Tidak memuat tindakan penting yang cepat hilang.
- Dapat di-dismiss.
- Durasi cukup untuk membaca.
- Tidak menumpuk hingga menutupi konten utama.
- Error validasi field harus ditampilkan dekat field, bukan hanya toast.

### 40.4 Tooltip

- Hanya untuk penjelasan tambahan.
- Informasi esensial harus tetap terlihat tanpa hover.
- Tooltip dapat dipicu keyboard/focus dan touch alternatif.

### 40.5 Loading overlay

- Jangan menutup seluruh UI untuk permintaan kecil.
- Gunakan skeleton untuk struktur konten saat loading.
- Saat formulir dikirim, pertahankan ukuran tombol, tampilkan status tindakan melalui teks, dan cegah pengiriman ganda. Kerangka pemuatan mengikuti letak konten yang sedang diambil.
- Tampilkan progress nyata untuk proses panjang jika provider dapat memberikan status.

---

# BAGIAN IV. SISTEM DESAIN DAN STANDAR UX

## 41. Prinsip desain visual

KOLABRIVA menggunakan pendekatan **premium liquid glass** dengan dua mode tema. Efek glass harus terasa kuat dan terlihat sebagai ciri visual, tetapi semua teks, angka, input, status, dan tindakan tetap mudah dibaca.

Desain bukan sekadar membuat seluruh elemen transparan. Permukaan kaca memiliki hierarki material:

- Background ambient: lapisan gradasi atau artwork yang sangat lembut.
- Glass surface: kartu dengan transparansi, blur, saturasi, border tipis, dan highlight.
- Strong glass: panel utama, modal, navigasi, atau form yang membutuhkan kontras lebih tinggi.
- Solid surface: area input penting, teks, badge status, dan elemen yang membutuhkan kontras stabil.

Gunakan glass secara bertingkat. Jika semua elemen memakai transparansi sama, halaman kehilangan hierarki dan terlihat seperti kumpulan kotak kabur.

## 42. Pemetaan lima gambar referensi asli

### 42.1 `image.webp` - referensi material Liquid Glass

Ciri yang diambil:

- Empat kartu transparan yang melayang.
- Background biru lembut dan terang.
- Efek depth, refraksi, blur, dan pantulan.
- Garis border tipis dengan highlight di bagian atas.
- Sudut kartu membulat.
- Sebagian kartu memiliki permukaan lebih berwarna daripada lainnya.

Penerapan KOLABRIVA:

- Card rekomendasi proyek.
- Kartu insight atau ringkasan aktivitas.
- Kartu profil kolaborator.
- Panel AI dan ringkasan proyek.
- Overlay modal dan popover.

Jangan menempatkan seluruh data ke kartu semi-transparan. Teks penting dapat memakai bidang solid atau strong-glass agar tetap terbaca.

### 42.2 `image(1).png` - referensi komposisi mobile

Ciri yang diambil:

- Presentasi dua layar ponsel dalam satu gambar.
- Layar kiri memiliki headline besar, deskripsi pendek, visual penuh, dan CTA bawah.
- Layar kanan memiliki sapaan, tanggal/agenda, kartu utama, daftar kartu sekunder, dan bottom navigation mengambang.
- Permukaan UI terang, rounded, dan memiliki kontras visual yang jelas.

Penerapan KOLABRIVA:

- Layar onboarding/landing mobile memakai struktur headline, deskripsi, visual kolaborasi, dan CTA.
- Home mobile memakai sapaan, ringkasan aktivitas, project card utama, peluang lain, dan bottom navigation.
- Istilah fitness seperti Training Plan, Exercise Process, dan workout tidak dipakai.
- Ganti dengan Project Plan, Active Project, Upcoming Tasks, Opportunity Picks, dan Find Collaborators.

Dua layar dalam referensi bukan berarti dua layar harus tampil bersamaan di aplikasi. Itu adalah dua komposisi terpisah yang ditunjukkan berdampingan dalam materi desain.

### 42.3 `image(1).webp` - referensi dashboard desktop

Ciri yang diambil:

- Area dashboard luas dengan sidebar kiri.
- Top header berisi navigasi dan utility.
- Judul halaman besar.
- Grid kartu dengan proporsi berbeda tetapi rapi.
- Kartu utama lebih besar, disertai panel metrik/aktivitas.
- Banyak white space yang menjaga fokus.

Penerapan KOLABRIVA:

- Navigasi samping pada desktop dan tablet. Navigasi bawah pada ponsel.
- Topbar untuk search, notifikasi, bantuan, dan profil.
- Kartu hero untuk proyek aktif atau peluang penting.
- Kartu aktivitas dan metrik yang benar-benar berasal dari data.
- Widget pencarian orang dan peluang.
- Tidak menggunakan virtual card, balance, total spent, atau crypto illustration karena tidak relevan.

### 42.4 `image(2).webp` - referensi login mobile

Ciri yang diambil:

- Satu layar mobile.
- Brand dan pesan sambutan pada area atas.
- Elemen grafis bulat/abstrak di belakang form.
- Panel form foreground dengan permukaan terang.
- Input berbentuk pill/rounded.
- Tombol utama lebar.
- Social login berada di area yang mudah ditemukan.

Penerapan KOLABRIVA:

- Teks “Welcome to KOLABRIVA” dan pesan tentang proyek/kolaborasi.
- Artwork abstrak di belakang berupa lapisan project board, profile card, atau glass orb.
- Form login berada di foreground dengan glass sheet.
- Tidak menggunakan tema Jepang, teks Welcome to Japan, bendera Jepang, atau social network icons yang tidak diintegrasikan.
- Tombol Google saja jika provider Google OAuth benar-benar dikonfigurasi.

### 42.5 `image(2).png` - referensi login desktop

Ciri yang diambil:

- Dua kolom.
- Panel visual di kiri dengan ilustrasi besar.
- Panel form sign-in di kanan.
- Form lebar sedang dan tidak memenuhi seluruh layar.
- Social login ditempatkan sebelum email/password.

Penerapan KOLABRIVA:

- Ilustrasi proyek dan panel formulir tampil berdampingan di desktop. Ponsel menempatkan lembar formulir di depan tiket proyek.
- Formulir memuat surel, sandi, akses pemulihan, tombol Google, serta tautan pendaftaran dalam urutan yang konsisten.
- Jangan menggunakan karakter/mascot dari gambar referensi.
- Jangan menyalin logo merek referensi.

## 43. Liquid Glass - parameter visual

Pengguna dapat menyesuaikan efek glass pada pengaturan. Kontrol harus mempunyai label, nilai, dan preview langsung.

### 43.1 Parameter

| Parameter | Rentang awal | Default yang disarankan | Efek |
|---|---:|---:|---|
| Glass strength | 0-100 | 68 | Mengatur intensitas visual/refraction dan saturasi |
| Blur | 0-40 px | 24 px | Mengatur tingkat blur background |
| Transparency | 20-90% | 58% | Mengatur opacity material glass |
| Brightness | 70-130% | 105% | Mengatur luminance permukaan |
| Saturation | 100-180% | 150-160% | Mengatur intensitas warna background yang terlihat |

Rentang merupakan rancangan UI, bukan nilai yang wajib dipaksakan ke semua perangkat. Jika browser tidak mendukung `backdrop-filter`, tampilkan fallback surface dengan opacity lebih tinggi.

### 43.2 Glass strength

- 0: permukaan hampir solid, blur minimal.
- 25: subtle glass.
- 50: medium glass.
- 70: strong liquid glass.
- 85: very strong glass, tetapi kontras tetap diuji.
- 100: maksimal secara visual, tidak dijadikan default.

Nilai strength dapat memengaruhi beberapa CSS variables sekaligus, tetapi jangan membuat slider menurunkan kontras teks di bawah standar.

### 43.3 Blur

- Blur rendah untuk perangkat dengan performa terbatas.
- Blur sedang untuk kartu utama.
- Blur tinggi hanya pada panel tertentu seperti overlay atau hero card.
- Jangan menerapkan blur berat pada setiap elemen dalam halaman panjang.
- Pada reduced motion/performance mode, kurangi efek bergerak dan blur ambient.

### 43.4 Transparency

- Transparansi disetel per material.
- Form input tetap mempunyai latar cukup solid.
- Text layer tidak boleh transparan.
- Kontrol kontras harus dievaluasi pada setiap background yang diizinkan.
- Nilai user tidak boleh menghilangkan outline/focus ring.

### 43.5 Brightness

- Light mode: brightness mengatur highlight permukaan, bukan membuat putih menyilaukan.
- Dark mode: brightness tidak boleh membuat kartu terlihat seperti light mode yang hanya diredupkan.
- Sediakan batas internal agar teks normal tetap kontras.

### 43.6 Preview setting

Preview harus menggambarkan komponen yang sesungguhnya, misalnya satu project card, satu person card, dan satu modal mini. Preview tidak boleh berupa gambar statis yang tidak bereaksi terhadap slider.

Tombol:

- Reset to recommended.
- Apply.
- Cancel jika perubahan belum diterapkan.

Preferensi disimpan per user setelah login. Sebelum login, preferensi dapat tersimpan lokal pada perangkat, bukan sebagai data sensitif.

## 44. Light mode palette

Arah palet light mode mengacu pada biru langit dan lavender yang lembut, seperti referensi visual.

Token awal yang dapat ditinjau:

| Token | Nilai awal |
|---|---|
| `--bg` | `#EDF2F9` |
| `--bg-2` | `#E6EDF7` |
| `--surface` | `rgba(255,255,255,.58)` |
| `--surface-strong` | `rgba(255,255,255,.78)` |
| `--text` | `#142238` |
| `--muted` | `#596B82` |
| `--brand` | `#477EF4` |
| `--brand-2` | `#7E8FF6` |
| `--cyan` | `#81D8E9` |
| `--success` | `#2CAE83` |
| `--warning` | `#E1A546` |
| `--danger` | `#DD6678` |

Aksen warna bukan dekorasi bebas. Gunakan secara konsisten:

- Brand blue: primary action/link.
- Lavender: secondary accent/gradient.
- Cyan: informational accent.
- Green: success/status aktif.
- Amber: warning/menunggu.
- Red: error/danger/destructive.

Jangan menggunakan semua warna aksen pada satu kartu tanpa alasan.

## 45. Dark mode palette

Dark mode harus memiliki palet yang dirancang secara mandiri, bukan hanya membalik warna.

| Token | Nilai awal |
|---|---|
| `--bg` | `#0A1322` |
| `--bg-2` | `#101D31` |
| `--surface` | `rgba(24,39,61,.62)` |
| `--surface-strong` | `rgba(28,45,70,.86)` |
| `--text` | `#EDF4FF` |
| `--muted` | `#A1B2C8` |
| `--subtle` | `#778DA9` |
| `--brand` | `#83A8FF` |
| `--brand-2` | `#A79BFF` |
| `--cyan` | `#5FC6DD` |
| `--success` | `#4AC89E` |
| `--warning` | `#F0BB65` |
| `--danger` | `#F17E91` |

Pastikan glass surface tetap memiliki garis pemisah yang terlihat. Hindari opacity terlalu rendah hingga kartu menyatu dengan background.

## 46. Typography system

Tipografi produk sesuai arahan pemilik pada 11 Desember 2026:

- Display dan body menggunakan Plus Jakarta Sans variabel (200-800).
- Halaman, formulir, dialog, toast, dan tombol memakai keluarga yang sama. Font WOFF2 dan lisensi OFL berada di server/public/assets/fonts.
- Fallback: system-ui/sans-serif.

Jenis font dapat diganti setelah lisensi, performa, dan readability diperiksa.

### 46.1 Skala desktop

| Peran | Ukuran target | Line height |
|---|---:|---:|
| Display hero | 48-64 px | 1.05-1.15 |
| Page title | 30-36 px | 1.15-1.25 |
| Section heading | 22-28 px | 1.2-1.3 |
| Card heading | 16-20 px | 1.25-1.4 |
| Body | 14-16 px | 1.45-1.65 |
| Caption | 12-13 px | 1.4-1.5 |
| Overline | 10-11 px | 1.3-1.4 |

### 46.2 Skala mobile

| Peran | Ukuran target |
|---|---:|
| Hero display | 34-44 px |
| Page title | 24-30 px |
| Section heading | 19-23 px |
| Card heading | 15-18 px |
| Body | 14-16 px |
| Caption | 12-13 px |

Jangan memakai ukuran 8-10 px untuk informasi penting. Label sangat kecil hanya untuk metadata sekunder dan tetap harus terbaca.

### 46.3 Tipografi dan alignment

- Body copy panjang rata kiri.
- Center alignment hanya untuk pesan singkat atau empty state yang sesuai.
- Angka statistik menggunakan tabular numerals.
- Heading tidak boleh terlalu panjang dalam satu baris pada mobile.
- Jangan membuat semua teks bold.
- Hindari letter spacing ekstrim pada paragraf.

## 47. Spacing dan layout grid

Spacing system berbasis kelipatan 4 px.

| Token | Nilai |
|---|---:|
| `space-1` | 4 px |
| `space-2` | 8 px |
| `space-3` | 12 px |
| `space-4` | 16 px |
| `space-5` | 20 px |
| `space-6` | 24 px |
| `space-8` | 32 px |
| `space-10` | 40 px |
| `space-12` | 48 px |
| `space-16` | 64 px |

### 47.1 Desktop

- Konten ruang kerja dibatasi hingga 1320 px di luar bilah samping. Rentang baca formulir menyesuaikan jumlah kelompok isian.
- Bilah samping berlabel menampung tujuan ruang kerja. Bilah atas berisi pencarian dan akses cepat.
- Main content padding 32-48 px.
- Column gap 20-28 px.
- Section gap 28-40 px.
- Grid menggunakan minmax agar kartu tidak terlalu kecil.

### 47.2 Tablet

- Rel navigasi ringkas menampilkan ikon yang mempunyai nama aksesibel.
- Main content padding 20-28 px.
- Bagian utama dapat berbagi dua kolom. Agenda tetap menampilkan tujuh tanggal.
- Hindari memaksa 3-4 kolom pada tablet portrait.

### 47.3 Mobile

- Horizontal padding 16-20 px.
- Card gap 12-16 px.
- Section gap 24-32 px.
- Satu kolom sebagai default.
- Horizontal scrolling hanya untuk komponen yang secara alami berupa carousel.
- CTA utama tidak terpotong atau berada di bawah bottom navigation.

## 48. Radius, border, shadow, dan depth

| Elemen | Radius target |
|---|---:|
| Input | 12-16 px |
| Tombol | 12-16 px |
| Small card | 16 px |
| Standard card | 20-24 px |
| Large panel | 24-30 px |
| Modal desktop | 20-28 px |
| Bottom sheet | 24-28 px di bagian atas |
| Avatar | 50% |
| Badge | pill |

Gunakan shadow berlapis tetapi lembut. Shadow tidak boleh menjadi satu-satunya pembeda antarkomponen.

Border pada glass surface menggunakan warna putih/terang atau garis kontras sesuai tema. Jangan menambahkan outline tebal ke semua kartu.

## 49. Icons dan komponen

- Gunakan satu keluarga ikon yang konsisten.
- Satu ikon harus memiliki makna yang stabil di seluruh halaman.
- Aksi abstrak harus memakai icon + label.
- Ikon dekoratif tidak diberi tooltip jika tidak interaktif.
- Ikon interaktif harus memiliki accessible name.
- Jangan mencampur outline, filled, 3D, dan emoji secara acak.

Ukuran target:

- 16 px: inline metadata.
- 18-20 px: aksi kontrol.
- 22-24 px: navigasi mobile.
- 28-32 px: ilustrasi kecil atau empty state.

## 50. Buttons dan interaction states

Setiap tombol mempunyai:

- Default.
- Hover (pointer capable).
- Focus-visible.
- Active/pressed.
- Disabled.
- Loading.
- Success atau error feedback jika relevan.

CTA utama memiliki satu gaya konsisten. Tombol secondary tidak boleh lebih menarik perhatian daripada primary action pada konteks yang sama.

### 50.1 Target sentuh

Sasaran minimum adalah area interaksi sekitar 44 × 44 CSS px untuk kontrol utama, dan ikuti kriteria WCAG 2.2 yang relevan untuk target size. Jika tombol visual lebih kecil, area hit target dapat diperluas tanpa membuat layout kacau.

### 50.2 Hover

- Hover mengubah border, shadow, warna, atau elevasi secara ringan.
- Jangan mengubah ukuran komponen sampai memindahkan elemen lain.
- Jangan membuat informasi penting hanya muncul saat hover.
- Pada touch device, hover state tidak menjadi satu-satunya affordance.

### 50.3 Active

- Active state memberi feedback bahwa input diterima.
- Gunakan scale sangat kecil atau perubahan permukaan.
- Jangan membuat tombol seperti tenggelam jauh.
- Cegah double submit di backend maupun frontend.

## 51. Motion dan animation system

Motion harus mendukung pemahaman hubungan antarlayar, bukan sekadar membuat UI tampak hidup.

### 51.1 Durasi rekomendasi

| Jenis | Durasi awal |
|---|---:|
| Press feedback | 80-140 ms |
| Hover transition | 120-180 ms |
| Small popover | 140-200 ms |
| Modal/bottom sheet | 180-260 ms |
| Page transition | 180-300 ms |
| Decorative slow movement | 6-12 detik, hanya bila tidak mengganggu |

Nilai ini adalah starting point dan harus diuji pada perangkat nyata.

### 51.2 Easing

- UI enter: ease-out.
- UI exit: ease-in.
- Reversible surface: ease-in-out.
- Hindari bouncing berulang pada komponen profesional.

### 51.3 Motion yang tidak diperbolehkan

- Flashing cepat.
- Parallax berat yang memicu motion sickness.
- Auto-playing video bersuara.
- Animasi infinite pada elemen penting.
- Loading animation yang menyembunyikan error sebenarnya.

### 51.4 Reduced motion

Saat `prefers-reduced-motion` aktif:

- Matikan ambient floating.
- Matikan parallax.
- Kurangi transform/transitions.
- Pertahankan perubahan state secara instan atau fade minimal.
- Jangan menghilangkan feedback yang penting.

## 52. UX laws - penerapan praktis

### 52.1 Jakob's Law

Pengguna membawa ekspektasi dari situs yang biasa digunakan. KOLABRIVA mengikuti pola umum untuk search, login, navigation, tab, modal, filter, dan tombol.

Penerapan:

- Logo menuju Home.
- Search dapat diakses konsisten.
- Form menggunakan label yang jelas.
- Tombol submit berada di akhir form.
- Browser back tidak rusak oleh routing.
- Status proyek menggunakan pola yang familiar.

### 52.2 Fitts's Law

Target aksi penting harus mudah dicapai dan cukup besar.

Penerapan:

- Tombol “Ajukan diri” lebih besar daripada aksi sekunder.
- Bottom navigation memiliki hit area cukup.
- Tombol close modal tidak terlalu kecil.
- Jarak antaraksi berbahaya dibuat cukup jauh.
- Primary CTA tidak ditempatkan terlalu jauh dari informasi yang menjelaskan tindakan tersebut.

### 52.3 Hick's Law

Terlalu banyak pilihan memperlambat keputusan.

Penerapan:

- Filter tingkat awal dibatasi.
- Kategori utama sekitar 5-6 opsi, dengan “lainnya” jika diperlukan.
- Menu tambahan dikelompokkan.
- Form tidak menampilkan semua setting sekaligus.
- Detail lanjutan muncul setelah pengguna memilih konteks.

### 52.4 Miller's Law

Kapasitas memori kerja terbatas dan tidak boleh dibebani daftar panjang.

Penerapan:

- Form dibagi menjadi bagian.
- Data profil dibuat bertahap.
- Brief proyek memiliki section ringkas.
- Stepper menunjukkan tahapan jika proses panjang.
- Jangan mengandalkan pengguna mengingat informasi di modal sebelumnya.

### 52.5 Law of Proximity

Elemen yang berkaitan harus diletakkan berdekatan.

Penerapan:

- Label dekat input.
- Helper text dekat field.
- Error dekat field terkait.
- Deadline dekat status proyek.
- Nama anggota dekat perannya.
- Kontrol glass berada di kelompok Appearance.

### 52.6 Parkinson's Law

Alur tugas tidak perlu dibuat lebih lama dari yang dibutuhkan.

Penerapan:

- Buat proyek dengan field minimum.
- Gunakan draft autosave jika aman.
- Tampilkan review sebelum publish.
- Jangan menambahkan langkah konfirmasi yang tidak punya manfaat.
- Deadline dan batas waktu harus faktual, bukan tekanan palsu.

### 52.7 Serial Position Effect

Item awal dan akhir lebih mudah diingat.

Penerapan:

- Aksi utama berada pada awal/akhir area yang tepat.
- Bottom nav menempatkan Home dan Profile/More di posisi familiar.
- CTA penting di hero dan penutup halaman.
- Jangan menempatkan aksi paling penting di antara banyak link sekunder.

### 52.8 Zeigarnik Effect

Pengguna lebih mudah mengingat tugas yang belum selesai.

Penerapan:

- Progress task yang belum selesai ditampilkan.
- Setup profile menunjukkan bagian yang belum lengkap.
- Form panjang memberi progress indicator.
- Pengguna dapat melanjutkan draft.

Jangan menggunakan incomplete tasks untuk membuat pengguna cemas atau memanipulasi streak.

### 52.9 Selective Attention

Pengguna menyaring informasi sesuai tujuan.

Penerapan:

- Setiap halaman mempunyai satu fokus visual utama.
- Badge hanya untuk status bermakna.
- CTA sekunder tidak bersaing dengan CTA primer.
- Data sekunder diringkas.
- Notifikasi promosi tidak bercampur dengan keamanan akun.

## 53. UX mistakes yang wajib dicegah

### 53.1 Copy, do not steal

Ambil pola interaksi, bukan menyalin komposisi pixel, brand, logo, ilustrasi, copy, atau artwork pihak lain. Referensi digunakan sebagai inspirasi desain dan perlu diadaptasi menjadi identitas KOLABRIVA.

### 53.2 Uneven spacing

- Gunakan token spacing.
- Jangan memberi margin manual acak pada komponen yang sama.
- Gunakan auto layout/flex/grid.
- Pastikan section spacing konsisten.

### 53.3 Random font sizes

Gunakan type scale yang didokumentasikan. Jangan menambah 17, 19, 21, 27 px tanpa alasan komponen.

### 53.4 Overcomplicating designs

- Satu kartu memiliki satu tujuan.
- Maksimal satu primary CTA dalam satu konteks.
- Hindari badge, slider, chart, employee card, dan CTA sekunder yang tidak berkaitan dalam satu area.
- Hapus visual yang tidak memberi informasi atau fungsi.

### 53.5 Being too creative

Gunakan pola industri yang telah dipahami pengguna, lalu berikan identitas KOLABRIVA melalui material, warna, ilustrasi, dan bahasa visual.

### 53.6 Forgetting empty states

Setiap halaman harus memiliki empty state yang menyebut:

- Apa yang belum ada.
- Mengapa kosong, jika diketahui.
- Apa yang dapat dilakukan berikutnya.
- Tombol aksi yang relevan.

### 53.7 Not using auto layout

Pada implementasi, gunakan Flexbox/Grid dengan komponen reusable. Hindari absolute positioning untuk layout inti. Absolute position hanya untuk dekorasi atau overlay yang memang membutuhkan posisi relatif.

### 53.8 Hard-to-read alignment

Paragraf dan data yang perlu discan rata kiri. Alignment tengah untuk empty state, hero tertentu, atau pesan pendek.

### 53.9 Overpacking cards

Kartu tidak boleh mengandung semua informasi sekaligus. Tampilkan ringkasan, lalu detail di halaman berikutnya.

### 53.10 Not scaling spacing

Spacing mobile tidak boleh hanya menjadi versi desktop yang diperkecil. Padding, grid, card width, line length, dan posisi CTA harus dirancang ulang untuk mobile.

## 54. UI Do's and Don'ts

| Area | Do | Don't |
|---|---|---|
| Form | Label permanen dan helper dekat field | Hanya placeholder sebagai label |
| Colors | Palet berbeda dan teruji di light/dark | Menyalin palet light ke dark dengan invert |
| Saturation | Aksen terbatas dan konsisten | Semua elemen high-saturation |
| Alignment | Grid dan baseline konsisten | Posisi acak |
| Navigation | Ikon dan label untuk menu abstrak | Ikon tanpa label yang ambigu |
| Content | Heading + ringkasan + metadata | Satu paragraf panjang tanpa struktur |
| Icons | Satu library/style | Mencampur icon set tanpa aturan |
| Options | Label spesifik dan jelas | Tombol OK/Cancel untuk keputusan yang ambigu |
| Glass | Surface bertingkat dengan contrast test | Semua elemen transparan |
| Motion | Feedback halus dan dapat dikurangi | Animasi terus menerus yang mengganggu |
| Empty state | Pesan dan tindakan berikutnya | Layar kosong tanpa arahan |
| Error | Jelaskan cara memperbaiki | Stack trace atau pesan teknis ke pengguna |

## 55. Accessibility requirements

Target rancangan: WCAG 2.2 AA sejauh relevan dan dapat diuji.

- Semua kontrol dapat digunakan dengan keyboard.
- Focus-visible jelas dan tidak tertutup.
- Heading hierarchy semantik.
- Form memiliki label yang dapat dibaca assistive technology.
- Error dihubungkan dengan field.
- Status tidak disampaikan melalui warna saja.
- Kontras teks dan kontrol diperiksa pada kedua tema.
- Zoom 200% tidak menghilangkan fungsi.
- Tidak ada horizontal scroll dua arah pada konten normal di viewport kecil.
- Motion menghormati reduced motion.
- Alternatif teks untuk gambar informatif.
- Decorative images memakai alt kosong.
- Video mempunyai captions jika ada speech.
- Drag and drop memiliki alternatif tombol.
- Keyboard focus tidak terperangkap di luar modal.
- Target interaksi cukup besar dan memiliki jarak.

### 55.1 Glass and accessibility conflict

Liquid Glass berpotensi mengurangi kontras karena background berubah. Untuk mengatasi:

- Tambahkan solid fallback.
- Sediakan high-contrast mode.
- Pastikan text surface dapat dibuat lebih opaque.
- Hindari teks putih di atas gambar tanpa overlay yang stabil.
- Jangan gunakan transparency slider untuk mengubah opacity teks.
- Uji dengan background paling terang dan paling gelap.

## 56. Responsive breakpoints

Breakpoints awal untuk pengujian:

| Nama | Lebar awal | Perilaku |
|---|---:|---|
| Small mobile | 320-359 px | Single column, nav ringkas |
| Standard mobile | 360-430 px | Single column, bottom nav |
| Ponsel lebar | 431-699 px | Ruang kerja beralur vertikal dengan navigasi bawah |
| Tablet | 700-1099 px | Dua kolom dan rel navigasi ringkas |
| Desktop | 1100-1440 px | Kisi tiga kolom dan navigasi samping berlabel |
| Wide desktop | >1440 px | Content max width, jangan stretch berlebihan |

Breakpoints final harus diuji berdasarkan content fit, bukan hanya perangkat populer.

## 57. Browser fallback dan performance visual

- `backdrop-filter` membutuhkan fallback.
- Gradient dan shadow harus tetap tampak wajar tanpa blur.
- Hindari filter blur besar pada banyak node.
- Gunakan transform/opacity untuk animasi jika bisa.
- Hindari layout shift akibat font/image belum memiliki ukuran.
- Gambar memiliki width/height atau aspect-ratio.
- Lazy load gambar di bawah fold.
- Jangan lazy-load logo/hero utama jika menyebabkan blank di initial view.

---

# BAGIAN V. USE CASE DAN ACCEPTANCE CRITERIA PRODUK

## 58. Use case UC-01 - Mahasiswa mencari proyek berbayar

**Aktor utama:** mahasiswa.  
**Tujuan:** menemukan proyek sesuai skill, waktu, dan ekspektasi kompensasi.

### Pra-kondisi

- Akun telah dibuat.
- Email telah diverifikasi.
- Pengguna berada pada tenant yang sah.
- Pengguna telah memilih visibility profil.

### Alur utama

1. Pengguna membuka Explore Projects.
2. Sistem menampilkan proyek yang dapat dilihat oleh pengguna.
3. Pengguna memilih kategori atau memasukkan kata kunci.
4. Pengguna menyaring proyek berdasarkan skill, kompensasi, mode kerja, dan deadline.
5. Pengguna membuka detail proyek.
6. Pengguna membaca ruang lingkup, deliverable, dan ketentuan kompensasi.
7. Pengguna menekan Ajukan Diri.
8. Form meminta pesan singkat dan informasi relevan.
9. Sistem memvalidasi status proyek, batas aplikasi, dan duplikasi pengajuan.
10. Sistem menyimpan aplikasi dengan status pending.
11. Pemilik proyek menerima notifikasi.
12. Pengguna melihat status pengajuan pada My Projects.

### Alur alternatif

- Jika proyek sudah tutup, tombol pengajuan tidak tersedia.
- Jika pengguna telah mengajukan, sistem menampilkan status existing.
- Jika kuota telah penuh, sistem menampilkan status kebutuhan telah terpenuhi.
- Jika terjadi network error, draft pesan tetap dipertahankan pada sisi client dengan batas waktu yang wajar.

### Acceptance criteria

- Pengguna tidak dapat mengajukan dua kali pada proyek yang sama.
- Pengguna tidak dapat mengajukan proyek lintas tenant tanpa izin.
- Respons API tidak memuat data pemilik yang tidak perlu.
- Pengajuan hanya dibuat setelah server memvalidasi state terkini.
- Tombol disabled saat request berlangsung.
- Pengguna menerima feedback berhasil/gagal.

## 59. Use case UC-02 - Mahasiswa mencari teman lintas program studi

**Aktor:** mahasiswa pencari partner.  
**Tujuan:** menemukan mahasiswa lain berdasarkan kebutuhan kolaborasi.

### Alur utama

1. Pengguna membuka Find People.
2. Pengguna memilih tujuan “partner kompetisi”.
3. Pengguna memasukkan skill yang dibutuhkan.
4. Sistem menampilkan profil publik yang sesuai visibility dan tenant.
5. Pengguna membuka detail profil.
6. Pengguna membaca skill, minat, proyek publik, serta availability yang dipilih.
7. Pengguna mengirim permintaan koneksi.
8. Sistem memeriksa block state dan duplicate request.
9. Penerima mendapat notifikasi.
10. Penerima menerima atau menolak permintaan.
11. Status koneksi diperbarui.

### Acceptance criteria

- Email dan nomor telepon tidak ditampilkan pada hasil pencarian.
- Permintaan koneksi tidak dapat dikirim kepada diri sendiri.
- Pengguna tidak dapat mengirim request berulang yang masih pending.
- Block mencegah tindakan sesuai kebijakan.
- Penerima dapat mengabaikan/menolak tanpa harus memberi alasan publik.

## 60. Use case UC-03 - Organisasi mencari kru acara

**Aktor:** organization manager, mahasiswa.  
**Tujuan:** mengisi kebutuhan peran pada acara.

### Alur utama

1. Pengelola organisasi masuk ke dashboard.
2. Pengelola membuat proyek event.
3. Pengelola menetapkan peran seperti desain, foto, video, registrasi, dan dokumentasi.
4. Pengelola menambahkan deadline, waktu acara, mode kerja, dan kompensasi jika ada.
5. Sistem mempublikasikan proyek setelah validasi.
6. Mahasiswa mencari dan mengajukan diri.
7. Pengelola membandingkan kandidat berdasarkan informasi yang relevan.
8. Pengelola menerima kandidat.
9. Sistem membuat membership dan notifikasi.
10. Pengelola membagikan task dan tanggung jawab.
11. Anggota menyelesaikan task.
12. Setelah event, pemilik mengonfirmasi penyelesaian.
13. Rekam kontribusi dibuat.

### Acceptance criteria

- Organization manager hanya mengelola organisasi yang menjadi tanggung jawabnya.
- Hanya owner atau role dengan permission yang dapat menerima kandidat.
- Anggota yang belum menerima undangan tidak masuk sebagai anggota aktif.
- Penyelesaian proyek menghasilkan jejak audit.

## 61. Use case UC-04 - Mahasiswa membangun tim kompetisi

1. Mahasiswa membuat draft proyek kompetisi.
2. AI dapat membantu mengidentifikasi peran yang belum terpenuhi.
3. Pemilik memilih skill yang wajib dan skill opsional.
4. Smart Matching memberi daftar kandidat beserta alasan rekomendasi.
5. Pemilik mengundang kandidat.
6. Kandidat menerima atau menolak undangan.
7. Setelah tim terbentuk, pemilik membagikan task persiapan.
8. Tim bekerja di workspace.
9. Setelah kompetisi, proyek dapat ditutup dan kontribusi direkam.

Acceptance:

- AI tidak mengundang orang secara otomatis.
- Pengguna dapat menolak undangan.
- Skor matching bukan penilaian harga diri atau nilai akademik.
- Sistem tidak menjamin peluang memenangkan kompetisi.

## 62. Use case UC-05 - UMKM memesan pekerjaan kreatif

1. UMKM membuat profil bisnis.
2. Platform memeriksa status bisnis sesuai level trust yang ditentukan.
3. UMKM membuat brief pekerjaan dengan ruang lingkup jelas.
4. UMKM memasukkan anggaran, jadwal, dan deliverable.
5. Mahasiswa mengajukan diri.
6. UMKM memilih kandidat.
7. Para pihak mengonfirmasi kesepakatan ruang lingkup.
8. Pekerjaan dijalankan di workspace.
9. Hasil diserahkan dan diperiksa.
10. Pemilik mengonfirmasi proyek selesai.
11. Kontribusi mahasiswa dicatat.

Catatan risiko:

- Pada MVP belum ada escrow.
- Platform belum menjamin pembayaran.
- Perjanjian kerja, hak cipta, revisi, dan pembayaran harus dijelaskan sebelum pekerjaan dimulai.
- Pengguna tidak boleh diminta membayar biaya pendaftaran kerja kepada pemberi proyek.

## 63. Use case UC-06 - Pemilik proyek menggunakan AI untuk menulis brief

1. Pemilik membuka AI Copilot.
2. Pemilik memasukkan ide dan tujuan.
3. AI mengajukan pertanyaan klarifikasi jika brief belum cukup.
4. AI membuat draft judul, ringkasan, scope, deliverable, skill, timeline, dan risiko.
5. Pemilik mengedit hasil.
6. Pemilik meninjau preview proyek.
7. Pemilik menekan Publish.
8. Backend memvalidasi konten dan menyimpan proyek.

Acceptance:

- Tidak ada publikasi otomatis dari AI.
- Draft AI jelas ditandai sebagai saran.
- Pemilik memeriksa nominal anggaran dan deadline.
- Input yang mencoba meminta data rahasia tidak diikuti.

## 64. Use case UC-07 - AI memecah proyek menjadi tugas

1. Project owner memilih “Bantu pecah menjadi task”.
2. Sistem mengirim konteks minimum dari proyek yang boleh diakses.
3. AI menyarankan task, dependency, estimasi, dan role.
4. Pengguna memeriksa daftar.
5. Pengguna memilih task yang akan ditambahkan.
6. Backend menyimpan task secara eksplisit.

Acceptance:

- AI tidak membuat task tanpa klik konfirmasi.
- Estimasi waktu ditandai sebagai perkiraan.
- Task tidak boleh ditugaskan ke pengguna yang bukan anggota proyek tanpa proses undangan.

## 65. Use case UC-08 - Penyelesaian proyek dan portofolio

1. Pemilik membuka workspace.
2. Sistem menampilkan task yang belum selesai.
3. Pemilik menyelesaikan task atau memberikan alasan pengecualian yang diizinkan.
4. Pemilik memeriksa daftar anggota dan kontribusinya.
5. Pemilik menekan Konfirmasi Proyek Selesai.
6. Sistem menjalankan validasi bisnis dalam transaction.
7. Sistem mengubah status proyek.
8. Sistem membuat portfolio record untuk anggota aktif sesuai rule.
9. Sistem mengirim notifikasi.
10. Mahasiswa memeriksa rekam kontribusi.
11. Mahasiswa dapat menyembunyikan record atau meminta koreksi.

Acceptance:

- Proyek tidak boleh diselesaikan oleh non-owner tanpa delegation.
- Proses idempotent: klik ulang tidak membuat record ganda.
- Portfolio record terkait project dan user dengan unique constraint.
- Audit trail menyimpan siapa yang mengonfirmasi dan kapan.

## 66. Use case UC-09 - Pengguna mengatur tampilan Liquid Glass

1. Pengguna membuka Settings > Appearance.
2. Pengguna memilih Light, Dark, atau System.
3. Pengguna membuka Liquid Glass.
4. Pengguna mengubah Glass Strength.
5. Pengguna melihat preview card.
6. Pengguna mengubah Blur.
7. Pengguna mengubah Transparency.
8. Pengguna mengubah Brightness.
9. Sistem memeriksa batas aksesibilitas internal.
10. Pengguna menerapkan pengaturan.
11. Preferensi tersimpan.

Acceptance:

- Kontrol tidak membuat teks menjadi tidak terbaca.
- Fallback tetap tersedia ketika blur tidak didukung.
- Pengguna dapat reset ke Recommended.
- Setting disinkronkan antar perangkat setelah login.
- Pilihan lokal dapat digunakan sebelum login.

## 67. Use case UC-10 - Notifikasi masuk

1. Trigger event terjadi, seperti undangan proyek.
2. Backend membuat record notifikasi dalam transaction atau after-commit event.
3. User menerima notification record melalui API polling.
4. UI memperbarui badge unread.
5. Jika sound aktif dan browser telah mengizinkan audio, bunyi diputar.
6. Pengguna membuka notification.
7. Notifikasi ditandai sebagai read.
8. Pengguna diarahkan ke proyek/aksi terkait jika akses masih sah.

Acceptance:

- User A tidak dapat menandai notification milik User B.
- Payload notifikasi tidak berisi rahasia.
- Link tujuan diperiksa aksesnya di server.
- Notifikasi yang sudah dibaca tidak kembali menjadi unread tanpa event baru.

## 68. Use case UC-11 - Pengguna melaporkan proyek mencurigakan

1. Pengguna membuka detail proyek.
2. Pengguna menekan Laporkan.
3. Form menampilkan kategori dan keterangan.
4. Pengguna mengirim laporan.
5. Sistem membuat case id dan memberi konfirmasi.
6. Moderator memeriksa dalam dashboard trust/safety.
7. Moderator dapat meminta informasi atau mengambil tindakan.
8. Keputusan dicatat dan pihak terkait diberi informasi yang aman.

Acceptance:

- Laporan tidak terlihat publik.
- Pelapor tidak melihat identitas moderator pribadi.
- Abuse report memiliki rate limit.
- Aksi moderator tercatat.

## 69. Use case UC-12 - Pengguna menghapus akun

1. Pengguna membuka Account Security.
2. Pengguna memilih Hapus akun.
3. Sistem menjelaskan dampak dan retensi yang diwajibkan.
4. Pengguna melakukan re-authentication.
5. Pengguna mengonfirmasi dengan tindakan jelas.
6. Sistem menonaktifkan sesi dan akses.
7. Data dihapus atau dianonimkan sesuai kebijakan dan kewajiban hukum.
8. User menerima konfirmasi.

Jangan menjanjikan penghapusan instan semua data jika terdapat catatan transaksi, audit, sengketa, atau kewajiban retensi yang sah.

## 70. Use case UC-13 - Administrator tenant mengundang pengurus

1. Admin tenant login.
2. Admin mencari akun yang sudah terdaftar.
3. Admin menetapkan role dan cakupan permission.
4. Sistem meminta konfirmasi.
5. Perubahan disimpan dengan audit log.
6. Pengguna menerima notifikasi role baru.

Acceptance:

- Admin tidak dapat menaikkan privilege dirinya sendiri melewati kebijakan.
- Perubahan role membutuhkan re-authentication bila sensitif.
- Role hanya berlaku pada tenant yang relevan.

## 71. Use case UC-14 - Universitas lain menjadi pelanggan

1. Tim bisnis melakukan discovery dengan universitas.
2. Kedua pihak menandatangani perjanjian pemrosesan data dan layanan.
3. Tenant baru dibuat melalui proses provisioning.
4. Admin institusi ditunjuk.
5. Branding, konfigurasi, kebijakan, serta sumber identitas disetel.
6. Uji isolasi data dilakukan.
7. Pilot institusi dimulai.
8. SLA, support, billing, dan backup berjalan.

Acceptance:

- Tenant baru terisolasi dari tenant lain.
- Data tidak dicampur hanya karena satu database dipakai bersama.
- Migrasi dan konfigurasi dapat direproduksi.
- Institusi dapat meminta export/retention sesuai kontrak dan hukum.

---

# BAGIAN VI. KEBUTUHAN FUNGSIONAL DAN MODEL DATA

## 72. Functional requirements

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-001 | Pengguna dapat register melalui email dan password | MVP |
| FR-002 | Pengguna dapat login/logout dengan session aman | MVP |
| FR-003 | Pengguna dapat verifikasi email | MVP |
| FR-004 | Pengguna dapat login dengan Google setelah konfigurasi OAuth | MVP-config |
| FR-005 | Pengguna dapat memperbarui profil dan skill | MVP |
| FR-006 | Pengguna dapat mengatur visibility profil | MVP |
| FR-007 | Pengguna dapat membuat proyek | MVP |
| FR-008 | Pengguna dapat melihat proyek yang boleh diakses | MVP |
| FR-009 | Pengguna dapat mencari dan memfilter proyek | MVP |
| FR-010 | Mahasiswa dapat mengajukan diri | MVP |
| FR-011 | Owner dapat menerima/menolak aplikasi | MVP |
| FR-012 | Owner dapat mengundang anggota | MVP |
| FR-013 | Undangan harus diterima sebelum membership aktif | MVP |
| FR-014 | Mahasiswa dapat mencari orang/skill | MVP |
| FR-015 | Pengguna dapat mengirim dan menerima request koneksi | MVP |
| FR-016 | Proyek memiliki task board | MVP |
| FR-017 | Anggota dapat memberi komentar proyek | MVP |
| FR-018 | Owner dapat mengonfirmasi proyek selesai | MVP |
| FR-019 | Sistem mencatat kontribusi proyek | MVP |
| FR-020 | Pengguna dapat melihat dan mengatur portofolio | MVP |
| FR-021 | Pengguna menerima in-app notifications | MVP |
| FR-022 | Pengguna dapat mengaktifkan/mematikan bunyi | MVP |
| FR-023 | Pengguna dapat menggunakan AI Copilot jika provider aktif | MVP-config |
| FR-024 | Matching service dapat memberi peringkat kandidat | MVP |
| FR-025 | Pengguna dapat memilih light/dark theme | MVP |
| FR-026 | Pengguna dapat mengubah glass settings | MVP |
| FR-027 | Pengguna dapat mengatur reduced motion | MVP |
| FR-028 | Admin dapat mengelola tenant pilot sesuai hak | NEXT |
| FR-029 | Organisasi memiliki multi-manager permission | NEXT |
| FR-030 | Bisnis dapat menjalani verification workflow | NEXT |
| FR-031 | Pengguna dapat mengunggah file dengan scanning | NEXT |
| FR-032 | Direct message real-time | LATER |
| FR-033 | Web Push notification | NEXT |
| FR-034 | Payment gateway/escrow | LATER |
| FR-035 | University analytics dashboard | NEXT |
| FR-036 | SSO kampus resmi | OPEN |
| FR-037 | Calendar sync | LATER |
| FR-038 | Mobile native app | LATER |

## 73. Non-functional requirements

### 73.1 Availability

- Tetapkan target uptime berdasarkan kontrak dan infrastruktur, bukan klaim marketing.
- Rancang health check untuk web, DB, Redis, matcher, dan AI provider.
- Degradasi layanan AI tidak boleh membuat fitur proyek utama berhenti.
- Kegagalan matcher harus mempunyai fallback yang aman.

### 73.2 Reliability

- Operasi kritikal harus idempotent.
- Gunakan transaction untuk menerima anggota dan menyelesaikan proyek.
- Outbox/event pattern dapat dipertimbangkan untuk notification delivery.
- Queue job memiliki retry dan dead-letter handling.

### 73.3 Performance

- Tetapkan p95 target per endpoint di staging setelah baseline diukur.
- Pagination wajib untuk list.
- N+1 query harus dihindari.
- Indeks harus mengikuti query nyata.
- Cache hanya untuk data yang aman dan mempunyai invalidation rule.

### 73.4 Scalability

- Laravel harus stateless antar-instance kecuali state yang dibagikan di Redis/PostgreSQL.
- Session disimpan pada shared store.
- Asset statis dipisahkan dari API.
- Queue worker dapat ditambah sesuai backlog.
- Rust matcher dapat direplikasi tanpa session lokal.

### 73.5 Maintainability

- Gunakan naming convention konsisten.
- Pisahkan controller, service, policy, request validation, resource/DTO, dan model.
- Setiap modul mempunyai test.
- Perubahan schema melalui migration.
- Setiap API contract didokumentasikan.

### 73.6 Security

- Least privilege.
- Tenant isolation.
- Prepared statements.
- CSRF protection.
- Secure cookies.
- Password hashing yang aman.
- Secret management.
- Audit events.
- Dependency scanning.
- Rate limiting.
- Backup encryption.

### 73.7 Accessibility

Target minimal WCAG 2.2 AA untuk halaman inti dan komponen interaktif yang relevan.

### 73.8 Localization

- Bahasa utama: Bahasa Indonesia.
- Format tanggal menggunakan locale Indonesia.
- Zona waktu disimpan dan ditampilkan konsisten; server dapat menggunakan UTC dan UI mengkonversi ke zona pengguna.
- Nilai uang menggunakan Rupiah dengan pemisah yang sesuai locale.
- Konten bahasa Inggris dapat ditambahkan sebagai opsi, bukan memaksa campuran bahasa di satu halaman.

---

## 74. Database entities yang sudah ada pada starter

Bagian ini menjelaskan tabel yang terlihat pada migration starter. Skema dapat berkembang melalui migration baru. Field, constraint, dan policy final wajib dicocokkan kembali dengan migration yang dieksekusi pada environment target.

### 74.1 `users`

Menyimpan identitas autentikasi utama.

Kolom inti yang terlihat pada starter:

- `id`.
- `name`.
- `email`.
- `email_verified_at`.
- `password`.
- `google_id`.
- `current_tenant_id`.
- `is_suspended`.
- `remember_token`.
- `created_at`.
- `updated_at`.

Tabel ini sengaja belum memakai RLS pada starter. Alasannya, proses autentikasi harus menemukan akun sebelum tenant context terbentuk. Keputusan ini adalah trade-off yang harus ditinjau ulang dan tidak boleh dianggap setara dengan tenant data isolation.

### 74.2 `tenants`

Mewakili institusi atau ruang organisasi terpisah.

Kolom:

- `id`.
- `public_id`.
- `name`.
- `slug`.
- `logo_url`.
- `status`.
- `settings` JSONB.
- timestamps.

Setiap tenant harus memiliki konfigurasi, policy, dan status yang jelas.

### 74.3 `tenant_memberships`

Menghubungkan user dengan tenant dan role.

Kolom:

- `tenant_id`.
- `user_id`.
- `role`.
- `status`.
- `joined_at`.
- timestamps.

Unique constraint tenant/user mencegah membership duplikat.

### 74.4 `user_profiles`

Menyimpan profil yang bersifat tenant-scoped.

Kolom:

- `tenant_id`.
- `user_id`.
- `avatar_url`.
- `faculty`.
- `study_program`.
- `semester`.
- `bio`.
- `skills` JSONB.
- `interests` JSONB.
- `availability` JSONB.
- `visibility`.
- timestamps.

Profile visibility harus diterapkan di query API dan RLS/policy yang sesuai.

### 74.5 `projects`

Menyimpan proyek.

Kolom utama:

- `public_id`.
- `tenant_id`.
- `owner_id`.
- `title`.
- `summary`.
- `description`.
- `category`.
- `skills` JSONB.
- `project_type`.
- `status`.
- `compensation_type`.
- `budget_min`.
- `budget_max`.
- `location_mode`.
- `location_label`.
- `member_limit`.
- `deadline`.
- `is_featured`.
- timestamps.

`is_featured` tidak boleh digunakan untuk menampilkan iklan tersembunyi. Jika promosi berbayar diperkenalkan, label sponsor dan ranking harus transparan.

### 74.6 `project_applications`

Menyimpan pengajuan user ke proyek.

Kolom:

- `public_id`.
- `tenant_id`.
- `project_id`.
- `user_id`.
- `message`.
- `status`.
- timestamps.

Unique constraint project/user menghindari pengajuan ganda.

### 74.7 `project_members`

Menyimpan keanggotaan proyek.

Kolom:

- `tenant_id`.
- `project_id`.
- `user_id`.
- `role`.
- `member_status`.
- timestamps.

Keanggotaan harus dibedakan dari koneksi sosial. Seseorang dapat menjadi connection tanpa menjadi anggota proyek.

### 74.8 `project_tasks`

Menyimpan tugas.

Kolom:

- `tenant_id`.
- `project_id`.
- `created_by`.
- `assigned_to`.
- `title`.
- `details`.
- `status`.
- `due_at`.
- `position`.
- timestamps.

### 74.9 `project_comments`

Menyimpan komentar yang hanya dapat dibaca anggota proyek yang berhak.

Kolom:

- `tenant_id`.
- `project_id`.
- `user_id`.
- `body`.
- timestamps.

### 74.10 `user_connections`

Menyimpan hubungan koneksi antar pengguna.

Kolom:

- `tenant_id`.
- `requester_id`.
- `addressee_id`.
- `status`.
- timestamps.

Unique index pasangan menggunakan kombinasi LEAST/GREATEST ID untuk mencegah dua arah koneksi yang sama dibuat dua kali.

### 74.11 `portfolio_records`

Menyimpan karya atau kontribusi.

Kolom:

- `public_id`.
- `tenant_id`.
- `user_id`.
- `project_id` nullable.
- `title`.
- `description`.
- `skills` JSONB.
- `evidence_url`.
- `verification_status`.
- `visibility`.
- `verified_at`.
- timestamps.

Unique partial index pada project/user mencegah portfolio record kontribusi proyek ganda.

### 74.12 `user_notifications`

Menyimpan notifikasi per user dan tenant.

Kolom:

- `tenant_id`.
- `user_id`.
- `type`.
- `title`.
- `body`.
- `data` JSONB.
- `read_at`.
- timestamps.

Payload tidak boleh memuat rahasia atau informasi yang seharusnya hanya diambil dari endpoint yang memeriksa akses.

### 74.13 `ai_conversations`

Menyimpan thread AI per user/tenant.

Kolom:

- `public_id`.
- `tenant_id`.
- `user_id`.
- `title`.
- `last_message_at`.
- timestamps.

### 74.14 `ai_messages`

Menyimpan pesan AI.

Kolom:

- `tenant_id`.
- `conversation_id`.
- `user_id`.
- `role`.
- `content`.
- `metadata` JSONB.
- timestamps.

Retensi dan penghapusan conversation harus dijelaskan di privacy policy.

### 74.15 Tabel infrastruktur Laravel

Starter juga membuat tabel untuk session, password reset token, cache/cache lock, jobs, dan failed jobs. Tabel tersebut tetap membutuhkan pembatasan akses database dan kebijakan retensi.

## 75. Relasi data inti

- Tenant mempunyai banyak tenant memberships.
- User mempunyai satu atau lebih tenant memberships.
- User mempunyai profil pada tenant terkait.
- Tenant mempunyai banyak project.
- Project dimiliki satu user/owner.
- Project mempunyai banyak applications.
- Project mempunyai banyak members.
- Project mempunyai banyak tasks.
- Project mempunyai banyak comments.
- User mempunyai banyak connections.
- User mempunyai banyak portfolio records.
- User mempunyai banyak notifications.
- User mempunyai banyak AI conversations.
- AI conversation mempunyai banyak AI messages.

Semua foreign key dan constraint harus diperiksa agar tenant_id pada child row konsisten dengan parent row. Jangan mengandalkan frontend untuk menjamin integritas relasi.

## 76. Skema data tambahan yang disarankan sebelum produksi

Starter adalah pondasi, bukan seluruh model domain akhir. Pertimbangkan tabel berikut:

- `organizations` - profil organisasi/bisnis yang terpisah dari user individual.
- `organization_members` - membership dan permission pengelola organisasi.
- `project_roles` - peran yang dibutuhkan pada proyek.
- `project_deliverables` - daftar output dan kriteria penerimaan.
- `project_events` - riwayat status dan aktivitas proyek.
- `task_attachments` - file terotorisasi.
- `project_reviews` - feedback dari pihak yang relevan.
- `user_blocks` - blokir user.
- `user_reports` - laporan abuse.
- `moderation_cases` - workflow review.
- `audit_logs` - jejak aksi penting.
- `notification_preferences` - preferensi per kategori.
- `device_subscriptions` - push notification subscription jika diluncurkan.
- `ai_usage_records` - pemakaian token, biaya, dan rate control.
- `ai_provider_events` - metadata provider error tanpa secret.
- `idempotency_keys` - pencegahan duplikasi operasi.
- `outbox_events` - konsistensi event dan notifikasi.
- `payment_transactions` - hanya jika payment benar-benar dibuat.
- `disputes` - hanya jika transaksi/pembayaran difasilitasi.

Setiap tabel baru harus dilengkapi migration, foreign key, indexes, tenant strategy, RLS policy, model, policy, test, dokumentasi, dan backup consideration.

## 77. Indexing strategy

Index awal sudah dibuat untuk beberapa pencarian tenant, status, user, dan tanggal. Index tambahan harus ditentukan melalui `EXPLAIN (ANALYZE, BUFFERS)` pada data staging yang representatif.

Prioritas query:

- Project feed per tenant dan status.
- Project detail by public id.
- Applications by project/status.
- Applications by user/status.
- Members by project/user.
- Tasks by project/status/due date.
- Notifications by user/read_at/created_at.
- Portfolio by user/visibility.
- People search by skill/faculty/program.

Jika skill JSONB menjadi jalur query yang dominan, pertimbangkan normalisasi menjadi tabel `user_skills` dan `project_required_skills`, atau GIN index yang sesuai. Jangan menambahkan index besar tanpa bukti query.

---

# BAGIAN VII. TEKNOLOGI DAN ARSITEKTUR

## 78. Stack teknologi yang ditetapkan

### 78.1 Backend utama

- PHP 8.3 atau versi yang didukung Laravel 13.
- Laravel 13.
- Laravel Sanctum untuk session/API stateful SPA sesuai konfigurasi.
- Laravel Socialite untuk Google OAuth.
- Laravel validation, policies, queues, cache, notifications, mail.

Laravel 13 dirilis pada 17 Maret 2026 dan dokumentasi resmi menyebut dukungan PHP 8.3-8.5 serta dukungan bug/security menurut lifecycle framework. Versi dependency final harus dikunci melalui Composer lockfile dan diuji. Lihat referensi resmi pada bagian akhir.

### 78.2 Matching service

- Rust stable.
- Axum.
- Serde/JSON.
- Tokio.
- Tower HTTP request limit.
- Constant-time comparison untuk service key.

Service ini menghitung skor kandidat. Ia tidak menjadi sumber otoritatif untuk keputusan akses dan tidak menerima database credential.

### 78.3 Database

- PostgreSQL 18 sesuai baseline starter.
- RLS untuk tabel tenant-scoped.
- JSONB untuk atribut fleksibel yang tepat.
- Foreign key dan constraint untuk integritas.
- Migration terpisah dari role runtime.

### 78.4 Cache dan queue

- Redis untuk session, cache, queue, rate limit/cache lock sesuai konfigurasi.
- Job worker terpisah dari web request.
- Queue job bersifat idempotent dan memiliki retry policy.

### 78.5 Frontend

Starter menggunakan Blade sebagai shell dan vanilla JavaScript/CSS untuk UI. Jika project bertumbuh, frontend dapat tetap memakai stack ini atau dipindahkan ke Vue/React sesuai kebutuhan. Jangan melakukan rewrite hanya karena tren.

### 78.6 Infrastruktur

- Nginx reverse proxy.
- PHP-FPM.
- Docker image.
- Docker Compose untuk local/staging single-host.
- CI pipeline.
- CD gated/manual sebelum otomasi produksi penuh.
- Asset CDN untuk static assets publik.

## 79. Batas service

### Laravel bertanggung jawab atas

- Authentication dan session.
- Authorization.
- Tenant context.
- Profile.
- Project lifecycle.
- Applications dan invitations.
- Connections.
- Task dan comments.
- Portfolio.
- Notifications.
- AI orchestration dan privacy.
- API response/resource.
- Validation dan business rules.

### Rust matcher bertanggung jawab atas

- Normalisasi input skill sederhana.
- Hitung kesamaan skill.
- Hitung weighted score.
- Sort kandidat.
- Beri matched skills dan score.

### PostgreSQL bertanggung jawab atas

- Source of truth.
- Constraint dan relasi.
- Transaction.
- RLS.
- Consistency.

### Redis bertanggung jawab atas

- Session store.
- Cache yang aman.
- Queue broker.
- Rate limiting/cache lock.

## 80. Request lifecycle

1. Browser meminta halaman atau API.
2. Nginx menerima request dan meneruskan ke aplikasi.
3. Security headers dan trusted proxy configuration diterapkan dengan benar.
4. Laravel memeriksa session/cookie/CSRF pada jalur yang relevan.
5. Middleware autentikasi memeriksa user.
6. Middleware verifikasi memeriksa email atau status lain sesuai route.
7. Tenant context diambil dari membership yang sah, bukan dari query/body user.
8. Tenant context dipasang transaction-locally pada koneksi PostgreSQL yang sama.
9. Controller memvalidasi input.
10. Policy memeriksa hak akses.
11. Query berjalan dengan scope tenant dan RLS.
12. Response Resource mengirim field minimum.
13. Event/notification dijalankan after-commit jika perlu.
14. Response dikirim tanpa secret dan tanpa debug stack trace.

## 81. Tenant architecture

### 81.1 Prinsip

- Satu user dapat memiliki membership di satu atau lebih tenant sesuai kebutuhan bisnis.
- `current_tenant_id` pada user bukan bukti otorisasi dengan sendirinya.
- Setiap request harus memeriksa membership aktif.
- Tenant id pada body/query tidak boleh dipercaya.
- Semua operasi tenant-scoped harus menggunakan tenant context yang diverifikasi.
- Public id UUID mengurangi enumerasi sederhana, tetapi bukan pengganti otorisasi.

### 81.2 Strategy

Starter memakai shared database/shared schema dengan tenant_id pada data tenant-scoped dan RLS. Ini lebih sederhana untuk pilot daripada database terpisah per institusi.

Jika institusi besar membutuhkan isolasi lebih tinggi, pertimbangkan database-per-tenant atau schema-per-tenant setelah analisis biaya dan operasional.

### 81.3 Tenant provisioning

Provisioning tenant memerlukan:

- Tenant record.
- Admin pertama.
- Membership admin.
- Branding/configuration.
- Invite policy atau identitas resmi.
- RLS verification test.
- Backup/retention configuration.
- Audit trail.

## 82. PostgreSQL Row-Level Security

### 82.1 Tujuan RLS

RLS membatasi baris yang dapat dibaca atau dimodifikasi oleh role database berdasarkan policy yang diterapkan pada tabel. PostgreSQL menjelaskan bahwa saat RLS aktif dan tidak ada policy yang mengizinkan operasi, akses normal ke baris ditolak secara default.

### 82.2 Tables protected pada baseline

Starter menerapkan RLS pada tabel data tenant seperti:

- `user_profiles`.
- `tenant_memberships`.
- `projects`.
- `project_applications`.
- `project_members`.
- `project_tasks`.
- `project_comments`.
- `user_connections`.
- `portfolio_records`.
- `user_notifications`.
- `ai_conversations`.
- `ai_messages`.

Daftar final harus diverifikasi langsung pada migration SQL setelah deploy, bukan hanya dari dokumen.

### 82.3 Tabel users tidak RLS pada baseline

`users` belum diberi RLS pada starter karena autentikasi mencari akun sebelum tenant context dipasang. Ini merupakan pengecualian arsitektur yang diketahui.

Mitigasi yang harus dipakai:

- API mengembalikan kolom eksplisit, bukan seluruh model.
- Tidak ada endpoint publik untuk menelusuri tabel users.
- Pencarian orang memakai profil publik yang telah difilter.
- Runtime role memiliki privilege minimum.
- Tambahkan desain autentikasi yang tidak memerlukan akses luas ke `users` jika RLS pada tabel ini akan diterapkan pada versi berikutnya.
- Audit penggunaan email/Google ID dan unique constraints.

Jangan mengatakan bahwa semua tabel termasuk `users` sudah dilindungi RLS.

### 82.4 Role database

Role yang disarankan:

- `postgres`: bootstrap/administrasi infrastruktur, tidak digunakan oleh request aplikasi.
- `kolabriva_migrator`: migration/seed, hanya dipakai pipeline migration.
- `kolabriva_runtime`: koneksi web/job, `NOSUPERUSER`, `NOBYPASSRLS`, bukan owner tabel.

Jangan menaruh password superuser di `.env` aplikasi runtime.

### 82.5 FORCE ROW LEVEL SECURITY

Untuk tabel tenant-scoped, aktifkan `ENABLE ROW LEVEL SECURITY` dan `FORCE ROW LEVEL SECURITY` sesuai policy. Owner tabel biasanya memiliki pengecualian RLS kecuali FORCE diterapkan; superuser dan role dengan `BYPASSRLS` tetap harus dilarang pada runtime.

### 82.6 Tenant context

Middleware `EnsureTenantContext` mengambil user id dan tenant aktif dari user yang sudah terautentikasi dan membership aktif. Context harus disetel transaction-locally, misalnya dengan `SET LOCAL` atau `set_config(..., true)`, dan berada pada transaksi/koneksi yang sama dengan query berikutnya.

Context tidak boleh disetel dengan nilai yang berasal langsung dari parameter request.

### 82.7 Batas keamanan custom GUC

Custom PostgreSQL settings seperti `app.user_id` dan `app.tenant_id` bukan identitas kriptografis. Role runtime yang dapat menjalankan SQL juga dapat memanggil fungsi setting jika SQL arbitrary dapat dieksekusi. Karena itu, RLS membantu mencegah query aplikasi yang lupa tenant filter, tetapi bukan perlindungan mutlak terhadap SQL injection arbitrer atau kredensial database yang dicuri.

### 82.8 RLS test matrix

Buat minimal dua tenant dan tiga user:

- User A tenant 1.
- User B tenant 1.
- User C tenant 2.

Test:

1. A dapat membaca data tenant 1 yang boleh diakses.
2. B tidak dapat membaca private row A tanpa izin.
3. C tidak dapat membaca data tenant 1.
4. A tidak dapat mengubah ownership ke B dengan IDOR.
5. B tidak dapat mengubah membership proyek tanpa role yang sesuai.
6. Tenant context kosong menghasilkan default deny pada tabel RLS.
7. Role runtime tidak bypass RLS.
8. Table owner tidak digunakan pada test runtime.
9. `SET LOCAL` tidak bocor setelah transaksi selesai.
10. Pool connection reuse tidak mempertahankan context request sebelumnya.

## 83. API route inventory pada starter

Endpoint di bawah mengikuti route yang terlihat pada starter. Perubahan kontrak harus diperbarui pada dokumentasi dan integration tests.

### 83.1 Authentication web endpoints

- `POST /register`.
- `POST /login`.
- `POST /forgot-password`.
- `POST /reset-password`.
- `POST /auth/google/start`.
- `GET /auth/google/callback`.
- `POST /logout`.
- `GET /email/verify/{id}/{hash}`.
- `POST /email/verification-notification`.

### 83.2 Current user/profile

- `GET /api/user`.
- `PATCH /api/profile`.
- `POST /api/profile/avatar` menerima satu foto melalui isian multipart `avatar`.
- `DELETE /api/profile/avatar` menghapus foto akun aktif.
- `GET /api/profile/avatars/{publicId}` membaca JPEG jika sesi dapat mengakses profil.

### 83.3 Projects

- `GET /api/projects`.
- `POST /api/projects`.
- `GET /api/projects/mine`.
- `GET /api/projects/{publicId}`.
- `POST /api/projects/{publicId}/apply`.
- `POST /api/projects/{publicId}/invite`.
- `POST /api/projects/{publicId}/accept-invitation`.
- `POST /api/projects/{publicId}/complete`.
- `POST /api/applications/{applicationId}/accept`.
- `GET /api/projects/{publicId}/candidates`.

### 83.4 People/connections

- `GET /api/people`.
- `POST /api/people/{userId}/connect`.
- `POST /api/connections/{connectionId}/accept`.
- `GET /api/connections`.

### 83.5 Workspace

- `POST /api/projects/{publicId}/tasks`.
- `PATCH /api/tasks/{taskId}`.
- `POST /api/projects/{publicId}/comments`.

### 83.6 Portfolio

- `GET /api/portfolio`.
- `POST /api/portfolio`.

### 83.7 Notifications

- `GET /api/notifications`.
- `PATCH /api/notifications/{id}/read`.
- `POST /api/notifications/read-all`.

### 83.8 AI

- `GET /api/ai/conversations`.
- `POST /api/ai/chat`.

Semua endpoint authenticated pada group saat ini menggunakan middleware `auth:sanctum`, `verified`, `EnsureTenantContext`, dan throttle API. Per route write tertentu terdapat throttle tambahan.

## 84. API contract rules

- Gunakan JSON untuk request/response API.
- Validasi field di server.
- Respons memiliki bentuk konsisten.
- Gunakan HTTP status yang sesuai.
- Gunakan pagination dan batas page size.
- Gunakan UUID/public id untuk resource yang diekspos.
- Tetap periksa policy walaupun menggunakan public id.
- Jangan mengirim internal stack trace.
- Jangan mengirim password hash, Google ID, session id, secret, atau data internal.
- Jangan mempercayai `tenant_id`, `owner_id`, `user_id`, `status`, `role`, dan `verified` dari body jika field tersebut ditentukan server.
- Gunakan optimistic concurrency/version jika update simultan dapat menyebabkan overwrite.
- Gunakan idempotency key untuk transaksi sensitif.

## 85. Pagination, filtering, sorting

- Gunakan cursor pagination untuk feed yang tumbuh cepat bila sesuai.
- Batasi page size, misalnya maksimal 50.
- Filter hanya pada daftar field yang diizinkan.
- Sort hanya pada kolom yang di-whitelist.
- Jangan menerima raw SQL order by dari request.
- Search query diberi batas panjang.
- Search memakai parameter binding.
- Hindari query `LIKE '%...%'` tanpa evaluasi performa ketika data besar.

## 86. Authentication dan session

### 86.1 Password login

- Hash dengan Argon2id atau konfigurasi bcrypt/hasher yang kuat sesuai dukungan environment.
- Jangan simpan plaintext.
- Jangan gunakan MD5/SHA-1/SHA-256 biasa untuk password storage.
- Rate limit berdasarkan IP dan identitas yang dinormalisasi dengan mempertimbangkan NAT kampus.
- Pesan error tidak membocorkan account existence.

### 86.2 Session

- Cookie `HttpOnly`.
- Cookie `Secure` di production HTTPS.
- `SameSite` ditentukan sesuai alur OAuth dan CSRF.
- Session rotation setelah login/privilege change.
- Session invalidation setelah logout/password reset jika policy mengharuskan.
- Session lifetime dan idle timeout ditetapkan melalui risk assessment.
- Session encryption tidak menggantikan TLS.

### 86.3 Sanctum SPA

- Gunakan stateful domain yang tepat.
- Jalankan CSRF cookie handshake.
- Jangan menyimpan bearer token panjang pada localStorage tanpa threat analysis.
- CORS allowlist origin yang benar.
- Credentials dan cookies tidak boleh dikombinasikan dengan wildcard origin.

### 86.4 Google OAuth

- Server-side authorization code flow.
- Validasi state.
- PKCE jika flow/client configuration mendukung dan sesuai.
- Exact redirect URI allowlist.
- Validasi issuer, audience, signature, expiry, nonce/claim yang relevan.
- Jangan menerima Google ID mentah dari client.
- Hindari linking akun yang memungkinkan account takeover.

## 87. Security threat model

### 87.1 Assets

- Identitas user.
- Email.
- Password hash.
- Session.
- Data profil.
- Proyek privat.
- Komentar dan task.
- Koneksi.
- Portofolio privat.
- AI conversations.
- Data organisasi/bisnis.
- Database credentials.
- AI provider key.
- OAuth secrets.
- File/bukti kerja.

### 87.2 Trust boundaries

- Browser ke Nginx.
- Nginx ke Laravel.
- Laravel ke PostgreSQL.
- Laravel ke Redis.
- Laravel ke Rust matcher.
- Laravel ke AI provider.
- Laravel ke email provider.
- Tenant satu ke tenant lain.
- User satu ke user lain.
- Admin ke data privat.

### 87.3 Threats

- Credential stuffing.
- Brute force.
- Session theft.
- CSRF.
- XSS.
- SQL injection.
- IDOR/BOLA.
- Privilege escalation.
- Tenant data leakage.
- RLS misconfiguration.
- SSRF melalui URL yang diambil server.
- File upload malware.
- Prompt injection.
- AI data exfiltration.
- Notification enumeration.
- Denial of service.
- Dependency compromise.
- Secret leakage.
- Insecure direct object reference pada attachment.
- Mass assignment.
- Race condition pada invitation/application/member limit.

## 88. Access control dan IDOR

- Semua resource harus diperiksa kepemilikan/keanggotaan sebelum read/write.
- Public UUID bukan pengganti authorization.
- Policy memeriksa project owner/active member/role.
- Response Resource menggunakan allowlist field.
- Update menggunakan Form Request dengan field whitelist.
- User tidak boleh mengirim `owner_id`, `tenant_id`, `verified_at`, `verification_status`, `is_admin`, atau role sensitif secara bebas.
- Test dengan mengganti id/public id pada request.
- Test access via route detail, nested resource, export, file, notifications, dan AI context.

## 89. SQL injection prevention

- Gunakan Eloquent/query builder dengan parameter binding.
- Hindari raw SQL dengan string concatenation.
- Sort/filter field di-whitelist.
- Stored procedure dan dynamic SQL harus direview.
- Error database tidak dikembalikan ke browser.
- Database account tidak mempunyai privilege superuser.

## 90. XSS dan content safety

- Deskripsi proyek, komentar, bio, dan AI output diperlakukan sebagai untrusted content.
- Escape by default.
- Jika rich text ditambahkan, gunakan sanitizer allowlist.
- Jangan menggunakan `innerHTML` pada string user kecuali melalui sanitization yang terbukti.
- Content Security Policy diatur bertahap, diuji pada report-only sebelum enforce ketat.
- External links memakai `rel` yang tepat.

## 91. CSRF dan CORS

- Semua state-changing browser requests dilindungi CSRF sesuai auth/session architecture.
- CORS origin eksplisit.
- Jangan mengaktifkan wildcard origin bersama credentials.
- Preflight dibatasi dan didokumentasikan.
- OAuth callback menjadi endpoint khusus dengan validasi state.

## 92. Rate limiting dan anti-abuse

Rate limit dibagi berdasarkan jenis operasi:

- Login/register/reset.
- Koneksi/invitation.
- Project create/apply.
- Comment/task mutation.
- AI token usage.
- Search berat.
- Upload jika tersedia.
- Report abuse.

Rate limit per IP saja berpotensi memblokir satu jaringan kampus. Gabungkan dengan per-user/per-account limiter, IP limiter, dan risk signal secara proporsional.

Jangan menyebut rate limit sebagai satu-satunya proteksi DoS. Tambahkan WAF/CDN, resource budget, queue, database connection limit, autoscaling policy, dan incident response.

## 93. File upload security

Unggahan foto profil pada MVP menerima JPEG, PNG, dan WebP hingga 4 MiB. Aplikasi membatasi dimensi input, menyesuaikan orientasi JPEG, memotong tengah, lalu membuat JPEG baru berukuran 384 × 384 piksel. Salinan ini disimpan di PostgreSQL dengan kebijakan akses per baris. Persyaratan berikut berlaku untuk perluasan ke lampiran proyek (FR-031).

- Validasi MIME berdasarkan isi, bukan hanya ekstensi.
- Batasi ukuran dan jumlah file.
- Gunakan object storage private.
- Simpan file dengan key acak, bukan nama asli sebagai path.
- Scan malware.
- Gunakan signed URL dengan expiry.
- Periksa authorization sebelum upload dan download.
- Strip metadata sensitif jika sesuai.
- Jangan mengeksekusi file upload.
- Buat kebijakan jenis file yang diizinkan.

## 94. AI security

- API key hanya di server.
- Rate limit per user/tenant.
- Batasi prompt length dan output token.
- System prompt tidak menjadi satu-satunya control.
- Tool/function yang memodifikasi data harus memiliki authorization server-side.
- Data retrieval dibatasi ke row yang boleh diakses.
- Prompt injection dari project description diperlakukan sebagai untrusted data.
- Jangan memasukkan secret ke prompt.
- Redact data sensitif jika tidak perlu.
- Log usage/latency/cost tanpa mencatat konten pribadi secara berlebihan.
- Tambahkan moderation/abuse detection sesuai use case.
- Pengguna harus menyetujui draft AI sebelum diterapkan.

## 95. Secret management

- Gunakan secret manager atau environment secret yang dikelola dengan aman.
- Jangan commit `.env`.
- Jangan meletakkan API key pada JavaScript.
- Pisahkan secret dev/staging/production.
- Rotasi secret setelah kecurigaan kebocoran.
- Batasi akses secret per service.
- Gunakan secret yang berbeda untuk PostgreSQL superuser, migrator, runtime, Redis, matcher, OAuth, AI, dan SMTP.
- Jangan menampilkan secret pada CI logs.

## 96. Security headers

Konfigurasikan dan uji:

- Strict-Transport-Security untuk domain HTTPS production.
- Content-Security-Policy sesuai kebutuhan asset/OAuth.
- X-Content-Type-Options: nosniff.
- Referrer-Policy yang sesuai.
- Permissions-Policy.
- Frame-ancestors/X-Frame-Options sesuai kebutuhan embed.
- Cache-Control private/no-store untuk halaman sensitif.

Header harus diuji pada actual deployed domain; jangan menyalin konfigurasi tanpa memeriksa provider OAuth, asset CDN, dan resource yang diizinkan.

## 97. Audit logging

Log aksi penting:

- Login sukses/gagal dan anomaly metadata.
- Password reset.
- OAuth linking.
- Role/permission changes.
- Tenant switching.
- Project publish/close/complete.
- Member acceptance/removal.
- Portfolio verification/correction.
- Account suspension.
- Moderation decision.
- Payment activity jika diimplementasikan.

Jangan log password, token, session cookie, API key, full payment details, atau isi AI secara default.

---

# BAGIAN VIII. PRIVASI, DATA GOVERNANCE, DAN OPERASI

## 98. Data classification

Setiap field harus dikelompokkan berdasarkan risiko.

### 98.1 Public data

Contoh:

- Nama tampilan yang dipilih untuk publik.
- Bio publik.
- Skill publik.
- Proyek yang diatur public.
- Portfolio record yang diatur public.

Public data tetap dapat memiliki hak cipta, privasi, dan aturan penghapusan.

### 98.2 Tenant-visible data

Contoh:

- Fakultas/program studi jika visibility tenant.
- Koneksi di dalam tenant.
- Proyek yang hanya terbuka bagi anggota tenant.

Tidak boleh diakses tenant lain tanpa izin.

### 98.3 Private user data

Contoh:

- Email.
- Password hash.
- Data reset.
- Preferensi pribadi.
- Percakapan AI privat.
- Notifikasi pribadi.
- Security settings.

Data ini tidak ditampilkan di profil publik.

### 98.4 Restricted operational data

Contoh:

- Secret.
- Database credential.
- OAuth secret.
- AI provider key.
- Payment credential.
- Audit/security incident evidence.

Akses sangat terbatas pada operator berwenang.

## 99. Privacy by design

- Kumpulkan data minimum.
- Jelaskan tujuan setiap data.
- Berikan kontrol visibility.
- Batasi akses berdasarkan peran.
- Tentukan retensi sebelum mengumpulkan data.
- Dukung koreksi dan penghapusan sesuai hukum.
- Jangan gunakan data mahasiswa untuk tujuan lain tanpa dasar yang sah.
- Jangan menjual data pribadi.
- Jangan menargetkan iklan berdasarkan profil sensitif.
- Jangan mengirim seluruh profil ke AI jika hanya satu bagian dibutuhkan.

## 100. Consent and transparency

Sediakan kebijakan yang mudah dipahami mengenai:

- Data akun.
- Profil dan visibility.
- Data proyek.
- Komentar dan task.
- Data AI dan provider eksternal.
- Log keamanan.
- Cookie/session.
- Data bisnis.
- Integrasi institusi.
- Retention dan deletion.

Consent tidak boleh digabung dengan syarat yang tidak ada hubungannya. Pengguna harus dapat menarik persetujuan yang dapat ditarik, sesuai dasar pemrosesan.

## 101. Data retention

Kebijakan retensi perlu menetapkan periode untuk:

- Akun tidak aktif.
- Session dan token.
- Password reset tokens.
- AI conversation.
- Notifikasi.
- Audit logs.
- User reports.
- Project records.
- Attachment.
- Failed jobs.
- Backup.

Jangan menghapus bukti yang perlu dipertahankan untuk keamanan/sengketa secara sembarangan, tetapi jangan menyimpan data tanpa tujuan.

## 102. Data export and deletion

- Pengguna dapat meminta salinan data yang berkaitan dengan akun.
- Export hanya mencakup data yang boleh diakses.
- Export dibuat sebagai file sementara, URL signed, dan mempunyai expiry.
- Penghapusan akun memerlukan re-authentication untuk tindakan sensitif.
- Data yang harus dipertahankan karena kewajiban atau sengketa dapat dianonimkan atau dibatasi aksesnya sesuai hukum dan kebijakan.
- Backup mempunyai siklus kedaluwarsa tersendiri dan dijelaskan secara transparan.

## 103. Third-party processor governance

Sebelum mengaktifkan AI, email, analytics, OAuth, payment, storage, atau CDN:

- Identifikasi data yang dikirim.
- Tinjau lokasi pemrosesan.
- Tinjau data retention provider.
- Periksa apakah data digunakan untuk training.
- Tinjau DPA/terms yang relevan.
- Gunakan secret di server.
- Beri notice kepada pengguna.
- Batasi data yang dibagikan.

---

# BAGIAN IX. PERFORMA, SKALABILITAS, DAN RELIABILITY

## 104. Target kapasitas bukan klaim

Permintaan agar sistem bertahan saat banyak user bersamaan harus diterjemahkan menjadi test plan, bukan angka yang dijanjikan tanpa benchmark.

Target awal pengujian:

- 100 virtual users untuk authenticated API.
- 100 akun staging berbeda.
- 5-10 menit steady load setelah warm-up.
- Mix read-heavy dan write-light yang merefleksikan dashboard.
- Skenario burst pada login, search, project list, notifications, dan AI.

100 virtual users tidak sama dengan 100.000 concurrent users. Kapasitas aktual bergantung pada CPU, RAM, worker count, database, query, network, provider AI, cache hit rate, dan pola trafik.

## 105. Resource budgets

Tetapkan budget awal dan sesuaikan berdasarkan hasil:

- Web request: target timeout yang wajar.
- Database query: identifikasi query lambat.
- AI provider: timeout, token limit, retry budget.
- Matcher: body limit dan candidate limit.
- Upload: size limit.
- Queue job: timeout dan retry.
- API response: pagination dan payload size.

Jangan menambah worker PHP tanpa menghitung database connection budget.

## 106. Cache versus direct query

### 106.1 Gunakan cache untuk

- Static lookup data yang jarang berubah.
- Public landing content.
- Data kategori/skill taxonomy.
- Ringkasan agregat yang boleh digunakan ulang.
- Feature configuration yang tidak sensitif.
- Query yang mahal dan memiliki invalidation rule jelas.

### 106.2 Query database langsung untuk

- Data yang memerlukan konsistensi terbaru.
- Authorization-sensitive checks.
- Project membership/ownership.
- Application/acceptance state.
- Security settings.
- Payment state jika kelak ada.
- Data yang baru saja diubah dan belum ter-cache.

### 106.3 Jangan cache

- Password reset token.
- Session content pada public cache.
- CSRF token di CDN.
- Private AI conversation pada shared cache key.
- Notification personal pada cache tanpa key user/tenant yang benar.
- Response privat di CDN.

### 106.4 Cache key design

Cache key harus memasukkan tenant/user scope saat data bersifat privat. Jangan menggunakan key generik seperti `projects:list` untuk data yang berbeda antar user/tenant jika policy visibility berbeda.

### 106.5 Cache invalidation

- Invalidate project cache ketika proyek dipublikasikan/diubah/ditutup.
- Invalidate profile cache saat profil/visibility berubah.
- Invalidate matching cache saat skill/availability/proyek berubah.
- Gunakan TTL dan invalidation event secara konsisten.
- Jika tidak yakin data boleh di-cache, query database lebih aman daripada cache bocor.

## 107. CDN strategy

CDN digunakan untuk:

- Versioned CSS/JS yang publik.
- Logo/brand assets.
- Public landing images.
- Public content yang memang tidak privat.

CDN tidak boleh meng-cache:

- `/api/*` personal.
- `/sanctum/*`.
- Login/register/reset.
- Halaman yang memuat session-specific state.
- Data private profile.
- AI conversation.
- Notification list.
- Project workspace privat.

### 107.1 CDN configuration

- Gunakan cache-control headers yang eksplisit.
- File asset diberi content hash/version.
- Set `Vary` dengan benar bila diperlukan.
- Jangan cache cookie-authenticated personalized response.
- Purge cache ketika asset berubah jika filename tidak content-hashed.
- Jangan mengandalkan CDN sebagai security boundary tunggal.

## 108. Load balancing

Untuk skala lebih besar, arsitektur dapat terdiri dari:

- CDN/WAF di edge.
- Load balancer.
- Beberapa Nginx ingress/application nodes.
- PHP-FPM/Laravel instances.
- Redis shared cluster.
- PostgreSQL primary dan read replica bila query model mendukung.
- Queue workers terpisah.
- Rust matcher replicas.
- Object storage.

### 108.1 Session affinity

Jika session disimpan bersama di Redis, sticky session tidak harus menjadi keharusan. Pastikan setiap instance memakai APP_KEY dan konfigurasi cookie/session yang konsisten.

### 108.2 Database connections

Jumlah worker, PHP-FPM children, queue workers, dan replica connection harus berada di bawah connection budget PostgreSQL. PgBouncer dapat dipertimbangkan, tetapi transaction pooling harus diuji terhadap penggunaan session variables dan transaksi RLS.

### 108.3 Health checks

- Liveness: process hidup.
- Readiness: service siap menerima traffic.
- Dependency health: database/redis dependency terpantau.
- Matcher health.
- Queue backlog health.

Health endpoint publik tidak boleh membocorkan host, versi, credential, atau detail internal.

## 109. Database performance

- Index pada filter umum.
- Query plan diperiksa pada dataset realistis.
- Pagination wajib.
- N+1 dihindari melalui eager loading terukur.
- Connection pooling sesuai model deployment.
- Long-running transaction dihindari.
- `VACUUM`/autovacuum dan maintenance PostgreSQL dipantau.
- Backup dan point-in-time recovery diuji.
- Migration besar dilakukan dengan strategi minim downtime.

## 110. Queue strategy

Gunakan queue untuk pekerjaan yang tidak perlu selesai sebelum response:

- Email.
- Push notification.
- Pengolahan file.
- AI summarization panjang.
- Export portfolio.
- Event fan-out.

Queue job:

- Memiliki timeout.
- Memiliki retry/backoff.
- Idempotent.
- Tidak membawa rahasia di payload.
- Memiliki failed-job handling.
- Dapat diobservasi.

## 111. AI capacity controls

AI adalah dependency eksternal dan biaya dapat meningkat tajam.

- Limit per user per menit/hari.
- Limit token input/output.
- Timeout provider.
- Circuit breaker atau cooldown saat provider gagal.
- Model fallback hanya jika policy kualitas dan biaya mengizinkan.
- Jangan retry tanpa batas.
- Tampilkan status saat provider tidak tersedia.
- Jangan membuat halaman dashboard utama ikut gagal karena AI offline.

## 112. Graceful degradation

Jika matcher tidak tersedia:

- Gunakan fallback query/filter di Laravel.
- Tampilkan hasil tanpa skor jika tidak bisa dihitung.
- Jangan menampilkan error fatal pada seluruh Explore page.

Jika AI tidak tersedia:

- Project create dan workspace tetap berjalan.
- AI Copilot menjelaskan layanan sementara tidak tersedia.
- Draft manual tetap bisa digunakan.

Jika Redis bermasalah:

- Ikuti desain failover yang disetujui.
- Jangan berpura-pura cache/session tetap aman jika datastore hilang.
- Alert operator dan batasi operasi bila data consistency terancam.

## 113. Logging, metrics, tracing

Metrics minimum:

- Request rate.
- Error rate.
- Latency p50/p95/p99.
- PHP-FPM busy workers.
- DB active connections.
- Slow query.
- Redis memory/latency.
- Queue backlog/failure.
- Matcher latency/error.
- AI token/latency/cost/error.
- Login failure anomalies.
- Storage usage.

Trace request dengan correlation id. Jangan mencatat token, cookie, password, atau isi konten privat yang tidak diperlukan.

## 114. Alerting dan incident response

Alert untuk:

- 5xx meningkat.
- p95 latency melampaui target.
- Database connection exhaustion.
- Queue backlog naik terus.
- Redis memory pressure.
- RLS test gagal.
- Login brute force.
- OAuth failure spike.
- AI cost spike.
- Backup gagal.
- Certificate/domain issue.

Incident playbook harus menyebut siapa yang menangani, cara membatasi dampak, komunikasi pengguna, bukti yang diamankan, serta proses postmortem.

---

# BAGIAN X. QA, TESTING, CI/CD, DAN DEPLOYMENT

## 115. Testing pyramid

### Unit tests

- Matching score.
- Project state transitions.
- Validation rules.
- Notification creation.
- Portfolio creation idempotency.
- Permission helpers.

### Feature tests

- Register/login/logout.
- Email verification.
- Project create/update/apply.
- Invite/accept.
- Task create/update.
- Connection request/accept.
- Portfolio view/update.
- Notification read.
- AI conversation access.

### Integration tests

- PostgreSQL RLS dengan dua tenant.
- Redis session/cache/queue.
- OAuth sandbox.
- SMTP/mail sandbox.
- AI provider sandbox/mock.
- Rust matcher service.

### Browser end-to-end tests

- Desktop navigation.
- Mobile navigation.
- Login/register/reset.
- Create project.
- Find people.
- Connection flow.
- Apply and accept application.
- Workspace tasks/comments.
- Complete project.
- View portfolio.
- Change theme and glass preferences.
- Notification and sound preference.

### Load/security tests

- k6 authenticated workload.
- IDOR tests.
- CSRF tests.
- Rate-limit tests.
- XSS tests.
- SQL injection tests.
- RLS isolation tests.
- Prompt injection tests.
- Dependency audit.

## 116. UI test matrix

Viewport target:

- 320 px.
- 360 px.
- 375 px.
- 390 px.
- 414 px.
- 430 px.
- 560 px.
- 768 px.
- 850 px.
- 1024 px.
- 1120 px.
- 1280 px.
- 1440 px.
- 1600 px.

Test each major page with:

- Light mode.
- Dark mode.
- Glass recommended.
- Glass minimal.
- High contrast mode.
- Reduced motion.
- Keyboard-only.
- Zoom 200%.
- Long names.
- Empty data.
- Long text.
- Error state.
- Slow network.

## 117. Security test scenarios

- User A changes path id to user B.
- User A changes project public id to another tenant.
- Member tries to edit owner-only project field.
- Guest calls authenticated endpoint.
- Unverified account calls verified route.
- Blocked users attempt to connect.
- User changes tenant_id in JSON body.
- User submits mass assignment fields.
- AI prompt tries to reveal other conversation.
- Comment contains script/HTML.
- OAuth state is missing/incorrect.
- Reset token is reused.
- Brute force login from a single IP.
- NAT users behind the same campus IP are not all blocked unfairly without account-level signals.

## 118. CI pipeline

Pipeline stages:

1. Checkout exact commit.
2. Validate formatting/lint.
3. Install PHP dependencies.
4. Install Rust dependencies.
5. Build frontend asset checks if applicable.
6. PHP syntax check.
7. PHPUnit tests.
8. `cargo fmt --check`.
9. `cargo clippy`.
10. `cargo test`.
11. Docker image build.
12. Dependency vulnerability scanning.
13. Secret scanning.
14. Migration test on temporary PostgreSQL.
15. RLS integration tests using runtime role.
16. Publish immutable artifact/image after pass.

CI harus gagal jika ada test kritikal gagal. Jangan mengabaikan failure hanya agar deployment tetap berlangsung.

## 119. CD pipeline

- CD harus memakai artifact dari commit yang sama yang lulus CI.
- Production deploy memerlukan environment approval.
- Secrets diambil dari secret manager/GitHub environment.
- Backup/snapshot sebelum migration berisiko.
- Migration compatibility diperiksa.
- Deploy rolling atau blue/green jika infrastruktur mendukung.
- Health check dijalankan setelah deploy.
- Smoke test dilakukan.
- Rollback plan tersedia.
- Catat release version dan commit SHA.

Jangan melakukan deploy otomatis dari pull request fork.

## 120. Environment separation

### Local

- Dummy data.
- Mail log.
- Fake AI response jika API key tidak ada.
- No real student data.

### Development

- Shared dev environment.
- OAuth test credentials.
- Synthetic database.
- Observability dasar.

### Staging

- Konfigurasi mendekati production.
- Data synthetic/anonymized.
- PostgreSQL RLS aktif.
- Auth dan provider sandbox.
- Load/security testing.

### Production

- Secret production.
- HTTPS.
- Backup/restore.
- Monitoring/alerting.
- Least privilege.
- No debug.
- Data real hanya setelah izin/legal gate terpenuhi.

## 121. Deployment checklist

- Domain dan DNS.
- TLS certificate.
- APP_ENV production.
- APP_DEBUG false.
- APP_KEY secret.
- Database runtime/migrator roles.
- Database SSL sesuai environment.
- Redis auth/TLS jika perlu.
- Trusted proxy CIDRs.
- Secure session cookies.
- CORS allowlist.
- OAuth redirect URI production.
- Email provider production.
- AI provider secret and spend limit.
- Matcher service key.
- CDN asset origin only.
- Queue workers.
- Scheduler.
- Backup automation.
- Restore test.
- Monitoring/alerting.
- RLS integration test.
- Rate limits.
- Legal pages.
- Support contact.
- Incident contact.

## 122. Rollback and migration safety

- Migration harus dapat diuji pada copy data.
- Perubahan kolom besar menggunakan expand/contract pattern bila perlu.
- Hindari drop column pada deployment pertama.
- Backup sebelum perubahan destructive.
- Rollback tidak selalu cukup hanya menjalankan `migrate:rollback`; data transform perlu rencana tersendiri.
- Release notes menjelaskan perubahan API/schema.

## 123. Starter QA status

Pemeriksaan yang dilaporkan pada paket starter tanggal 11 Desember 2026:

| Area | Status pemeriksaan |
|---|---|
| 58 file PHP syntax check | Lulus |
| JavaScript syntax check | Lulus |
| Shell syntax check | Lulus |
| YAML parse | Lulus |
| PHPUnit XML parse | Lulus |
| Browser demo interaction | Lulus pada skenario yang dicoba |
| Responsive overflow tested viewports | Tidak ditemukan pada halaman yang diuji |
| Light/dark and glass sliders | Teramati pada browser demo |
| Composer install/tests | Belum dijalankan pada lingkungan penyusunan |
| Rust build/cargo test | Belum dijalankan pada lingkungan penyusunan |
| Docker image/compose execution | Belum dijalankan pada lingkungan penyusunan |
| PostgreSQL migrations/RLS | Belum dijalankan pada PostgreSQL nyata |
| k6 100-user load test | Belum dijalankan |
| Penetration test | Belum dijalankan |

Status ini harus dipertahankan secara jujur pada setiap laporan proyek. Jangan mengubah “belum dijalankan” menjadi “lulus” karena source code tersedia.

---

# BAGIAN XI. KOMPETITOR, DIFERENSIASI, DAN STRATEGI PASAR

## 124. Landscape kompetitor

Analisis kompetitor digunakan untuk menentukan ruang posisi produk, bukan untuk menyatakan bahwa semua fitur kompetitor harus disalin. Nama produk di bawah adalah contoh kategori yang pernah dibahas pada riset awal; status, fitur, harga, dan ketersediaannya harus diperiksa kembali sebelum presentasi investor atau keputusan komersial.

### 124.1 Student collaboration/team matching

Contoh kategori dan produk:

- Platform student skill/team collaboration seperti produk yang memakai nama SkillBridge.
- TemuTim sebagai contoh konsep pencarian tim kompetisi.
- Komunitas dan forum pencarian partner.

Kemampuan kategori:

- Profil mahasiswa.
- Pencarian skill.
- Pencarian anggota tim.
- Kolaborasi proyek.
- Peluang kompetisi.

Ruang diferensiasi KOLABRIVA:

- Proses lifecycle dari kebutuhan hingga proyek selesai.
- Workspace dan task management yang terhubung dengan profil.
- Rekam kontribusi yang berasal dari penyelesaian proyek.
- Kombinasi kebutuhan organisasi, peluang bisnis, dan mahasiswa.
- Fokus lokal UIN Suska terlebih dahulu.

### 124.2 Freelance/gig marketplace

Contoh kategori:

- Fiverr.
- Upwork.
- Projects.co.id.
- Sribu.
- Marketplace jasa lokal lainnya.

Kemampuan kategori:

- Listing jasa.
- Pencarian freelancer.
- Brief pekerjaan.
- Proposal.
- Review/rating.
- Pembayaran dan dispute pada platform yang menyediakan fitur tersebut.

KOLABRIVA tidak boleh mengklaim menggantikan payment protection marketplace sebelum membangun payment provider, escrow, dispute workflow, KYC, compliance, dan operational support.

Ruang diferensiasi:

- Mahasiswa dapat membentuk tim, bukan hanya menjual jasa individual.
- Proyek berbayar dan proyek kolaborasi dapat berada dalam satu lifecycle.
- Pengalaman dapat dibuktikan melalui project record.
- Organisasi kampus merupakan channel supply/demand awal.

### 124.3 Career/job platform

Contoh kategori:

- Handshake.
- LinkedIn.
- JobStreet/Indeed dan platform lowongan lain.

Kemampuan kategori:

- Profil profesional.
- Lowongan.
- Magang/pekerjaan.
- Employer page.
- Candidate search.
- Career resources.

Ruang diferensiasi:

- Fokus pada pengalaman yang dapat dibuat saat masih menjadi mahasiswa.
- Proyek kecil menjadi pintu masuk pengalaman.
- Rekam kontribusi sebelum mahasiswa memasuki proses rekrutmen formal.
- Team formation dan project workspace.

### 124.4 Social network dan messaging

Contoh kategori:

- WhatsApp.
- Instagram.
- Telegram.
- Discord.
- Facebook Groups.

Kemampuan kategori:

- Distribusi informasi.
- Relasi.
- Grup.
- Percakapan.
- Media sharing.
- Komunitas.

KOLABRIVA tidak perlu membuat feed sosial penuh atau menggantikan chat app. Ia perlu mengelola konteks proyek dan kebutuhan anggota yang biasanya tenggelam di percakapan.

### 124.5 Project/task collaboration

Contoh kategori:

- Trello.
- Notion.
- Asana.
- ClickUp.
- Linear.

Kemampuan kategori:

- Board.
- Task.
- Deadline.
- Assignments.
- Comments.
- Project documentation.

Ruang diferensiasi:

- Workspace otomatis terkait opportunity dan profil mahasiswa.
- Team matching dan recruitment menjadi bagian dari project lifecycle.
- Portfolio contribution dihasilkan dari proyek yang telah selesai.

### 124.6 Learning/skill development

Contoh kategori:

- LMS kampus.
- Coursera/Udemy dan layanan belajar digital.
- Peer learning/community groups.

KOLABRIVA tidak menjadi LMS atau sistem kuliah. Skill exchange dan peer mentoring dapat menjadi fitur lanjutan apabila riset menunjukkan kebutuhan yang kuat.

### 124.7 Portfolio/creator platform

Contoh kategori:

- Behance.
- Dribbble.
- GitHub.
- Personal portfolio websites.

KOLABRIVA dapat menghubungkan karya ke proyek yang menghasilkan karya tersebut. Namun platform tidak menggantikan repositori kode, hosting portfolio, atau jaringan kreatif yang sudah mapan.

### 124.8 Campus information systems

Contoh kategori:

- SIA/SIAKAD.
- LMS.
- Sistem surat.
- Perpustakaan digital.
- Portal organisasi/acara.
- CDC/career center.

KOLABRIVA tidak menduplikasi layanan akademik. Ia mengelola peluang dan kolaborasi yang terbentuk di antara aktivitas tersebut.

## 125. Competitor synthesis - fitur yang diintegrasikan

KOLABRIVA menyatukan pola nilai dari beberapa kategori, dengan batas scope yang jelas.

| Kategori kompetitor | Pola yang diadopsi | Adaptasi di KOLABRIVA | Tidak disalin pada MVP |
|---|---|---|---|
| Team matching | Cari anggota berdasarkan skill | Smart Matching dan Find People | Ranking sosial populeritas |
| Freelance marketplace | Brief, proposal, kompensasi | Paid Project, aplikasi, dan workspace | Escrow/payment/dispute sebelum integrasi |
| Job platform | Profil, peluang, employer | Opportunity board dan project experience | Rekrutmen skala korporat penuh |
| Social network | Koneksi dan discoverability | Student connection dan profile visibility | Feed konten tanpa tujuan proyek |
| Messaging | Pemberitahuan aktivitas | Notification center dan komentar proyek | Chat real-time pada MVP |
| Project management | Task, status, deadline | Project Workspace | Dokumen kompleks dan automations luas |
| Portfolio | Karya dan pengalaman | Verified Project Record | Klaim sertifikasi yang tidak sah |
| Learning/community | Peer sharing | Skill Exchange tahap berikutnya | LMS/course marketplace |
| Campus systems | Tenant/institution context | Multi-tenant architecture | Pengganti SIAKAD/LMS |
| AI assistants | Prompt dan drafting | AI Project Copilot | AI autonomous agent tanpa human approval |

## 126. Positioning kompetitif

KOLABRIVA harus unggul pada satu pekerjaan penting:

> Mengubah kebutuhan proyek menjadi tim yang bekerja, hasil yang selesai, dan kontribusi yang tercatat.

Positioning tersebut lebih terukur dibanding klaim “semua kebutuhan mahasiswa dalam satu aplikasi”.

## 127. Moat/keunggulan jangka panjang

Keunggulan tidak berasal dari efek glass atau keberadaan AI semata. Potensi keunggulan jangka panjang:

1. Jaringan pengguna yang memiliki konteks kampus dan organisasi.
2. Data skill yang terhubung ke bukti proyek.
3. Histori proyek dan kontribusi yang dapat digunakan ulang.
4. Relasi berulang organisasi-mahasiswa-UMKM.
5. Workflow project lifecycle yang menjadi kebiasaan operasional.
6. Integrasi institusi yang diperoleh secara resmi.
7. Dataset matching yang berkembang dari hasil interaksi nyata dan memiliki governance.

Data tidak boleh menjadi “moat” melalui penguncian pengguna yang tidak etis. Pengguna tetap memiliki hak atas data dan harus dapat mengekspor/menghapus sesuai kebijakan.

## 128. Go-to-market UIN Suska

### 128.1 Beachhead market

Mulai dari organisasi dan kelompok proyek yang mempunyai kebutuhan berulang. Jangan langsung meluncurkan untuk seluruh universitas.

### 128.2 Saluran akuisisi

- Organisasi mahasiswa yang bersedia menjadi design partner.
- Panitia kegiatan.
- Komunitas akademik/teknologi/kreatif.
- Kelompok kompetisi.
- Dosen/pembimbing proyek hanya jika mereka bersedia dan institusi mengizinkan.
- UMKM sekitar kampus.
- Alumni dan mitra bisnis.

### 128.3 Aktivasi awal

- Bantu organisasi membuat satu proyek nyata.
- Bantu mahasiswa melengkapi profil relevan.
- Pastikan ada kandidat yang cocok sebelum mengundang banyak pengguna.
- Pastikan project owner aktif memproses aplikasi.
- Selesaikan proyek sampai outcome.
- Dokumentasikan pengalaman pengguna.

### 128.4 Jangan membeli vanity metrics

Jangan mengukur keberhasilan hanya dengan:

- Jumlah akun terdaftar.
- Jumlah impresi.
- Jumlah like.
- Jumlah card yang dilihat.
- Jumlah prompt AI.

Metrik utama adalah proyek yang berhasil menyelesaikan siklusnya dan pihak yang kembali.

---

# BAGIAN XII. MONETISASI DAN KEBERLANJUTAN BISNIS

## 129. Prinsip monetisasi

- Mahasiswa mendapatkan akses gratis ke fungsi inti.
- Bayar hanya jika nilai tambah nyata diberikan.
- Tidak menjual data pribadi.
- Tidak menyembunyikan biaya transaksi.
- Tidak mengambil komisi sebelum ada transaksi yang jelas dan mekanisme pembayaran valid.
- Hindari mendorong pekerjaan gratis yang eksploitatif.
- Informasi unpaid/collaboration harus jelas.

## 130. Revenue stream

### 130.1 Organization Pro

Organisasi dapat membayar untuk:

- Multiple project management.
- Organization profile.
- Candidate pipeline.
- Team role management.
- Activity/report export.
- Template project.

Paket gratis dapat digunakan untuk satu atau sejumlah proyek terbatas sesuai kebijakan.

### 130.2 Business Pro

UMKM/perusahaan dapat membayar untuk:

- Verified business profile.
- Published project quota.
- Candidate search tools.
- Shortlist management.
- Project analytics.
- Priority support.

Jangan menjual akses ke data privat kandidat.

### 130.3 University Enterprise

Universitas dapat membayar:

- Tenant license.
- Branded portal.
- Administrator dashboard.
- Organization governance.
- Analytics agregat.
- SSO/integration implementation.
- Support/SLA.
- Training dan onboarding.

Harga bergantung pada jumlah pengguna, modul, SLA, hosting, integrasi, dan kebutuhan compliance.

### 130.4 Transaction fee

Hanya setelah payment provider legal dan alur pembayaran telah dibangun.

Komponen wajib:

- Payment authorization.
- Payment status.
- Refund.
- Payout.
- Dispute.
- Fee disclosure.
- Reconciliation.
- Fraud monitoring.
- Finance ledger.
- Support process.

Jangan menahan uang pengguna dengan sistem buatan sendiri tanpa memahami regulasi dan kewajiban penyelenggara pembayaran.

### 130.5 Premium student

Premium dapat ditawarkan untuk fitur tambahan, bukan mengunci akses ke peluang dasar. Contoh yang dapat diuji:

- Portfolio customization.
- Advanced insights.
- Export professional profile.
- AI usage allowance tambahan.
- Template project khusus.

Uji willingness to pay sebelum membangun paywall.

## 131. Pricing experiments

Harga eksperimen yang pernah diusulkan:

- Organization Pro: Rp49.000/bulan.
- Business Pro: Rp149.000/bulan.

Angka tersebut hanya hipotesis eksperimen dan bukan harga final. Uji tiga pendekatan:

1. Interview price sensitivity.
2. Landing page dengan paket harga.
3. Paid pilot dengan invoice sederhana kepada mitra yang bersedia.

## 132. Unit economics

Track:

- Cost per acquired organization.
- Cost per active project.
- Cost of AI per active user.
- Hosting cost per active tenant.
- Support cost per project.
- Gross margin per organization.
- Renewal rate.
- Churn.
- Transaction fee gross/net bila relevan.

Jangan menganggap setiap user baru membawa revenue. Pendapatan institusi perlu dibandingkan dengan biaya implementasi, onboarding, support, hosting, security, dan compliance.

---

# BAGIAN XIII. VALIDASI DAN PRODUCT ANALYTICS

## 133. Discovery interview

Target riset awal:

- 30 mahasiswa dari program studi/fakultas yang berbeda.
- 10 pengurus organisasi/panitia.
- 10 UMKM atau pemberi proyek.

Jumlah ini adalah target eksperimen kualitatif, bukan sampel representatif secara statistik.

## 134. Interview guide - mahasiswa

1. Ceritakan proyek atau kegiatan terakhir yang kamu kerjakan.
2. Bagaimana kamu menemukan anggota tim?
3. Apa bagian paling sulit ketika mencari partner?
4. Berapa lama proses pencarian berlangsung?
5. Pernahkah kamu gagal ikut proyek karena tidak menemukan orang yang tepat?
6. Bagaimana kamu mengatur task dan deadline?
7. Di mana kamu menyimpan bukti pekerjaan?
8. Apakah pernah memperoleh penghasilan dari skill?
9. Apa yang membuatmu tidak percaya pada sebuah lowongan/proyek?
10. Apa yang membuatmu mau kembali menggunakan platform?

Jangan membuka interview dengan menjelaskan semua fitur agar jawaban tidak dipengaruhi ide founder.

## 135. Interview guide - organisasi

1. Bagaimana organisasi membuat kebutuhan anggota/kru?
2. Kanal apa yang digunakan?
3. Berapa lama mengisi posisi yang kosong?
4. Peran apa yang paling sulit ditemukan?
5. Bagaimana pembagian tugas dilakukan?
6. Apa yang sering gagal saat acara/proyek berjalan?
7. Bagaimana kontribusi anggota dicatat?
8. Apa yang saat ini sudah bekerja baik dan tidak ingin diganti?
9. Siapa yang berwenang memutuskan penggunaan platform?
10. Apakah organisasi memiliki anggaran software?

## 136. Interview guide - UMKM/perusahaan

1. Pekerjaan digital apa yang pernah dialihkan ke freelancer?
2. Bagaimana mencari orang tersebut?
3. Bagaimana menentukan ruang lingkup dan harga?
4. Kesalahan apa yang pernah terjadi?
5. Bagaimana memeriksa kualitas pekerjaan?
6. Apakah bersedia bekerja dengan mahasiswa?
7. Bagaimana pembayaran dilakukan?
8. Dokumen/kontrak apa yang dibutuhkan?
9. Berapa frekuensi kebutuhan tersebut?
10. Apakah bersedia mencoba pilot berbayar?

## 137. Concierge MVP experiment

Sebelum membuat seluruh automation:

1. Rekrut beberapa organisasi pilot.
2. Minta mereka mengirim brief nyata.
3. Kumpulkan profil mahasiswa secara sukarela.
4. Lakukan matching secara manual menggunakan spreadsheet internal yang aman.
5. Perkenalkan kandidat kepada pemilik proyek.
6. Amati acceptance rate.
7. Bantu tim memakai prototype workspace.
8. Catat hambatan.
9. Ikuti proyek sampai selesai.
10. Minta feedback dari kedua sisi.

Data concierge MVP harus diperlakukan sebagai data pribadi dan tidak boleh dibagikan tanpa izin.

## 138. Pilot targets

Target awal yang pernah diusulkan:

- 100 mahasiswa.
- 5 organisasi.
- 5 UMKM.
- Minimal 10 project nyata untuk pengujian.

Target tersebut adalah skenario pilot, bukan bukti ukuran pasar atau product-market fit.

## 139. North Star Metric

**Completed Projects with Confirmed Contributions per 30 Days.**

Definisi:

Jumlah proyek yang berubah menjadi completed dalam periode 30 hari dan menghasilkan setidaknya satu contribution record yang dikonfirmasi pemilik proyek.

Metrik ini lebih dekat dengan nilai inti dibanding jumlah pendaftaran.

## 140. Supporting metrics

### Acquisition

- Landing-to-register conversion.
- Invite acceptance rate.
- Organization acquisition rate.

### Activation

- Profile completion.
- First project view.
- First application.
- First connection request.
- First project published.

### Engagement

- Weekly active collaborators.
- Project actions per active project.
- Returning project owners.
- Tasks updated per active project.

### Value

- Project completion rate.
- Time to first suitable candidate.
- Application-to-acceptance rate.
- Percentage of projects with verified contribution.

### Retention

- Student D7/D30 retention.
- Organization repeat usage.
- Business repeat posting.
- Project owner cohort retention.

### Quality

- Report rate.
- Project cancellation rate.
- Dispute/complaint rate.
- Spam/abuse rate.
- AI correction/rejection rate.

### Business

- Paid organization conversion.
- Business recurring revenue.
- Tenant churn.
- Gross margin.
- Support load per account.

## 141. Event analytics schema

Event analytics harus memakai nama konsisten:

- `account_registered`.
- `email_verified`.
- `profile_completed`.
- `project_created`.
- `project_published`.
- `project_viewed`.
- `application_submitted`.
- `application_accepted`.
- `invitation_sent`.
- `invitation_accepted`.
- `connection_requested`.
- `connection_accepted`.
- `task_created`.
- `task_completed`.
- `project_completed`.
- `portfolio_record_created`.
- `ai_request_submitted`.
- `notification_opened`.

Jangan mengirim email, nama lengkap, isi pesan, atau data pribadi langsung ke analytics event. Gunakan pseudonymous identifiers dan minimisasi data.

## 142. Decision gates

### Gate A - Problem validation

Lanjut ke MVP hanya jika ditemukan pola masalah yang berulang dan cukup penting dari lebih dari satu segmen.

### Gate B - Supply/demand balance

Jangan membuka pendaftaran luas jika belum ada cukup proyek nyata.

### Gate C - Workflow value

Lanjutkan pengembangan workspace jika proyek yang dicoba memang membutuhkan koordinasi.

### Gate D - Repeat behavior

Perluas hanya jika organisasi atau pemberi proyek kembali menggunakan layanan.

### Gate E - Willingness to pay

Kembangkan paket berbayar setelah ada bukti pihak yang bersedia membayar.

---

# BAGIAN XIV. ROADMAP DAN KEPUTUSAN

## 143. Roadmap 0-14 hari

- Selesaikan problem discovery.
- Validasi 3-5 masalah utama.
- Rekrut design partners.
- Definisikan scope MVP.
- Lakukan usability test low-fidelity.
- Tentukan nama final setelah pemeriksaan merek.
- Setujui data/privacy boundary.

## 144. Roadmap 15-30 hari

- Finalisasi user journey.
- Finalisasi design system.
- Finalisasi schema dan RLS design.
- Finalisasi API contract.
- Implementasi auth dan profile.
- Implementasi project board.
- Setup automated tests.

## 145. Roadmap 31-60 hari

- Implement people network.
- Implement team application/invitation.
- Implement workspace.
- Implement portfolio record.
- Integrasikan matching service.
- Integrasikan AI Copilot dengan guardrails.
- Implement notification center.
- Jalankan staging RLS test.

## 146. Roadmap 61-90 hari

- Closed beta.
- Pilot project nyata.
- Load test baseline.
- Security review.
- Bug fixing.
- Uji pricing.
- Evaluasi product metrics.
- Putuskan lanjut/pivot/stop berdasarkan bukti.

Roadmap ini adalah target kerja yang perlu disesuaikan dengan kapasitas tim dan hasil testing. Jangan memaksakan tanggal rilis jika quality/security gate belum lulus.

## 147. Risks and mitigations

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Tidak ada cukup proyek | User tidak kembali | Concierge MVP, seed project nyata, organisasi design partner |
| Tidak ada kandidat berkualitas | Owner berhenti memakai | Profil yang relevan, quality signals, moderation |
| Marketplace imbalance | Salah satu sisi tidak aktif | Beachhead market dan supply/demand sequencing |
| Scam pekerjaan | Kerugian pengguna | Business review, report, no false payment protection |
| Fake skill | Salah matching | Bukti kontribusi, label claim vs verified |
| Data leakage | Dampak privasi tinggi | RLS, policy, least privilege, security tests |
| RLS policy salah | Cross-tenant access | Integration tests dengan runtime role |
| AI hallucination | Informasi salah | Human confirmation, source context, disclaimers |
| AI provider down | Copilot unavailable | graceful degradation |
| AI cost spike | Biaya meningkat | quota, token limit, budget alert |
| Glass menurunkan readability | UX buruk | contrast testing, fallback, high contrast |
| Mobile overflow | Pengalaman buruk | viewport matrix, device QA |
| Server overload | 5xx dan downtime | load testing, queue, metrics, capacity planning |
| Third-party outage | Fitur tidak tersedia | provider status, retry, fallback |
| Nama brand bentrok | Rebranding/legal cost | DJKI/domain check |
| Kampus tidak memberi izin | Pilot tertunda | jalankan pilot terbatas non-affiliated atau cari perjanjian resmi |

## 148. Open decisions

Keputusan berikut belum boleh dianggap final:

- Brand name and trademark availability.
- Prosedur verifikasi mahasiswa.
- Sumber identitas kampus.
- Apakah organisasi pilot dikelola oleh tenant role atau organization entity terpisah.
- Apakah proyek bisnis membutuhkan KYC level tertentu.
- Kebijakan konten dan moderasi.
- Retensi data AI.
- AI provider dan region pemrosesan.
- Payment provider jika fitur pembayaran dikembangkan.
- SLA universitas.
- Harga produk.
- Hosting region.
- Backup retention.
- Push notification provider.
- File scanning provider.
- Legal review dan DPA.

## 149. Release acceptance criteria

### Product

- Mahasiswa dapat membuat profil.
- Mahasiswa dapat mencari peluang.
- Mahasiswa dapat mencari orang.
- Mahasiswa dapat mengajukan diri/mengirim koneksi.
- Owner dapat menerima anggota.
- Tim dapat mengelola task.
- Owner dapat menyelesaikan proyek.
- Portofolio mencatat kontribusi dengan status yang jujur.

### UI/UX

- Referensi desain telah diterjemahkan menjadi design system.
- Halaman publik dan aplikasi konsisten.
- Light/dark mode lengkap.
- Glass settings berfungsi dan mempunyai fallback.
- Responsive test lulus pada viewport target.
- Tidak ada overflow/collision.
- Keyboard/focus/modal/reduced motion diuji.
- Empty/loading/error/success states tersedia.

### Security

- Auth tests lulus.
- RLS isolation tests lulus dengan runtime role.
- IDOR tests lulus.
- CSRF/CORS benar.
- Rate limits diuji.
- Secrets tidak ada di source/log.
- Audit log aksi sensitif.
- Vulnerability scan ditinjau.

### Operations

- Build reproducible dengan lockfile.
- Docker image build berhasil.
- Migration dan seed berhasil pada database bersih.
- Backup/restore diuji.
- Health check dan alerts aktif.
- Rollback tervalidasi.
- Load test diselesaikan.

### Legal and governance

- Privacy policy.
- Terms of service.
- Community guidelines.
- Report/appeal workflow.
- Data processing review.
- Permission penggunaan identitas/brand kampus.

## 150. Definition of Done

Sebuah fitur dianggap selesai hanya jika:

1. Masalah dan user story jelas.
2. Acceptance criteria tertulis.
3. UI memiliki semua state.
4. API validation tersedia.
5. Authorization policy tersedia.
6. Tenant/RLS rule ditinjau.
7. Database constraints/indexes ditinjau.
8. Unit/feature/integration test tersedia.
9. Responsive dan accessibility test dijalankan.
10. Analytics tidak mengumpulkan data berlebihan.
11. Dokumentasi diperbarui.
12. Log dan monitoring tersedia jika penting.
13. Fitur dapat dipulihkan atau dinonaktifkan jika gagal.
14. Product owner menyetujui perilaku final.

---

# BAGIAN XV. STRUKTUR REPOSITORY DAN PANDUAN ENGINEERING

## 151. Struktur repository starter

```text
kolabriva/
├── .github/
│   └── workflows/
│       ├── ci.yml
│       └── deploy.yml
├── docs/
│   ├── KOLABRIVA-PRODUCT-MASTER-SPECIFICATION.md
│   ├── ARCHITECTURE.md
│   ├── DEPLOYMENT.md
│   ├── MVP-COVERAGE.md
│   ├── QA-CHECKLIST.md
│   ├── QA-RESULTS.md
│   ├── SECURITY.md
│   ├── USE-CASES.md
│   ├── UX-SYSTEM.md
│   ├── releases/
│   ├── validation/load/
│   └── previews/
├── infra/
│   ├── local/
│   ├── mailpit/
│   ├── nginx/
│   ├── php/
│   └── postgres/
├── matcher/
│   ├── Cargo.toml
│   ├── resources/
│   └── src/
│       ├── main.rs
│       ├── matching.rs
│       └── routes.rs
├── server/
│   ├── app/
│   │   ├── Domain/
│   │   ├── Http/Controllers/
│   │   ├── Http/Middleware/
│   │   ├── Http/Requests/
│   │   ├── Infrastructure/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/
│   │   └── sql/
│   ├── public/
│   │   └── assets/
│   │       ├── audio/
│   │       ├── fonts/
│   │       ├── media/
│   │       ├── public/
│   │       ├── shared/
│   │       └── workspace/
│   ├── resources/views/
│   ├── routes/
│   └── tests/
├── tests/
│   ├── browser/
│   └── load/
├── Dockerfile
└── docker-compose.yml
```

## 152. Coding conventions

### PHP/Laravel

- PSR-12.
- Controller tipis.
- Business rule pada service/domain layer.
- Form Request untuk validation kompleks.
- Policy untuk authorization.
- API Resource untuk response shape.
- Enum atau constants untuk status.
- Database transaction untuk operasi multi-step.
- `afterCommit` untuk event yang tidak boleh dikirim sebelum data commit.
- No mass assignment tanpa guarded/fillable review.

### Rust

- `cargo fmt`.
- `cargo clippy` tanpa warning yang tidak ditinjau.
- Typed request/response struct.
- Validate semua input.
- Limit payload.
- Constant-time secret compare.
- Structured logs tanpa secret.
- Graceful shutdown.
- Health/readiness endpoints tidak membocorkan informasi internal.

### JavaScript

- Komponen dan handler memiliki tanggung jawab jelas.
- Jangan membuat global mutable state tanpa kebutuhan.
- API client terpusat.
- Loading/error state standar.
- Escape/render konten user dengan aman.
- Hindari event listener ganda.
- Abort request yang sudah tidak relevan jika sesuai.
- Jangan menaruh credential pada browser.

### CSS

- Design tokens untuk spacing, radius, color, type, shadow, motion.
- Mobile-first bila cocok.
- Gunakan grid/flex untuk layout.
- Hindari angka magic tanpa token.
- CSS custom properties untuk glass settings.
- Dark mode dengan semantic tokens.
- Reduced motion.
- Focus states.
- Fallback `backdrop-filter`.

## 153. API error standard

Respons error tidak boleh mengandung stack trace, SQL, file path, atau secret.

Format konseptual:

```json
{
  "message": "Tidak dapat menyelesaikan permintaan.",
  "code": "PROJECT_NOT_ACCESSIBLE",
  "errors": {},
  "request_id": "correlation-id"
}
```

`errors` hanya diisi untuk validation errors. `request_id` membantu support menemukan log tanpa meminta pengguna membagikan informasi sensitif.

## 154. Status code guideline

- `200` - berhasil membaca atau memperbarui.
- `201` - resource baru dibuat.
- `202` - proses asynchronous diterima.
- `204` - berhasil tanpa response body.
- `400` - request malformed.
- `401` - belum terautentikasi.
- `403` - tidak memiliki hak.
- `404` - resource tidak ditemukan atau disembunyikan sesuai policy.
- `409` - conflict state/duplikasi.
- `422` - validation/business rule error.
- `429` - rate limited.
- `500` - server error generik.
- `503` - dependency/service tidak tersedia sementara.

## 155. Environment variables

Nama dan penggunaan harus dicatat dalam `.env.example`, tetapi nilainya tidak boleh berisi secret produksi.

Variabel baseline:

- `APP_ENV`.
- `APP_KEY`.
- `APP_DEBUG`.
- `APP_URL`.
- `ASSET_URL`.
- `APP_TIMEZONE`.
- `DB_CONNECTION`.
- `DB_HOST`.
- `DB_PORT`.
- `DB_DATABASE`.
- `DB_USERNAME`.
- `DB_PASSWORD`.
- `MIGRATION_DB_USERNAME`.
- `MIGRATION_DB_PASSWORD`.
- `REDIS_HOST`.
- `REDIS_PASSWORD`.
- `SESSION_SECURE_COOKIE`.
- `SANCTUM_STATEFUL_DOMAINS`.
- `GOOGLE_CLIENT_ID`.
- `GOOGLE_CLIENT_SECRET`.
- `GOOGLE_REDIRECT_URI`.
- `AI_BASE_URL`.
- `AI_API_KEY`.
- `AI_MODEL`.
- `AI_TIMEOUT`.
- `MATCHER_URL`.
- `MATCHER_API_KEY`.
- `MAIL_*`.
- `TRUSTED_PROXIES`.

## 156. Background scheduler

Jika scheduler digunakan:

- Gunakan satu scheduler leader atau lock distributed.
- Hindari menjalankan job ganda di setiap instance.
- Setiap scheduled job idempotent.
- Catat hasil.
- Alert jika job tidak berjalan.
- Batasi data yang dibaca.

## 157. Backup and disaster recovery

- Tetapkan RPO dan RTO yang realistis.
- Backup database otomatis.
- Backup file storage terpisah.
- Enkripsi backup.
- Batasi akses backup.
- Simpan salinan di lokasi terpisah.
- Uji restore berkala.
- Uji pemulihan setelah migration gagal.
- Dokumenkan siapa yang dapat menjalankan disaster recovery.

## 158. Support and operations

- Sediakan halaman bantuan.
- Sediakan jalur report.
- Sediakan email support yang valid.
- Tetapkan jam support dan target response.
- Buat template incident.
- Catat bug report dengan request id.
- Jangan meminta password atau OTP melalui support.
- Buat prosedur verifikasi identitas sebelum support mengubah akun.

---

# BAGIAN XVI. GLOSARIUM DAN RUJUKAN

## 159. Glossary

**AI Copilot** - asisten AI untuk menyusun dan merencanakan proyek; bukan pengambil keputusan final.

**API** - antarmuka yang digunakan frontend atau service lain untuk berkomunikasi dengan backend.

**Application** - pengajuan mahasiswa untuk bergabung ke proyek.

**Authentication** - proses membuktikan identitas akun.

**Authorization** - proses menentukan tindakan apa yang boleh dilakukan user.

**Availability** - waktu yang tersedia untuk mengerjakan proyek.

**BOLA/IDOR** - kelemahan ketika pengguna dapat mengakses objek milik pihak lain dengan mengubah identifier.

**CDN** - jaringan distribusi konten untuk menyajikan aset dari lokasi yang lebih dekat ke pengguna.

**CI/CD** - pipeline integrasi, pengujian, build, dan deployment.

**Contribution record** - catatan kontribusi proyek yang dikonfirmasi berdasarkan proses tertentu.

**CSRF** - serangan yang memanfaatkan session browser untuk melakukan aksi tanpa persetujuan yang sah.

**Glass strength** - parameter visual untuk mengatur intensitas material Liquid Glass.

**Idempotency** - operasi yang diulang dengan key/identitas sama tidak menghasilkan efek ganda.

**MVP** - versi minimum yang cukup untuk menguji nilai inti produk.

**NOBYPASSRLS** - atribut role PostgreSQL yang tidak mengabaikan row-level security.

**Opportunity** - proyek/kebutuhan yang dapat diikuti.

**Project owner** - pihak yang bertanggung jawab atas brief, anggota, dan keputusan proyek.

**RLS** - PostgreSQL Row-Level Security yang memfilter baris berdasarkan policy.

**SaaS** - software yang disediakan sebagai layanan berlangganan.

**Tenant** - organisasi/institusi yang memiliki ruang data dan konfigurasi sendiri.

**Verified** - status yang harus menjelaskan metode dan pihak yang melakukan verifikasi.

**WAF** - Web Application Firewall untuk membantu memfilter trafik berbahaya.

**WCAG** - Web Content Accessibility Guidelines.

## 160. Referensi teknis resmi

Referensi berikut digunakan sebagai dasar verifikasi teknologi dan standar. Versi dokumentasi dapat berubah; periksa ulang saat implementasi dan sebelum rilis.

### Laravel

- Laravel 13 release notes: https://laravel.com/php/docs/releases
- Laravel 13 deployment: https://laravel.com/php/docs/deployment
- Laravel 13 Sanctum: https://laravel.com/php/docs/13.x/sanctum
- Laravel 13 rate limiting: https://laravel.com/php/docs/13.x/rate-limiting

### PostgreSQL

- PostgreSQL 18 Row Security Policies: https://www.postgresql.org/docs/18/ddl-rowsecurity.html
- PostgreSQL 18 CREATE POLICY: https://www.postgresql.org/docs/18/sql-createpolicy.html
- PostgreSQL 18 SET: https://www.postgresql.org/docs/18/sql-set.html

### Security

- OWASP Application Security Verification Standard: https://asvs.owasp.org/
- OWASP Password Storage Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- OWASP Session Management Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- OWASP API Security Project: https://owasp.org/www-project-api-security/
- OWASP Cheat Sheet Series: https://cheatsheetseries.owasp.org/

### Accessibility and performance

- WCAG 2.2: https://www.w3.org/TR/WCAG22/
- MDN prefers-reduced-motion: https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-motion
- Web Vitals: https://web.dev/articles/vitals

### Rust and infrastructure

- Rust documentation: https://doc.rust-lang.org/
- Axum documentation: https://docs.rs/axum/latest/axum/
- Docker documentation: https://docs.docker.com/
- Redis documentation: https://redis.io/docs/latest/
- Nginx documentation: https://nginx.org/en/docs/

### Indonesia: data protection

- Undang-Undang Republik Indonesia Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi: https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022

## 161. Referensi visual yang disediakan pengguna

Lima nama berkas berikut mengidentifikasi bahan acuan yang disimpan secara lokal oleh pemilik proyek. Tabel merangkum arahan desainnya. Hasil penerapan tersedia pada [pratinjau antarmuka Kolabriva](UX-SYSTEM.md#penerapan-pada-aplikasi).

| File | Arahan desain |
|---|---|
| `image.webp` | Material Liquid Glass: transparansi, blur, highlight, depth, dan kombinasi kartu |
| `image(1).png` | Komposisi mobile: layar onboarding dan dashboard mobile |
| `image(1).webp` | Dashboard desktop: sidebar, topbar, grid, widget dan visual hierarchy |
| `image(2).webp` | Login mobile: visual latar dan form foreground |
| `image(2).png` | Login desktop: dua kolom dengan visual kiri dan form kanan |

Tidak ada gambar mockup generik baru yang disisipkan dalam dokumen ini. Setiap ilustrasi produk pada tahap desain harus dibuat khusus untuk KOLABRIVA dan menggunakan data/konteks yang relevan dengan proyek mahasiswa.

## 162. Status dokumen dan tanggung jawab perubahan

Dokumen ini adalah master specification versi 1.0. Perubahan besar harus memiliki:

- Alasan perubahan.
- Bukti pengguna atau kebutuhan bisnis.
- Halaman/modul terdampak.
- Dampak API/database/security.
- Dampak desain dan aksesibilitas.
- Acceptance criteria.
- Test plan.
- Catatan versi.

## 163. Change log

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 11 Desember 2026 | Master specification disusun dari product brief, source starter yang diperiksa, kebutuhan visual pengguna, dan referensi teknis resmi. |
| 1.1 | 11 Desember 2026 | Ruang pengelola pilot, CMS, layanan kampus berbasis formulir, foto profil, pilihan nada, animasi pembuka, navigasi responsif dan kolom Studio AI diselaraskan dengan implementasi dan hasil pengujian. |
| 1.2 | 12 Desember 2026 | Kontur poni navbar dan efek kaca memakai satu siluet. Tampilan pembuka mengikuti tema sejak awal. Pengelola dapat membaca, membuat, menyunting dan menghapus CMS serta fitur. Gambar bisa diunggah, dilihat, dipangkas, diputar, diganti atau dilepas dalam formulir. Galeri, pengaturan tujuh modul bawaan dan pemulihan keanggotaan tersedia di konsol. Profil baru diperiksa pada empat peran kampus. |

## 164. Keputusan produk final

KOLABRIVA diposisikan sebagai **The Student Project Economy**.

Produk intinya bukan kumpulan fitur sosial, freelance, task management, dan AI yang berdiri sendiri. Produk intinya adalah satu siklus yang saling menguatkan:

1. Kebutuhan ditemukan.
2. Proyek dijelaskan.
3. Orang yang sesuai ditemukan.
4. Tim dibentuk dengan persetujuan anggota.
5. Pekerjaan dipecah dan dikelola.
6. Hasil diserahkan dan dikonfirmasi.
7. Kontribusi dicatat secara jujur.
8. Pengalaman membuka peluang berikutnya.

AI mempercepat penulisan brief, pencarian struktur, perencanaan, dan refleksi. Liquid Glass memberi identitas visual. Laravel menjadi business platform. Rust mendukung matching. PostgreSQL menyimpan data dan menerapkan isolasi baris. RLS, application authorization, security testing, dan operational controls bekerja bersama.

KOLABRIVA baru layak diperluas ke universitas lain setelah pilot UIN Suska menunjukkan bahwa proyek benar-benar dipublikasikan, tim benar-benar terbentuk, hasil benar-benar selesai, kontributor memperoleh manfaat, dan pemilik proyek bersedia kembali menggunakan platform.

**Prinsip yang tidak boleh berubah: KOLABRIVA harus berguna sebelum terlihat canggih, dapat dipercaya sebelum diperluas, dan terbukti memberi nilai sebelum dimonetisasi.**

---

**Akhir dokumen.**
