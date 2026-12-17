# PRD.md

Product Requirements Document: Aplikasi Pendataan Nilai & Eligible SNBP (SMK)

Versi: 1.3 · Status: Siap Implementasi

---

## 1. Latar Belakang

Sekolah perlu mengelola nilai siswa selama 6 semester dan menentukan siswa eligible SNBP berdasarkan peringkat nilai. Proses manual (spreadsheet terpisah, perhitungan peringkat manual, pendaftaran lewat formulir kertas) rawan salah, lambat, dan sulit diaudit. Siswa juga tidak punya akses transparan terhadap posisi mereka.

## 2. Tujuan

| # | Tujuan | Indikator keberhasilan |
|---|---|---|
| T1 | Menyimpan nilai semester 1–6 yang terstruktur per tahun ajaran | 100% nilai terpusat, tanpa duplikasi |
| T2 | Menghitung peringkat otomatis per semester (kelas dan jurusan) | Ranking selesai ≤ 1 menit setelah import |
| T3 | Memberi siswa akses transparan ke nilai dan peringkat | Siswa dapat melihat data tanpa bantuan admin |
| T4 | Memfasilitasi pendaftaran eligible SNBP mandiri yang adil | Status eligible/cadangan akurat dan dapat diaudit |
| T5 | Mengurangi beban kerja admin | Input nilai satu jurusan via Excel ≤ 5 menit |

## 3. Pengguna

| Role | Deskripsi | Perangkat umum |
|---|---|---|
| Admin | Mengelola seluruh data dan pengaturan (global) | Laptop |
| Guru BK | Memantau nilai, peringkat, dan eligible (hanya lihat) | Laptop/HP |
| Siswa | Melihat nilai dan peringkat sendiri, mendaftar eligible | HP (dominan) |

## 4. Ruang Lingkup

**Termasuk (In scope)**

- Autentikasi 3 role.
- Master data: jurusan, tahun ajaran, kelas, mapel, kurikulum per tingkat/jurusan, siswa.
- Riwayat kelas per tahun ajaran (kenaikan kelas).
- Import nilai `.xls` per kelas atau jurusan dengan validasi penuh.
- Nilai semester 1–5 (mapel) dan semester 6 (PKL).
- Peringkat per semester (kelas dan jurusan), peringkat SNBP semester 1–5.
- Modul SNBP: sakelar aktif oleh admin, kuota per jurusan (jumlah), pendaftaran mandiri, status eligible/cadangan dinamis, finalisasi.
- Ekspor laporan, audit log.

**Tidak termasuk (Out of scope, versi 1)**

- Input nilai oleh guru mapel.
- Integrasi langsung ke sistem SNPMB/PDSS pusat.
- Cetak rapor, absensi, pembayaran.
- Aplikasi mobile native (cukup web responsif).
- Bobot nilai atau mapel peminatan khusus.

## 5. Asumsi

1. Semester 1–2 = kelas X, 3–4 = XI, 5–6 = XII; semester 6 adalah nilai PKL berupa satu angka akhir skala 0–100.
2. Siswa tetap pada satu jurusan selama 3 tahun.
3. Kuota SNBP ditetapkan admin dalam bentuk jumlah siswa per jurusan (persentase hanya acuan aturan pusat).
4. Peringkat tidak memakai pembobotan; rata-rata SNBP adalah rata-rata seluruh nilai mapel semester 1–5.
5. Status eligible dihitung dari urutan **siswa yang mendaftar secara mandiri** (diurutkan menurut rata-rata SNBP, lalu mapel prioritas yang ditetapkan admin sesuai `rules.md` R-SNBP-07): pendaftar urutan 1 sampai kuota = eligible, sisanya = cadangan.
6. Periode SNBP dikaitkan ke tahun ajaran saat siswa di kelas XII. Siswa tinggal kelas mengikuti periode tahun ajaran ia benar-benar duduk di kelas XII; nilai semester yang diulang memakai nilai terbaru.
7. Siswa pindahan wajib melengkapi nilai mulai dari semester 1 agar dapat masuk peringkat SNBP.

## 6. User Stories

### Admin

