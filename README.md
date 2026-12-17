# Nilaiku `v2.1`

![Versi](https://img.shields.io/badge/versi-2.1-0E3B43?style=flat-square)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square)

**Nilaiku v2.1** adalah portal web manajemen nilai rapor, pemeringkatan akademik (per kelas & paralel jurusan), pendaftaran mandiri **Eligible SNBP** dengan dukungan verifikasi bukti prestasi, serta cetak **Transkrip Nilai Rapor PDF** untuk jenjang SMK/SMA.

Dirancang dengan antarmuka modern yang tenang, responsif untuk desktop maupun smartphone, dan siap dijalankan di lingkungan lokal maupun shared hosting **cPanel**.

---

## Daftar Isi

1. [Fitur Utama per Peran](#fitur-utama-per-peran)
2. [Aturan Akademik, Peringkat & SNBP](#aturan-akademik-peringkat--snbp)
3. [Teknologi yang Digunakan](#teknologi-yang-digunakan)
4. [Struktur Proyek](#struktur-proyek)
5. [Prasyarat Sistem](#prasyarat-sistem)
6. [Instalasi Lokal](#instalasi-lokal)
7. [Kredensial Bawaan](#kredensial-bawaan)
8. [Panduan Deploy ke cPanel (Split Folder)](#panduan-deploy-ke-cpanel-split-folder)
9. [Pengujian & Kualitas Kode](#pengujian--kualitas-kode)
10. [Dokumen Teknis Pendukung](#dokumen-teknis-pendukung)

---

## Fitur Utama per Peran

Sistem memiliki **4 peran pengguna** dengan pembatasan hak akses berbasis middleware dan policy:

### 1. Administrator (`admin`)
- **Beranda Operasional**:
  - Ringkasan KPI (jurusan aktif, kelas TA aktif, siswa aktif/ditempatkan, pendaftar SNBP).
  - Widget **Progres kelengkapan nilai TA aktif (Semester 1–5)** beserta status kunci tiap semester.
  - Dashboard **Progres Kuota SNBP & Statistik Jurusan** (rata-rata jurusan, jumlah kelas XII, siswa belum lengkap, keterisian kuota, prestasi menunggu verifikasi).
  - Ringkasan 5 aktivitas terbaru dari Audit Log.
- **Pencarian Siswa Cepat (`Ctrl+K`)**: cari siswa berdasarkan Nama, NIS, atau NISN dari halaman mana saja untuk membuka **Profil Lengkap 1 Siswa** (riwayat kelas, nilai Sem 1–5 + PKL, peringkat, status SNBP, dan unduh transkrip PDF).
- **Master Data & Impor Excel**:
  - Kelola **Jurusan**, **Tahun Ajaran**, **Kelas** (termasuk tautan akun Wali Kelas & impor Excel), **Mata Pelajaran**, **Kurikulum per Jurusan & Tingkat** (dengan salin kurikulum & atur urutan), **Siswa** (impor Excel + reset sandi + cetak transkrip PDF), dan **Pengguna** (impor Excel + toggle aktif + reset sandi).
  - **Penempatan & Kenaikan Kelas**: mendukung 3 metode (Impor Excel massal, Naik Kelas 1 Klik dari kelas tahun lalu, Pilih Cepat N siswa) serta aksi massal **Luluskan Siswa Kelas XII** tanpa menghapus arsip nilai/peringkat.
- **Pengelolaan Nilai & Kunci Semester**:
  - **Impor Nilai Semester 1–5** per kelas, per jurusan, atau seluruh jurusan sekaligus dengan validasi atomik (jika ada 1 sel salah/kosong, seluruh impor dibatalkan dan tersedia laporan error `.csv`).
  - **Koreksi Nilai Individual**, **Nilai Siswa Pindahan**, **Impor Nilai PKL (Semester 6)**, dan **Kunci / Buka Kunci Semester** (buka kunci wajib menyertakan alasan tertulis yang dicatat di Audit Log).
  - Penanda otomatis nilai di bawah **KKTP**.
  - **Laporan Ketidaksesuaian Nilai**: meninjau pengaduan siswa terkait selisih nilai rapor fisik dan sistem, dengan opsi menyetujui sekaligus langsung mengoreksi nilai + menghitung ulang peringkat.
- **Peringkat & Modul Eligible SNBP**:
  - Peringkat per semester (kelas & paralel jurusan) serta **Rekap Peringkat Semester 1–5** untuk kelas XII, lengkap dengan ekspor Excel.
  - Pengaturan periode SNBP (`Draft → Dibuka → Ditutup → Final`), jadwal buka/tutup, catatan pengumuman siswa, kuota per jurusan, bobot poin prestasi per tingkat, dan mapel prioritas pemecah nilai imbang.
  - Verifikasi bukti sertifikat prestasi (pratinjau JPG/PNG & PDF langsung di modal), **Tambah Siswa Eligible Manual**, pembatalan pendaftar oleh admin, **Ekspor Excel Pendaftar**, dan **Ekspor Format Siap Input PDSS (`.xlsx`)**.
- **Pengaturan Sekolah & Audit Log**:
  - Atur nama sekolah, alamat, logo sekolah, batas **KKTP**, **Kop Surat Transkrip PDF** (logo kop + baris instansi + kontak), serta **Pengesahan & Tanda Tangan Kepala Sekolah** (kota, nama, NIP, gambar TTD/stempel).
  - **Audit Log** baca-saja yang merangkum seluruh aksi sensitif secara kronologis dan mudah dibaca.

### 2. Guru BK (`bk`) — *Hanya Baca*
- Beranda dengan **Dashboard Progres Kuota SNBP & Statistik Jurusan**.
- **Pencarian Siswa Cepat (`Ctrl+K`)** & halaman Profil Lengkap Siswa + unduh **Transkrip Nilai PDF**.
- Pantau **Nilai Siswa** (dengan penanda `< KKTP`), **Peringkat Semester & Rekap 1–5** (+ Ekspor Excel), serta **Daftar Eligible SNBP** (+ modal pratinjau sertifikat baca-saja, Ekspor Excel, dan Ekspor PDSS).

### 3. Wali Kelas (`wali_kelas`) — *Hanya Baca Khusus Kelas Ampu*
- Beranda menampilkan daftar kelas yang diampu beserta pintasan cepat.
- **Nilai Kelas Ampu** (penanda `< KKTP`), **Ekspor Leger Nilai Kelas (`.xlsx`)**, dan unduh **Transkrip Nilai PDF** khusus siswa di kelasnya.
- **Peringkat Kelas Ampu** (per semester & Rekap 1–5 untuk wali kelas XII) + Ekspor Excel.
- **Pantau Eligible SNBP** khusus siswa dari kelas XII yang diampu.

### 4. Siswa (`siswa`)
- **Beranda**: kartu identitas, rata-rata terbaru, kartu posisi peringkat kelas & jurusan beserta indikator naik/turun, serta status pendaftaran SNBP.
- **Nilai per Mapel (Semester 1–5 & PKL Semester 6)**: penanda nilai di bawah KKTP, tombol **Unduh Transkrip Nilai Rapor PDF**, serta tombol **Lapor Kesalahan Nilai** untuk mengadukan selisih nilai dengan rapor fisik.
- **Peringkat**: tab `Sem 1`–`Sem 5` + tab `Rekap 1–5` (kelas XII), grafik SVG perkembangan rata-rata antar semester dengan sorotan titik aktif, dan ringkasan lintas semester (tanpa menampilkan nilai siswa lain).
- **Pendaftaran Mandiri Eligible SNBP** *(khusus kelas XII saat modul aktif)*: melihat pengumuman sekolah, rekap nilai & peringkat Sem 1–5, konfirmasi kepemilikan prestasi tertinggi + unggah sertifikat (JPG/PNG/PDF), mendaftar atau membatalkan sebelum batas waktu, serta memantau status dinamis/final.

---

## Aturan Akademik, Peringkat & SNBP

1. **Pemetaan Semester ke Tingkat**:
   - Semester `1–2` = Kelas `X` (tingkat 10)
   - Semester `3–4` = Kelas `XI` (tingkat 11)
   - Semester `5–6` = Kelas `XII` (tingkat 12)
2. **Pemeringkatan Akademik**:
   - Hanya siswa dengan nilai lengkap pada semester/rekap terkait yang memperoleh peringkat; siswa belum lengkap tidak memengaruhi urutan siswa lain.
   - Bila siswa mengulang kelas (tinggal kelas), sistem menggunakan nilai dari **tahun ajaran terbaru** pada semester terkait.
   - Nilai **PKL (Semester 6)** dicatat terpisah dan tidak masuk perhitungan rata-rata SNBP Semester 1–5.
3. **Skor & Aturan Pemecah Imbang Eligible SNBP**:
   - **Skor Akhir** = `Rata-rata Semester 1–5` + `Poin Prestasi Terverifikasi` *(1 prestasi tertinggi minimal tingkat Kota/Kabupaten yang telah disetujui admin)*.
   - Urutan penentu jika skor sama:
     1. Skor Akhir tertinggi (`DESC`)
     2. Rata-rata murni Semester 1–5 tertinggi (`DESC`)
     3. Nilai rata-rata **Mapel Prioritas** jurusan sesuai urutan admin (`DESC`)
     4. Rata-rata Semester `5 → 4 → 3 → 2 → 1` (`DESC`)
     5. NIS terkecil (`ASC`) sebagai penentu akhir deterministik.
   - Setelah admin menekan **Finalisasi SNBP**, snapshot peringkat, skor, dan status resmi (`Eligible` / `Cadangan`) disimpan permanen.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP `^8.2`, Laravel `^12.0` |
| Database | MariaDB `10.4+` / MySQL `8.0+` |
| Frontend | Blade Templates, Tailwind CSS `v4`, Alpine.js `v3`, Vite `v7` |
| Excel (Impor & Ekspor) | `phpoffice/phpspreadsheet` `^5.12` |
| PDF (Transkrip Rapor) | `barryvdh/laravel-dompdf` `^3.1` (`dompdf/dompdf`) |
| Kualitas Kode & Tes | Laravel Pint, PHPUnit `^11.5` |

---

## Struktur Proyek

```text
app/
├── Enums/               # Role, StatusSiswa, StatusSnbp, StatusEligible, TingkatPrestasi, StatusLaporanNilai, dll.
├── Http/
│   ├── Controllers/
│   │   ├── Admin/       # Master data, impor nilai, kunci semester, ranking, SNBP, laporan nilai, pengaturan, audit log
│   │   ├── Auth/        # Login & ganti kata sandi
│   │   ├── Bk/          # Pantau nilai, ranking, eligible SNBP (read-only)
│   │   ├── Siswa/       # Beranda, nilai, laporan nilai, peringkat, SNBP
│   │   ├── WaliKelas/   # Beranda, nilai + ekspor leger, ranking, eligible kelas ampu
│   │   ├── CariSiswaController.php   # Pencarian cepat & profil lengkap siswa (Admin/BK)
│   │   └── TranskripController.php   # Unduh Transkrip Nilai PDF lintas peran
│   ├── Middleware/      # EnsureRole, EnsureUserActive, EnsurePasswordChanged, EnsureSnbpAktif
│   └── Requests/        # FormRequest validasi input & upload
├── Models/              # Model Eloquent (Siswa, Kelas, Nilai, RankingSemester, RankingSnbp, Snbp*, LaporanNilai, dll.)
├── Policies/            # Otorisasi akses data siswa
├── Services/            # Logika bisnis (Import, Master, Nilai, Ranking, SNBP, TranskripNilaiService, DashboardStatistikService)
└── Support/             # AkademikHelper (pemetaan semester & parsing nilai)
database/
├── migrations/          # Skema database lengkap dan terurut
└── seeders/             # DatabaseSeeder (awal produksi) & DevSeeder (data contoh pengembangan)
resources/
├── css/app.css          # Token desain Tailwind v4, tipografi, scrollbar, utilitas
├── js/app.js            # Alpine.js, modal konfirmasi global, anti double-submit
└── views/               # Blade views per peran, komponen reusable, dan template PDF transkrip
routes/web.php           # Seluruh definisi route aplikasi
tests/Feature/           # Automated feature tests per modul
```

---

## Prasyarat Sistem

- **PHP** `>= 8.2` dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `gd`, `zip`, `fileinfo`
- **Composer** `>= 2.6`
- **Node.js** `>= 20` & **npm**
- **MariaDB** `>= 10.4` atau **MySQL** `>= 8.0`

---

## Instalasi Lokal

### 1. Kloning Repository
```bash
git clone https://github.com/luphihart/nilaikubaru.git
cd nilaikubaru
```

### 2. Pasang Dependensi PHP & JavaScript
```bash
composer install
npm install
```

### 3. Konfigurasi Environment
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan koneksi database dan zona waktu di file `.env`:
```env
APP_NAME="Nilaiku"
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nilaiku
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi & Seeding Database
Untuk instalasi bersih (akun Admin, Guru BK, Tahun Ajaran, dan contoh Jurusan):
```bash
php artisan migrate --seed
```

Untuk lingkungan pengembangan dengan data simulasi lengkap (kelas, mapel, siswa, nilai semester 1–5, PKL, dan peringkat):
```bash
php artisan migrate:fresh --seed --seeder=DevSeeder
```

### 5. Bangun Aset & Jalankan Server
Mode pengembangan (hot reload):
```bash
npm run dev
php artisan serve
```
Atau mode produksi lokal:
```bash
npm run build
php artisan serve
```
Akses aplikasi di `http://127.0.0.1:8000`.

---

## Kredensial Bawaan

### Dari `DatabaseSeeder` (Fresh Install)
| Peran | Username | Kata Sandi Bawaan |
| --- | --- | --- |
| Administrator | `admin` | `admin123` |
| Guru BK | `bk` | `guru123` |

### Password Awal Akun Tambahan
| Peran | Kata Sandi Bawaan saat Dibuat/Impor |
| --- | --- |
| Admin | `admin123` |
| Guru BK | `guru123` |
| Wali Kelas | `guru123` |
| Siswa *(username = NIS)* | `siswa123` |

> **Penting:** Segera ubah kata sandi bawaan Administrator dan Guru BK setelah pertama kali masuk pada server produksi melalui menu **Ganti kata sandi**.

---

## Panduan Deploy ke cPanel (Split Folder)

Aplikasi ini dirancang mendukung struktur **split-folder** yang aman di shared hosting cPanel (core Laravel di luar `public_html`):

```text
/home/<user_cpanel>/
├── Nilaiku/                          # Core Laravel (app, bootstrap, config, database, resources, routes, storage, vendor, .env)
└── public_html/
    └── subdomain.domain.com/         # Isi folder public/ (index.php, .htaccess, favicon*, build/, uploads/)
```

### Langkah Ringkas Deploy:
1. **Siapkan Database**: Buat database MySQL/MariaDB dan user di cPanel, lalu jalankan migrasi (via terminal SSH `php artisan migrate --force --seed` atau impor file SQL migrasi melalui phpMyAdmin).
2. **Unggah Core Laravel** ke `/home/<user_cpanel>/Nilaiku` (pastikan folder `vendor/` ikut tersedia atau jalankan `composer install --no-dev --optimize-autoloader`).
3. **Unggah Isi `public/`** (termasuk hasil `npm run build` pada folder `build/`) ke folder dokumen domain/subdomain di `/home/<user_cpanel>/public_html/<domain>`.
4. **Sesuaikan `index.php`** di folder publik agar mengarah ke folder core Laravel dan mengikat `usePublicPath(__DIR__)`:
   ```php
   require '/home/<user_cpanel>/Nilaiku/vendor/autoload.php';
   $app = require_once '/home/<user_cpanel>/Nilaiku/bootstrap/app.php';
   $app->usePublicPath(__DIR__);
   ```
5. **Atur `.env` Produksi**:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.com`
   - `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN=domain-anda.com`
   - Pastikan izin tulis (`755`) pada `storage/` dan `bootstrap/cache/`.
6. **Konfigurasi Awal di Aplikasi**:
   - Masuk sebagai `admin` → buka menu **Pengaturan Sekolah** untuk mengisi identitas sekolah, batas KKTP, logo, kop surat transkrip PDF, dan tanda tangan Kepala Sekolah.

---

## Pengujian & Kualitas Kode

```bash
# Jalankan seluruh automated test
php artisan test

# Periksa & rapikan gaya kode PHP (Laravel Pint)
./vendor/bin/pint --test

# Verifikasi kompilasi seluruh template Blade
php artisan view:clear && php artisan view:cache

# Build aset produksi (Tailwind CSS + Alpine.js)
npm run build
```

---

## Dokumen Teknis Pendukung

Dokumentasi perancangan sistem tersedia langsung di root repository:
- [PRD.md](PRD.md) — Spesifikasi kebutuhan produk dan alur pengguna
- [Architecture.md](Architecture.md) — Arsitektur layanan, keamanan, dan alur data
- [Design.md](Design.md) — Sistem desain, palet warna semantik, tipografi, dan komponen UI
- [schema.md](schema.md) — Rancangan skema tabel dan relasi database
- [rules.md](rules.md) — Kumpulan aturan bisnis akademik, validasi impor, dan SNBP
