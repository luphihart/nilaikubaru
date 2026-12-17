# Architecture.md

Aplikasi Pendataan Nilai & Eligible SNBP (SMK)

Versi dokumen: 1.3 · Status: Draft untuk review

---

## 1. Ringkasan

Aplikasi web monolit berbasis **Laravel + MySQL** untuk mendata nilai siswa SMK selama 6 semester, menghitung peringkat per semester (kelas dan jurusan), dan mengelola pendaftaran eligible SNBP secara mandiri oleh siswa.

Pilihan monolit disengaja: pengguna sekolah terbatas (ratusan hingga ribuan siswa), beban tulis rendah (import nilai beberapa kali per semester), sehingga microservice tidak diperlukan.

## 2. Tech Stack

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Bahasa | PHP 8.2+ | Syarat Laravel versi stabil terbaru |
| Framework | Laravel (versi stabil terbaru) | Ekosistem matang, Eloquent, Policy, Queue |
| Database | MySQL 8.0+ | Butuh *window function* (`RANK() OVER`) untuk peringkat |
| Auth | Laravel Breeze (Blade) | Ringan, cukup untuk 3 role; login diubah dari email ke `username` |
| Otorisasi | Kolom `role` + Middleware + Policy | 3 role tetap, tidak perlu Spatie |
| Frontend | Blade + Tailwind CSS + Alpine.js | Mobile-first, ringan, tanpa SPA |
| Import/Export | `maatwebsite/excel` (+ `phpoffice/phpspreadsheet`) | Mendukung `.xls` dan `.xlsx` |
| Antrean | Queue driver `database` | Tanpa Redis; cukup untuk beban ini |
| PDF (opsional) | `barryvdh/laravel-dompdf` | Ekspor laporan |
| Web server | Nginx + PHP-FPM | Standar produksi |
| Pengujian | Pest / PHPUnit | Fokus pada Service ranking dan import |

## 3. Arsitektur Logis

```
Browser (HP / laptop)
        │ HTTPS
        ▼
┌─────────────────────────────────────────────┐
│ Nginx → PHP-FPM → Laravel                   │
│                                             │
│  Routes ─► Middleware ─► Controller         │
│            (auth, role,    │                │
│             snbp.aktif)    ▼                │
│                      FormRequest (validasi) │
│                            │                │
│                            ▼                │
│                   Service / Action          │
│        (ImportNilai, HitungRanking,         │
│         SnbpPendaftaran, SnbpStatus)        │
│                            │                │
│              ┌─────────────┼─────────────┐  │
│              ▼             ▼             ▼  │
│           Eloquent      Jobs/Queue    Excel │
│           Models        (recalc)     Import │
└──────────────┬──────────────────────────────┘
               ▼
            MySQL 8
```

Prinsip lapisan:

- **Controller tipis**: hanya menerima request, memanggil Service, mengembalikan view/redirect.
- **FormRequest**: semua validasi input.
- **Service/Action**: seluruh logika bisnis (import, ranking, kuota, status). Dapat diuji tanpa HTTP.
- **Policy**: kontrol akses per data (siswa hanya melihat miliknya).
- **Model**: relasi, scope, cast. Tanpa logika bisnis berat.

## 4. Struktur Direktori

```
app/
├── Enums/                 # Role, StatusSiswa, StatusImport, StatusSnbp
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         # Master, Nilai, Import, Ranking, Snbp, Pengguna
│   │   ├── Bk/            # Nilai, Ranking, Eligible (read-only)
│   │   └── Siswa/         # Dashboard, Nilai, Ranking, Snbp
│   ├── Middleware/        # EnsureRole, EnsureSnbpAktif
│   └── Requests/
├── Imports/               # NilaiSheetImport (parse), validator
├── Exports/               # TemplateNilaiExport, RankingExport, EligibleExport
├── Jobs/                  # HitungUlangRankingJob
├── Models/
├── Policies/
├── Services/
│   ├── Import/            # ImportNilaiService, ImportValidator
│   ├── Ranking/           # RankingSemesterService, RankingSnbpService
│   └── Snbp/              # PendaftaranService, StatusEligibleService, FinalisasiService
└── Support/               # Helper peringkat, format angka
database/migrations, seeders
resources/views/{layouts,admin,bk,siswa,components}
tests/{Feature,Unit}
```

## 5. Modul

| Modul | Pengguna | Fungsi |
|---|---|---|
| Autentikasi | Semua | Login, logout, ganti password |
| Master Data | Admin | Jurusan, tahun ajaran, kelas, mapel, kurikulum per tingkat/jurusan, siswa |
| Riwayat Kelas | Admin | Penempatan dan kenaikan kelas per tahun ajaran |
| Import Nilai | Admin | Template, unggah `.xls`, validasi, simpan atau batal total |
| Nilai | Admin, BK, Siswa | Lihat nilai per mapel per semester; admin dapat koreksi, melengkapi nilai siswa pindahan, dan mengunci/membuka kunci nilai per semester |
| Ranking Semester | Admin, BK, Siswa | Peringkat kelas dan jurusan per semester |
| Ranking SNBP | Admin, BK | Peringkat rerata seluruh mapel semester 1–5 per jurusan |
| Modul SNBP | Admin, BK, Siswa | Pengaturan, kuota, mapel prioritas, pendaftaran, status eligible/cadangan, finalisasi |
| Audit Log | Admin | Jejak perubahan nilai, kuota, pengaturan |