- A1. Sebagai admin, saya mengelola jurusan, tahun ajaran, kelas, dan siswa agar data induk lengkap.
- A2. Sebagai admin, saya mengatur daftar mapel dan urutannya per tingkat dan jurusan karena mapel tiap tingkat bisa berbeda.
- A3. Sebagai admin, saya memindahkan siswa ke kelas baru tiap tahun ajaran tanpa menghapus riwayat.
- A4. Sebagai admin, saya mengunduh template Excel, mengisi, dan mengimpor nilai per kelas atau jurusan.
- A5. Sebagai admin, saya mendapat pesan jelas bila ada nilai kosong atau salah dan import dibatalkan seluruhnya.
- A6. Sebagai admin, saya melihat peringkat kelas dan jurusan tiap semester.
- A7. Sebagai admin, saya mengaktifkan modul SNBP dan mengatur kuota tiap jurusan.
- A8. Sebagai admin, saya menutup dan memfinalisasi pendaftaran sehingga hasil menjadi tetap.
- A9. Sebagai admin, saya mengelola akun (reset password, nonaktifkan).

### Guru BK

- B1. Sebagai guru BK, saya melihat nilai siswa dan peringkat per semester.
- B2. Sebagai guru BK, saya melihat daftar eligible dan cadangan SNBP per jurusan.
- B3. Sebagai guru BK, saya mengekspor daftar untuk bimbingan (hanya baca).

### Siswa

- S1. Sebagai siswa, saya melihat nilai per mapel untuk tiap semester.
- S2. Sebagai siswa, saya melihat peringkat kelas dan jurusan saya per semester.
- S3. Sebagai siswa kelas XII, saya melihat rata-rata dan peringkat SNBP saya.
- S4. Sebagai siswa, saya mendaftar eligible SNBP secara mandiri saat modul aktif.
- S5. Sebagai siswa, saya melihat status saya (eligible atau cadangan), posisi saya di antara pendaftar, dan kapan status itu terakhir berubah.
- S6. Sebagai siswa, saya dapat membatalkan pendaftaran selama periode masih terbuka.

## 7. Kebutuhan Fungsional

Prioritas: **P0** wajib rilis pertama, **P1** penting, **P2** nanti.

### 7.1 Autentikasi dan Akun

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-01 | Login dengan username dan password; logout | P0 |
| FR-02 | Tiga role: admin, bk, siswa; akses dibatasi per role | P0 |
| FR-03 | Akun siswa dibuat otomatis saat data siswa diimpor/dibuat (username = NIS, password awal `siswa123`). Password awal guru BK = `guru123`, admin = `admin123` | P0 |
| FR-04 | Paksa ganti password pada login pertama | P0 |
| FR-05 | Admin dapat reset password dan menonaktifkan akun | P0 |

### 7.2 Master Data

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-10 | CRUD jurusan, tahun ajaran, kelas, siswa | P0 |
| FR-11 | CRUD mapel (kode, nama, kelompok, aktif) | P0 |
| FR-12 | Kurikulum: mapel mana yang berlaku di tingkat dan jurusan tertentu, dengan urutan yang dapat diatur (drag-and-drop atau input angka) | P0 |
| FR-13 | Salin kurikulum dari jurusan/tingkat lain | P1 |
| FR-14 | Import data siswa dari Excel | P1 |
| FR-15 | Penempatan dan kenaikan kelas massal per tahun ajaran; riwayat tersimpan | P0 |
| FR-16 | Status siswa: aktif, lulus, pindah, keluar | P1 |

### 7.3 Import Nilai

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-20 | Pilih tahun ajaran, semester, dan cakupan (kelas **atau** jurusan + tingkat) | P0 |
| FR-21 | Unduh template `.xls` dengan kolom mapel sesuai urutan kurikulum dan daftar siswa terisi | P0 |
| FR-22 | Unggah file `.xls` (juga menerima `.xlsx`), maksimal 5 MB | P0 |
| FR-23 | Validasi penuh sebelum simpan: semester belum dikunci, semester sesuai tingkat, header cocok, NIS dikenal dan sesuai cakupan, semua siswa aktif dalam cakupan ada di file, nilai numerik 0–100 maksimal 2 desimal, tidak ada sel kosong, tidak ada NIS ganda, tidak ada siswa yang periode SNBP-nya sudah final | P0 |
| FR-24 | Bila ada **satu saja** error (termasuk nilai kosong), import dibatalkan total; tidak ada data tersimpan | P0 |
| FR-25 | Tampilkan notice berisi daftar error (baris, kolom, alasan) dan tombol unduh laporan error | P0 |
| FR-26 | Pratinjau ringkasan (jumlah siswa, mapel) dan konfirmasi sebelum menimpa nilai yang sudah ada | P0 |
| FR-27 | Import nilai PKL (semester 6, satu angka skala 0–100) dengan template terpisah | P0 |
| FR-28 | Riwayat import (siapa, kapan, hasil) | P1 |

### 7.4 Nilai dan Ranking

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-30 | Admin dapat melihat dan mengoreksi nilai individual (tercatat di audit log) | P0 |
| FR-30a | Admin dapat melengkapi nilai semester awal (mulai semester 1) bagi siswa pindahan (tercatat di audit log, tanpa mengubah peringkat kelas tahun ajaran lampau) | P0 |
| FR-30b | Admin mengunci nilai per semester setelah selesai input; selama terkunci seluruh import/koreksi/input nilai ditolak, dan admin dapat membuka kunci kembali bila dibutuhkan perbaikan (tercatat di audit log) | P0 |
| FR-31 | Ranking dihitung otomatis setelah import atau koreksi | P0 |
| FR-32 | Per semester: rata-rata, rank kelas, rank jurusan (paralel) | P0 |
| FR-33 | Siswa dengan nilai belum lengkap ditandai dan tidak masuk peringkat; mereka disaring sebelum peringkat dihitung sehingga tidak memengaruhi peringkat dan total siswa lain | P0 |
| FR-34 | Ranking SNBP: rata-rata **seluruh nilai mapel** semester 1–5 per jurusan untuk siswa kelas XII pada satu periode (tahun ajaran); siswa tinggal kelas memakai nilai terbaru tiap semester | P0 |
| FR-35 | Ekspor ranking ke Excel/PDF | P1 |
| FR-36 | Grafik perkembangan nilai antar semester untuk siswa | P2 |

### 7.5 Modul SNBP

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-40 | Modul nonaktif secara default; hanya admin yang dapat mengaktifkan. Sakelar `is_aktif` (tampil/tidak) dan tahap periode (draft, buka, tutup, final) diatur sesuai `rules.md` R-SNBP-10a | P0 |
| FR-41 | Saat modul belum dibuka (nonaktif atau masih draft), menu SNBP siswa menampilkan "belum dibuka"; guru BK tidak melihat data pendaftaran | P0 |
| FR-42 | Admin mengatur kuota sebagai **angka** per jurusan per periode; jurusan tanpa kuota dianggap 0; **deadline pendaftaran (`tanggal_tutup`) wajib diatur** saat periode dibuka (`tanggal_buka` opsional) | P0 |
| FR-42a | Admin mengatur daftar **mapel prioritas** (skala prioritas berurutan) per jurusan pada periode SNBP sebagai aturan pemutus nilai imbang | P0 |
| FR-43 | Hanya siswa aktif yang tercatat di kelas XII pada tahun ajaran periode, dengan nilai semester 1–5 lengkap, yang dapat mendaftar | P0 |
| FR-44 | Siswa melihat rata-rata, peringkat jurusan, dan kuota jurusannya sebelum mendaftar | P0 |
| FR-45 | Pendaftaran satu klik dengan konfirmasi; satu siswa hanya memiliki satu pendaftaran per periode | P0 |
| FR-46 | Status dinamis: pendaftar aktif diurutkan menurut aturan imbang R-SNBP-07; urutan ≤ kuota = **Eligible**; di atas kuota = **Cadangan** | P0 |
| FR-47 | Cadangan otomatis naik bila pendaftar di atasnya membatalkan, bila nilai berubah, bila kuota diubah, atau bila mapel prioritas diubah; halaman siswa menampilkan "Terakhir berubah" | P0 |
| FR-48 | Siswa dapat membatalkan pendaftaran selama periode buka dan belum melewati deadline (`tanggal_tutup`) | P0 |
| FR-48a | Siswa yang membatalkan dapat mendaftar ulang secara mandiri tanpa batas jumlah selama periode masih buka dan belum melewati deadline (`tanggal_tutup`) | P0 |
| FR-49 | Admin menutup periode dan memfinalisasi; sistem menyimpan snapshot status | P0 |
| FR-50 | Setelah final, pendaftaran dan data tidak dapat diubah (kecuali admin membuka kembali, tercatat) | P1 |
| FR-51 | Guru BK dan admin melihat daftar eligible/cadangan per jurusan, ekspor Excel | P0 |