## 6. Alur Utama

### 6.1 Import nilai (semua atau tidak sama sekali)

```
Admin pilih: tahun ajaran, semester, cakupan (kelas / jurusan+tingkat)
   │
   ├─► Unduh template (kolom mapel mengikuti urutan kurikulum)
   ▼
Admin unggah file .xls
   │
   ▼
[Tahap 1: Parse & Validasi di memori, belum menulis ke DB]
   - tahun ajaran dan semester belum dikunci (`kunci_semesters.is_terkunci = 0`)
   - semester sesuai tingkat cakupan
   - header harus cocok dengan mapel kurikulum tingkat/jurusan
   - setiap NIS harus terdaftar di kelas tahun ajaran tsb
   - semua sel nilai terisi, numerik, 0–100, maksimal 2 desimal
   - tidak ada NIS ganda dalam file
   - semua siswa aktif dalam cakupan harus ada di file
   - tidak ada siswa yang periode SNBP-nya sudah final
   │
   ├─ ada error ─► import DIBATALKAN, tampilkan daftar error
   │               (baris, kolom, alasan) + unduh laporan; DB tidak berubah
   ▼
[Tahap 2: DB::transaction]
   - upsert nilai (unique siswa+mapel+semester+tahun ajaran)
   - catat import_batches + audit log
   │
   ▼
Dispatch HitungUlangRankingJob (cakupan terdampak)
   → ranking semester → ranking SNBP (bila semester 1–5 peserta periode aktif)
   → StatusEligibleService menyinkronkan penanda status (bila periode buka/tutup)
   ▼
Notifikasi sukses + ringkasan (jumlah siswa, mapel)
```

Catatan: unggah ulang untuk cakupan yang sama berarti **menimpa**; sistem meminta konfirmasi dan mencatat nilai lama di audit log. Import yang gagal tetap dicatat di `import_batches` berstatus *gagal* (di luar transaksi nilai).

### 6.2 Perhitungan ranking semester

1. Peserta = semua siswa di `riwayat_kelas` pada tahun ajaran dan tingkat semester itu (termasuk yang belum punya nilai).
2. Mapel wajib = mapel yang dinilai pada semester itu untuk jurusan + tingkat tersebut (sesuai kurikulum saat import). `rata_rata = AVG(nilai)`.
3. Siswa yang nilainya tidak lengkap ditandai "belum lengkap" dan **disaring sebelum** peringkat dihitung, sehingga tidak menggeser peringkat siswa lain dan tidak masuk total.
4. `rank_kelas` dihitung dalam satu kelas; `rank_jurusan` dalam satu jurusan + tingkat + tahun ajaran (seluruh paralel).
5. Memakai *competition ranking* (1, 2, 2, 4) pada rata-rata yang sama (presisi 4 desimal).
6. Hasil disimpan di `ranking_semesters` dan dihitung ulang oleh job setelah import atau koreksi nilai. Query acuan: `schema.md` 4.1.

### 6.3 Ranking SNBP (semester 1–5)

1. Peserta: siswa aktif yang tercatat di kelas XII pada tahun ajaran periode SNBP (bukan berdasarkan kolom `angkatan`).
2. Nilai tiap semester 1–5 diambil dari tahun ajaran terbaru untuk semester itu (menangani siswa tinggal kelas) dan mencakup nilai konversi siswa pindahan (`kelas_id IS NULL`); seluruh semester 1–5 harus lengkap.
3. `rata_rata_snbp = SUM(nilai) / COUNT(nilai)` dari **seluruh mapel semester 1–5** (R-SNBP-02).
4. Peringkat dihitung per jurusan dalam satu periode. Aturan imbang memakai mapel prioritas yang ditentukan admin (R-SNBP-07).
5. Semester 6 (PKL) tidak diikutsertakan.

### 6.4 Pendaftaran eligible