### 7.6 Hak Akses

| Fitur | Admin | Guru BK | Siswa |
|---|---|---|---|
| Master data & akun | Kelola | – | – |
| Import / koreksi nilai | Kelola | – | – |
| Lihat nilai | Semua | Semua (baca) | Milik sendiri |
| Lihat ranking semester | Semua | Semua (baca) | Milik sendiri + posisi |
| Pengaturan & kuota SNBP | Kelola | – | – |
| Daftar eligible SNBP | Lihat semua | Lihat semua (baca) | Daftar / batal / lihat status sendiri |
| Audit log | Lihat | – | – |

## 8. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Kegunaan | Mobile-first; semua halaman siswa nyaman di layar 360 px |
| NFR-02 | Performa | Halaman dimuat ≤ 2 detik (jaringan 4G); import 1 jurusan ≤ 10 detik |
| NFR-03 | Keamanan | HTTPS, hash password, CSRF, rate limit login, otorisasi berbasis Policy |
| NFR-04 | Integritas | Import atomik (transaksi); unique constraint mencegah duplikasi |
| NFR-05 | Auditabilitas | Perubahan nilai, kuota, dan pengaturan tercatat |
| NFR-06 | Ketersediaan | Uptime ≥ 99% pada masa pendaftaran SNBP |
| NFR-07 | Pencadangan | Backup database harian, retensi minimal 30 hari |
| NFR-08 | Aksesibilitas | Kontras teks ≥ 4.5:1, target sentuh ≥ 44 px, dapat dioperasikan keyboard |
| NFR-09 | Bahasa | Antarmuka Bahasa Indonesia |
| NFR-10 | Kapasitas | Mendukung ≥ 2.000 siswa dan 300 pengguna bersamaan |

## 9. Kriteria Penerimaan (contoh utama)

**Import dibatalkan bila ada nilai kosong**
- Diberikan file berisi 1 sel nilai kosong dari 500 sel, ketika admin mengunggah, maka tidak ada baris nilai yang tersimpan, riwayat import berstatus *gagal*, dan notice menyebut baris serta kolom kosong.

**Mapel berbeda antar tingkat**
- Diberikan kurikulum kelas X TKJ berbeda dengan XI TKJ, ketika admin mengunduh template XI TKJ, maka kolom hanya berisi mapel XI TKJ sesuai urutan yang diatur.

**Ranking paralel**
- Diberikan 3 kelas paralel satu jurusan, maka `rank_jurusan` dihitung lintas ketiga kelas, sedangkan `rank_kelas` hanya dalam kelasnya.

**Siswa belum lengkap tidak menggeser peringkat**
- Diberikan 4 siswa sekelas dengan 1 siswa belum lengkap yang rata-ratanya tertinggi, maka 3 siswa lain berperingkat 1–3, total kelas = 3, dan siswa tersebut ditandai "Nilai belum lengkap".

**Modul SNBP nonaktif**
- Ketika modul nonaktif dan siswa membuka halaman pendaftaran (termasuk lewat URL langsung), maka pendaftaran ditolak dan pesan "belum dibuka" tampil.

**Cadangan naik otomatis**
- Diberikan kuota 3 dan 4 pendaftar, ketika pendaftar urutan 2 membatalkan, maka pendaftar urutan 4 berubah dari Cadangan menjadi Eligible tanpa tindakan admin, dan halaman siswa tersebut menampilkan tanggal "Terakhir berubah".

**Aturan imbang**
- Diberikan 2 pendaftar dengan rata-rata SNBP sama dan admin menetapkan Matematika sebagai mapel prioritas 1, maka pendaftar dengan rata-rata nilai Matematika (semester 1–5) lebih tinggi mendapat urutan lebih kecil; bila seluruh mapel prioritas juga sama, dipakai fallback rata-rata semester 5 → 1 lalu NIS terkecil.

**Pembatasan data siswa**
- Ketika siswa A mencoba membuka nilai siswa B lewat URL, maka sistem menolak (403).

## 10. Alur Pengguna Utama