```
Admin buat periode SNBP (tahun ajaran kelas XII), atur kuota, mapel prioritas, dan deadline (`tanggal_tutup`)
   ▼
Admin aktifkan modul (is_aktif = 1; status draft → buka)
   ▼
Siswa kelas XII membuka menu SNBP
   ▼
Middleware EnsureSnbpAktif ── is_aktif = 0 atau status draft ──► "Pendaftaran belum dibuka"
   ▼
Siswa melihat rata-rata dan peringkat sendiri → tekan "Daftar"
   ▼
PendaftaranService: validasi ulang (status buka, belum lewat deadline `tanggal_tutup`,
                    data lengkap, belum punya pendaftaran aktif; daftar ulang bebas sebelum deadline) → simpan
   ▼
StatusEligibleService (dihitung dinamis):
   urutkan pendaftar aktif satu jurusan menurut aturan imbang R-SNBP-07
   (rata-rata SNBP → nilai mapel prioritas 1, 2, … → fallback sem 5..1 → NIS)
   → urutan 1..kuota = ELIGIBLE
   → urutan > kuota   = CADANGAN
   → sinkronkan penanda status_terakhir / status_berubah_at bila berubah
   ▼
Admin tutup periode (status tutup) → FinalisasiService menyimpan snapshot (status final)
```

Status resmi **tidak disimpan selama periode berjalan**, tetapi dihitung dari urutan pendaftar aktif. Dengan begitu pembatalan, pendaftar baru, perubahan nilai, perubahan kuota, atau perubahan mapel prioritas otomatis memperbarui urutan dan status. Kolom `status_terakhir` dan `status_berubah_at` hanya penanda untuk tampilan "Terakhir berubah" dan disinkronkan setiap kali pemicu terjadi. Snapshot dibuat saat finalisasi supaya hasil akhir tidak berubah. Query acuan: `schema.md` 4.3.

## 7. Keamanan

- Hash password bcrypt/argon2 (bawaan Laravel); password awal per role (`siswa123`, `guru123`, `admin123`) wajib diganti pada login pertama (`must_change_password = 1`).
- Middleware `role:admin|bk|siswa` pada setiap grup route; default tolak.
- Policy: siswa hanya mengakses `siswa_id` miliknya. BK tidak memiliki route tulis sama sekali.
- Rate limiting pada login; proteksi CSRF; validasi MIME dan ukuran file unggahan (maks. 5 MB).
- File unggahan disimpan di `storage/app/imports` (non-publik), dihapus setelah diproses atau dijadwalkan bersih.
- Audit log untuk perubahan nilai, kuota, dan pengaturan SNBP.
- HTTPS wajib di produksi; `APP_DEBUG=false`; backup harian database.

## 8. Performa dan Skalabilitas

- Indeks pada `(siswa_id, semester)`, `(kelas_id, semester)`, `(jurusan_id, semester)`, dan unique key nilai.
- Ranking dihitung sekali setelah perubahan (bukan setiap halaman dibuka) dan dibaca dari tabel ranking.
- Import memakai *chunk/bulk upsert*; target ≤ 10 detik untuk 1 jurusan (±150 siswa × 15 mapel).
- Cache ringan untuk daftar master (jurusan, mapel) dan status modul SNBP.

## 9. Deployment

| Lingkungan | Keterangan |
|---|---|
| Local | Laravel Sail/Herd + MySQL 8 |
| Staging | VPS kecil, data uji |
| Produksi | VPS 2 vCPU / 2–4 GB RAM, Nginx, PHP-FPM, MySQL 8, Supervisor untuk queue worker, cron `schedule:run` |

Pipeline sederhana: `git pull` → `composer install --no-dev` → `php artisan migrate --force` → `npm run build` → `php artisan optimize` → restart queue worker.

## 10. Keputusan Arsitektur (ADR singkat)

| # | Keputusan | Alasan |
|---|---|---|
| 1 | Monolit Laravel + Blade | Skala kecil, tim kecil |
| 2 | Kolom `role`, bukan Spatie | Hanya 3 role tetap |
| 3 | Validasi penuh sebelum menulis; transaksi tunggal | Aturan "gagal sebagian = batal total" |
| 4 | Ranking disimpan terhitung (materialized) | Cepat dibaca, konsisten |
| 5 | Status eligible dihitung dinamis, snapshot saat final; kolom penanda hanya untuk "Terakhir berubah" | Mendukung cadangan naik otomatis |
| 6 | Kurikulum per tingkat + jurusan | Mapel berbeda tiap tingkat/jurusan |
| 7 | Riwayat kelas per tahun ajaran | Kenaikan kelas dan tinggal kelas tanpa menimpa data |
| 8 | MySQL 8 | Window function untuk ranking |
| 9 | Periode SNBP dikaitkan ke tahun ajaran kelas XII, bukan angkatan | Siswa tinggal kelas tetap masuk periode yang benar |
| 10 | Nilai semester awal siswa pindahan disimpan di `nilais` dengan `kelas_id = NULL` | Masuk perhitungan SNBP tanpa mengubah peringkat kelas tahun ajaran lampau |

## 11. Risiko

| Risiko | Mitigasi |
|---|---|
| Format Excel tidak seragam | Template resmi dari sistem, validasi header ketat |
| Salah kelas saat import | Pratinjau ringkasan sebelum simpan, konfirmasi timpa |
| Beban tinggi saat siswa mendaftar bersamaan | Pendaftaran ringan (1 insert), unique constraint mencegah ganda |
| Perselisihan hasil ranking | Audit log, snapshot final, aturan imbang tertulis |