1. **Awal tahun**: admin buat tahun ajaran → kelas → kurikulum → impor siswa → penempatan kelas.
2. **Tiap semester**: admin unduh template → isi → impor → ranking terhitung → siswa dan BK melihat hasil.
3. **Periode SNBP**: admin buat periode (tahun ajaran kelas XII) → atur kuota → aktifkan modul (status buka) → siswa mendaftar → admin memantau → tutup dan finalisasi → BK dan admin mengekspor daftar.

## 11. Rilis dan Fase

| Fase | Isi | Hasil |
|---|---|---|
| 1 | Auth, role, master data, kurikulum, riwayat kelas | Fondasi |
| 2 | Import nilai (template, validasi, atomik), nilai PKL, penguncian nilai per semester | Data masuk |
| 3 | Ranking semester dan dashboard siswa/BK | Transparansi |
| 4 | Modul SNBP lengkap dan finalisasi | Fitur inti SNBP |
| 5 | Ekspor, audit log, grafik, penyempurnaan UI | Polesan |

## 12. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Admin salah unggah ke kelas lain | Nilai tertukar | Validasi NIS terhadap cakupan, konfirmasi timpa, audit log |
| Sengketa peringkat | Kepercayaan menurun | Aturan imbang tertulis, snapshot final |
| Lonjakan akses saat pembukaan | Lambat | Pendaftaran ringan, indeks tepat, server memadai |
| Data awal berantakan | Import gagal berulang | Template resmi, laporan error rinci |

## 13. Keputusan Sekolah

Seluruh keputusan bisnis berikut telah disepakati bersama sekolah:

1. **Rumus rata-rata SNBP**: rata-rata seluruh nilai mapel semester 1–5 (`SUM(nilai) / COUNT(nilai)`).
2. **Aturan imbang di batas kuota**: menggunakan daftar mapel prioritas berurutan yang ditentukan admin per jurusan (`snbp_mapel_prioritas`), dengan fallback semester 5 → 1 lalu NIS terkecil.
3. **Basis status eligible**: berdasarkan urutan di antara siswa yang mendaftar secara mandiri.
4. **Nilai PKL**: satu angka akhir dengan skala 0–100.
5. **Siswa pindahan**: wajib melengkapi nilai mulai dari semester 1 (diinput admin dengan `kelas_id = NULL` agar masuk ranking SNBP tanpa mengubah ranking kelas lama).
6. **Password awal**: siswa = `siswa123` (username = NIS), guru BK = `guru123`, admin = `admin123`; semuanya wajib diganti saat login pertama.
7. **Penguncian nilai per semester**: masuk rilis pertama (P0). Setiap selesai input nilai per semester, admin mengunci semester tersebut; admin dapat membuka kunci kembali bila diperlukan perbaikan (tercatat di audit log).
8. **Daftar ulang setelah batal**: tidak ada batas jumlah daftar ulang; siswa bebas mendaftar ulang secara mandiri selama periode masih buka dan belum melewati deadline waktu pendaftaran (`tanggal_tutup`) yang ditetapkan admin.

## 14. Riwayat Revisi

| Versi | Perubahan |
|---|---|
| 1.0 | Draft awal |
| 1.1 | Penyelarasan antardokumen: aturan imbang lengkap di query status eligible; siswa belum lengkap disaring sebelum ranking; dukungan tinggal kelas (unique key memuat tahun ajaran); periode SNBP dikaitkan ke tahun ajaran kelas XII; arti `is_aktif` vs `status` modul; penanda "Terakhir berubah"; mekanisme izin daftar ulang; penguncian nilai setelah final; validasi import dilengkapi; perbaikan kontras warna `--sukses` dan larangan `--kunyit` sebagai warna teks |
| 1.2 | Memasukkan keputusan sekolah: rumus rata-rata SNBP seluruh mapel sem 1–5; aturan imbang dengan mapel prioritas yang diatur admin (`snbp_mapel_prioritas`); status eligible dari pendaftar mandiri; nilai PKL satu angka skala 100; siswa pindahan melengkapi nilai dari sem 1 (`kelas_id = NULL`); password awal per role (`siswa123`, `guru123`, `admin123`) |
| 1.3 | Memasukkan 2 keputusan terakhir: penguncian nilai per semester masuk P0 (`kunci_semesters`, bisa dibuka kembali admin); daftar ulang setelah batal bebas tanpa batas sebelum deadline `tanggal_tutup` (kolom `izin_daftar_ulang` dihapus). Semua pertanyaan terbuka selesai |
