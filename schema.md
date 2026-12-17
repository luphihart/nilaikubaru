# schema.md

Skema Database MySQL 8.0 · Engine InnoDB · Charset `utf8mb4_unicode_ci`

Konvensi: nama tabel jamak snake_case (bahasa Indonesia), PK `id` bigint unsigned, `created_at`/`updated_at` di semua tabel kecuali dinyatakan lain, FK memakai `ON UPDATE CASCADE`.

---

## 1. Diagram Relasi (ringkas)

```
users ──1:1── siswas ──< riwayat_kelas >── kelas ──> jurusans
                │                            │
                │                            └──> tahun_ajarans
                ├──< nilais >── mapels
                ├──< nilai_pkl            (satu per tahun ajaran kelas XII)
                ├──< ranking_semesters
                ├──< ranking_snbp         (satu per periode SNBP)
                └──< snbp_pendaftaran >── snbp_settings ──< snbp_kuota >── jurusans
                                               ├──> tahun_ajarans (tahun kelas XII)
                                               └──< snbp_mapel_prioritas >── mapels, jurusans

mapels ──< mapel_kurikulum >── jurusans (per tingkat)
tahun_ajarans ──< kunci_semesters (kunci nilai per semester)
import_batches, audit_logs  (pendukung)
```

## 2. Tabel

### 2.1 `users`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | varchar(120) | |
| username | varchar(50) UNIQUE | siswa: NIS/NISN; admin & BK: bebas |
| email | varchar(150) NULL UNIQUE | opsional |
| password | varchar(255) | |
| role | enum('admin','bk','siswa') | indeks |
| is_active | boolean default 1 | |
| must_change_password | boolean default 1 | paksa ganti saat login pertama |
| last_login_at | timestamp NULL | |
| remember_token | varchar(100) NULL | |

### 2.2 `jurusans`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| kode | varchar(10) UNIQUE | contoh: TKJ |
| nama | varchar(100) | |
| is_aktif | boolean default 1 | |

### 2.3 `tahun_ajarans`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| nama | varchar(9) UNIQUE | contoh: 2025/2026 |
| tahun_mulai | smallint | 2025 |
| is_aktif | boolean default 0 | hanya satu yang aktif (dijaga di aplikasi) |

### 2.4 `kelas`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| tahun_ajaran_id | FK → tahun_ajarans | |
| jurusan_id | FK → jurusans | |
| tingkat | tinyint | 10, 11, atau 12 (CHECK) |
| nama | varchar(30) | contoh: X TKJ 1 |
| wali_kelas | varchar(120) NULL | |

Unique: `(tahun_ajaran_id, nama)`. Indeks: `(tahun_ajaran_id, jurusan_id, tingkat)`.

### 2.5 `siswas`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | FK → users UNIQUE NULL | akun login |
| nis | varchar(20) UNIQUE | |
| nisn | varchar(20) NULL UNIQUE | |
| nama | varchar(120) | |
| jenis_kelamin | enum('L','P') NULL | |
| jurusan_id | FK → jurusans | jurusan tetap selama sekolah |
| angkatan | smallint | tahun masuk, contoh 2024 (data induk; **tidak** dipakai untuk menentukan peserta SNBP) |
| status | enum('aktif','lulus','pindah','keluar') default 'aktif' | |

Indeks: `(angkatan, jurusan_id)`.

Catatan: peserta SNBP ditentukan dari `riwayat_kelas` (siswa aktif yang tercatat di kelas tingkat 12 pada tahun ajaran periode SNBP), bukan dari `angkatan`, agar siswa tinggal kelas tetap terhitung di periode yang benar.

### 2.6 `riwayat_kelas`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| siswa_id | FK → siswas | |
| kelas_id | FK → kelas | |
| tahun_ajaran_id | FK → tahun_ajarans | disalin dari kelas untuk query cepat |

Unique: `(siswa_id, tahun_ajaran_id)`. Data tidak pernah ditimpa; kenaikan kelas = baris baru. Siswa tinggal kelas juga mendapat baris baru dengan tingkat yang sama di tahun ajaran berikutnya.

### 2.7 `mapels`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| kode | varchar(20) UNIQUE | dipakai di header template Excel |
| nama | varchar(150) | |
| kelompok | varchar(50) NULL | umum / kejuruan / muatan lokal, dll. |
| is_aktif | boolean default 1 | |

### 2.8 `mapel_kurikulum`

Menentukan mapel apa saja, dan urutannya, untuk tiap tingkat dan jurusan.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| mapel_id | FK → mapels | |
| jurusan_id | FK → jurusans | |
| tingkat | tinyint | 10/11/12 |
| urutan | smallint | urutan tampil dan urutan kolom template |
| is_aktif | boolean default 1 | |

Unique: `(mapel_id, jurusan_id, tingkat)`. Indeks: `(jurusan_id, tingkat, urutan)`.

### 2.9 `nilais`

Nilai mapel semester 1–5. Semester 6 disimpan di `nilai_pkl`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| siswa_id | FK → siswas | |
| mapel_id | FK → mapels | |
| semester | tinyint | 1–5 (CHECK) |
| tahun_ajaran_id | FK → tahun_ajarans | |
| kelas_id | FK → kelas NULL | kelas saat nilai dicatat; `NULL` khusus nilai konversi siswa pindahan (R-AKD-10) |
| nilai | decimal(5,2) NOT NULL | 0–100 (CHECK) |
| import_batch_id | FK → import_batches NULL | |
| created_by | FK → users NULL | |

Unique: `(siswa_id, mapel_id, semester, tahun_ajaran_id)`. Indeks: `(kelas_id, semester)`, `(tahun_ajaran_id, semester)`, `(siswa_id, semester)`.

`tahun_ajaran_id` ikut di unique key agar siswa tinggal kelas dapat memiliki nilai semester yang sama di tahun ajaran berbeda tanpa menimpa riwayat. Untuk SNBP, yang dipakai adalah nilai dari tahun ajaran **terbaru** untuk tiap semester (lihat `rules.md` R-AKD-08).

### 2.10 `nilai_pkl` (semester 6)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| siswa_id | FK → siswas | |
| tahun_ajaran_id | FK → tahun_ajarans | |
| nilai | decimal(5,2) | 0–100 |
| tempat_pkl | varchar(200) NULL | |
| keterangan | text NULL | |
| import_batch_id | FK NULL | |

Unique: `(siswa_id, tahun_ajaran_id)`.

### 2.10a `kunci_semesters`

Menyimpan status kunci nilai per tahun ajaran dan semester (R-IMP-16).

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| tahun_ajaran_id | FK → tahun_ajarans | |
| semester | tinyint | 1–6 (CHECK); 1–5 = nilai mapel, 6 = nilai PKL |
| is_terkunci | boolean default 0 | 1 = import/koreksi/input nilai ditolak |
| dikunci_at | timestamp NULL | |
| dikunci_by | FK → users NULL | |
| dibuka_at | timestamp NULL | |
| dibuka_by | FK → users NULL | |
| alasan_buka | text NULL | alasan terakhir kali kunci dibuka |

Unique: `(tahun_ajaran_id, semester)`.

### 2.11 `ranking_semesters`

Hasil perhitungan, dibaca langsung oleh halaman.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| siswa_id | FK → siswas | |
| tahun_ajaran_id | FK | |
| kelas_id | FK | |
| jurusan_id | FK | |
| tingkat | tinyint | |
| semester | tinyint | 1–5 |
| jumlah_mapel | tinyint | jumlah nilai yang dimiliki siswa pada semester itu |
| is_lengkap | boolean | 1 bila jumlah nilai = jumlah mapel yang dinilai pada cakupan itu |
| rata_rata | decimal(7,4) NULL | NULL bila siswa belum punya nilai sama sekali |
| rank_kelas | smallint NULL | NULL jika belum lengkap |
| total_kelas | smallint | jumlah siswa terperingkat (yang lengkap saja) |
| rank_jurusan | smallint NULL | NULL jika belum lengkap |
| total_jurusan | smallint | jumlah siswa terperingkat (yang lengkap saja) |
| dihitung_at | timestamp | |

Unique: `(siswa_id, semester, tahun_ajaran_id)`. Indeks: `(kelas_id, semester, rank_kelas)`, `(jurusan_id, tingkat, tahun_ajaran_id, semester, rank_jurusan)`.

Baris dibuat untuk **setiap** siswa yang tercatat di kelas pada tahun ajaran itu, termasuk yang belum lengkap, supaya penanda "Nilai belum lengkap" dapat ditampilkan.

### 2.12 `ranking_snbp`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| siswa_id | FK → siswas | |
| tahun_ajaran_id | FK → tahun_ajarans | tahun ajaran saat siswa di kelas XII (= periode SNBP) |
| jurusan_id | FK | |
| rata_sem1 … rata_sem5 | decimal(7,4) NULL | lima kolom; diambil dari tahun ajaran terbaru tiap semester (untuk tampilan dan fallback imbang) |
| jumlah_mapel_total | smallint NULL | total jumlah nilai mapel semester 1–5 yang dihitung |
| rata_rata_snbp | decimal(7,4) NULL | rata-rata seluruh nilai mapel semester 1–5 (`SUM(nilai) / COUNT(nilai)`) |
| is_lengkap | boolean | semester 1–5 lengkap |
| rank_jurusan | smallint NULL | competition ranking; NULL jika belum lengkap |
| total_jurusan | smallint | jumlah siswa terperingkat |
| dihitung_at | timestamp | |

Unique: `(siswa_id, tahun_ajaran_id)`. Indeks: `(tahun_ajaran_id, jurusan_id, rank_jurusan)`.

### 2.13 `snbp_settings`

Satu baris per periode SNBP (satu tahun ajaran kelas XII).

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| tahun_ajaran_id | FK → tahun_ajarans UNIQUE | tahun ajaran kelas XII yang menjadi peserta |
| is_aktif | boolean default 0 | sakelar tampil: 0 = modul tersembunyi bagi siswa dan BK |
| status | enum('draft','buka','tutup','final') default 'draft' | tahap periode |
| tanggal_buka | datetime NULL | opsional |
| tanggal_tutup | datetime NULL | deadline pendaftaran; **wajib diisi** sebelum/saat status `buka` (R-SNBP-13) |
| catatan | text NULL | pengumuman untuk siswa |
| finalized_at | timestamp NULL | |
| finalized_by | FK → users NULL | |

Arti gabungan `is_aktif` dan `status` (aturan lengkap di `rules.md` R-SNBP-10a):

| is_aktif | status | Siswa | Guru BK |
|---|---|---|---|
| 0 | apa pun | "Belum dibuka" | tidak melihat data pendaftaran |
| 1 | draft | "Belum dibuka" | tidak melihat data pendaftaran |
| 1 | buka | dapat daftar/batal (bila dalam rentang tanggal) | melihat daftar dinamis |
| 1 | tutup | melihat status, tidak dapat daftar/batal | melihat daftar dinamis |
| 1 | final | melihat status final (snapshot) | melihat daftar final |

Status hanya bergerak maju `draft → buka → tutup → final`, kecuali "buka kembali" oleh admin (R-SNBP-33).

### 2.14 `snbp_kuota`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| snbp_setting_id | FK → snbp_settings | |
| jurusan_id | FK → jurusans | |
| kuota | smallint unsigned | jumlah siswa, diisi admin |

Unique: `(snbp_setting_id, jurusan_id)`.

### 2.14a `snbp_mapel_prioritas`

Daftar mapel skala prioritas yang ditetapkan admin sebagai pemutus nilai imbang (R-SNBP-07), per jurusan pada satu periode SNBP.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| snbp_setting_id | FK → snbp_settings | |
| jurusan_id | FK → jurusans | |
| mapel_id | FK → mapels | |
| urutan | smallint unsigned | 1 = prioritas tertinggi, 2 = berikutnya, dst. |

Unique: `(snbp_setting_id, jurusan_id, mapel_id)`. Indeks: `(snbp_setting_id, jurusan_id, urutan)`.

### 2.15 `snbp_pendaftaran`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| snbp_setting_id | FK | |
| siswa_id | FK | |
| jurusan_id | FK | |
| tanggal_daftar | datetime | |
| dibatalkan_at | datetime NULL | NULL = pendaftaran aktif |
| jumlah_daftar_ulang | tinyint unsigned default 0 | berapa kali siswa mendaftar ulang setelah batal |
| status_terakhir | enum('eligible','cadangan') NULL | **hanya penanda tampilan**, bukan status resmi |
| status_berubah_at | datetime NULL | kapan `status_terakhir` terakhir berubah ("Terakhir berubah") |
| status_final | enum('eligible','cadangan') NULL | terisi saat finalisasi |
| rank_snapshot | smallint NULL | peringkat jurusan saat final |
| urutan_snapshot | smallint NULL | urutan di antara pendaftar |
| rata_snapshot | decimal(7,4) NULL | |

Unique: `(snbp_setting_id, siswa_id)`. Indeks: `(snbp_setting_id, jurusan_id, dibatalkan_at)`.

Status resmi selama periode berjalan **dihitung dinamis** dari urutan pendaftar aktif (lihat bagian 4.3). Kolom `status_terakhir` dan `status_berubah_at` hanya disinkronkan oleh `StatusEligibleService` setiap kali terjadi pemicu (pendaftaran, pembatalan, perubahan kuota, perubahan mapel prioritas, hitung ulang ranking SNBP) untuk menampilkan penanda "Terakhir berubah" (R-SNBP-25). Halaman siswa tetap menampilkan status hasil perhitungan dinamis.

Daftar ulang setelah batal **tidak** membuat baris baru (unique key tetap berlaku): selama periode `buka` dan belum melewati `tanggal_tutup`, siswa bebas menekan tombol Daftar lagi secara mandiri tanpa batas jumlah (R-SNBP-17); sistem mengosongkan `dibatalkan_at`, memperbarui `tanggal_daftar`, dan menambah `jumlah_daftar_ulang`.

### 2.16 `import_batches`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| tipe | enum('nilai','nilai_pkl','siswa') | |
| tahun_ajaran_id | FK NULL | |
| semester | tinyint NULL | |
| kelas_id | FK NULL | cakupan per kelas |
| jurusan_id | FK NULL | cakupan per jurusan |
| tingkat | tinyint NULL | |
| nama_file | varchar(255) | |
| status | enum('berhasil','gagal') | gagal = dibatalkan total |
| total_baris | int | |
| total_error | int default 0 | |
| detail_error | json NULL | daftar baris, kolom, alasan |
| user_id | FK → users | |

### 2.17 `audit_logs`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | FK NULL | |
| aksi | varchar(50) | create / update / delete / import / timpa_nilai / koreksi_nilai / input_nilai_pindahan / kunci_semester / buka_kunci_semester / ubah_kuota / ubah_mapel_prioritas / aktifkan_modul / nonaktifkan_modul / tutup_periode / finalisasi / buka_kembali / reset_password |
| target_type | varchar(100) | nama model |
| target_id | bigint NULL | |
| data_lama | json NULL | |
| data_baru | json NULL | |
| ip_address | varchar(45) NULL | |
| created_at | timestamp | tanpa `updated_at` |

Indeks: `(target_type, target_id)`, `(user_id, created_at)`.

Tabel bawaan Laravel yang ikut dipakai: `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens`.

## 3. Pemetaan Semester dan Tingkat

| Semester | Tingkat | Isi |
|---|---|---|
| 1, 2 | X (10) | `nilais` |
| 3, 4 | XI (11) | `nilais` |
| 5 | XII (12) | `nilais` |
| 6 | XII (12) | `nilai_pkl` |


## 4. Query Kunci

### 4.1 Rata-rata dan ranking per semester (kelas dan jurusan)

Prinsip (R-RNK-01, R-RNK-06):

- Peserta = semua siswa yang tercatat di `riwayat_kelas` pada tahun ajaran dan tingkat itu, termasuk yang belum punya nilai.
- **Mapel wajib** = mapel yang dinilai pada semester itu untuk jurusan + tingkat tersebut (diambil dari `nilais`, yang saat import sudah divalidasi sama persis dengan kurikulum). Dengan begitu perubahan kurikulum di kemudian hari tidak mengubah status lengkap semester lama (R-MPL-04).
- Siswa belum lengkap **disaring sebelum** peringkat dihitung, sehingga tidak menggeser peringkat siswa lain dan tidak masuk total.

```sql
-- :ta = tahun ajaran, :semester = 1..5
-- :tingkat = 10 + FLOOR((:semester - 1) / 2)   -- 1,2→10; 3,4→11; 5→12
WITH peserta AS (
  SELECT rk.siswa_id, rk.kelas_id, k.jurusan_id, k.tingkat, rk.tahun_ajaran_id
  FROM riwayat_kelas rk
  JOIN kelas k ON k.id = rk.kelas_id
  WHERE rk.tahun_ajaran_id = :ta AND k.tingkat = :tingkat
),
mapel_wajib AS (
  SELECT k.jurusan_id, COUNT(DISTINCT n.mapel_id) AS jumlah_wajib
  FROM nilais n
  JOIN kelas k ON k.id = n.kelas_id
  WHERE n.tahun_ajaran_id = :ta AND n.semester = :semester
  GROUP BY k.jurusan_id
),
rata AS (
  SELECT p.siswa_id, p.kelas_id, p.jurusan_id, p.tingkat, p.tahun_ajaran_id,
         COUNT(n.id)            AS jumlah_mapel,
         ROUND(AVG(n.nilai), 4) AS rata_rata,
         (COUNT(n.id) > 0
          AND COUNT(n.id) = COALESCE(MAX(mw.jumlah_wajib), 0)) AS is_lengkap
  FROM peserta p
  LEFT JOIN nilais n      ON n.siswa_id = p.siswa_id
                         AND n.tahun_ajaran_id = p.tahun_ajaran_id
                         AND n.semester = :semester
  LEFT JOIN mapel_wajib mw ON mw.jurusan_id = p.jurusan_id
  GROUP BY p.siswa_id, p.kelas_id, p.jurusan_id, p.tingkat, p.tahun_ajaran_id
)
SELECT r.*,
  CASE WHEN r.is_lengkap THEN
    RANK() OVER (PARTITION BY r.kelas_id, r.is_lengkap
                 ORDER BY r.rata_rata DESC) END            AS rank_kelas,
  SUM(r.is_lengkap) OVER (PARTITION BY r.kelas_id)         AS total_kelas,
  CASE WHEN r.is_lengkap THEN
    RANK() OVER (PARTITION BY r.jurusan_id, r.is_lengkap
                 ORDER BY r.rata_rata DESC) END            AS rank_jurusan,
  SUM(r.is_lengkap) OVER (PARTITION BY r.jurusan_id)       AS total_jurusan
FROM rata r;
```

Karena `peserta` sudah dibatasi satu tahun ajaran dan satu tingkat, partisi `jurusan_id` sama dengan "jurusan + tingkat + tahun ajaran" (R-RNK-03). Nilai konversi siswa pindahan (`kelas_id IS NULL`) otomatis tidak memengaruhi `mapel_wajib` maupun peringkat kelas lama. Hasil di-*upsert* ke `ranking_semesters` dengan kunci `(siswa_id, semester, tahun_ajaran_id)`.

### 4.2 Ranking SNBP

1. Peserta = siswa berstatus `aktif` yang tercatat di kelas tingkat 12 pada `snbp_settings.tahun_ajaran_id`.
2. Untuk tiap siswa dan tiap semester 1–5, ambil seluruh baris `nilais` dari tahun ajaran **terbaru** yang dimiliki siswa pada semester itu (mencakup nilai normal maupun nilai siswa pindahan dengan `kelas_id IS NULL`, R-AKD-08 dan R-AKD-10).
3. Setiap semester 1–5 harus lengkap (jumlah mapel sesuai mapel wajib semester itu, atau sesuai kurikulum tingkat + jurusan untuk nilai pindahan). `rata_semN` = `ROUND(AVG(nilai), 4)` semester N.
4. `is_lengkap` = kelima semester 1–5 lengkap. Bila lengkap: `jumlah_mapel_total = COUNT(nilai)` dan `rata_rata_snbp = ROUND(SUM(nilai) / COUNT(nilai), 4)` dari **seluruh nilai mapel semester 1–5** (R-SNBP-02).
5. `rank_jurusan` = `RANK() OVER (PARTITION BY jurusan_id ORDER BY rata_rata_snbp DESC)` hanya untuk yang lengkap (competition ranking, untuk tampilan).

### 4.3 Status eligible dinamis (selama periode berjalan)

Urutan pendaftar memakai aturan imbang lengkap R-SNBP-07, termasuk daftar **mapel prioritas** yang dinamis per jurusan (`snbp_mapel_prioritas`). Karena jumlah mapel prioritas bersifat dinamis, `StatusEligibleService` mengambil data dalam dua query (tanpa N+1) lalu mengurutkan:

1. **Query pendaftar aktif**:

```sql
SELECT p.id AS pendaftaran_id, p.siswa_id, p.jurusan_id, s.nis,
       rs.rank_jurusan, rs.rata_rata_snbp,
       rs.rata_sem5, rs.rata_sem4, rs.rata_sem3, rs.rata_sem2, rs.rata_sem1,
       COALESCE(q.kuota, 0) AS kuota
FROM snbp_pendaftaran p
JOIN snbp_settings st  ON st.id = p.snbp_setting_id
JOIN siswas s          ON s.id = p.siswa_id
JOIN ranking_snbp rs   ON rs.siswa_id = p.siswa_id
                      AND rs.tahun_ajaran_id = st.tahun_ajaran_id
LEFT JOIN snbp_kuota q ON q.snbp_setting_id = p.snbp_setting_id
                      AND q.jurusan_id = p.jurusan_id
WHERE p.snbp_setting_id = :setting
  AND p.dibatalkan_at IS NULL;
```

2. **Query nilai mapel prioritas** (agregasi rata-rata semester 1–5 dari tahun ajaran terbaru tiap semester, hanya untuk `siswa_id` pendaftar aktif dan `mapel_id` yang terdaftar di `snbp_mapel_prioritas` periode tersebut):

```sql
WITH ta_terbaru AS (
  SELECT siswa_id, semester, tahun_ajaran_id
  FROM (
    SELECT n.siswa_id, n.semester, n.tahun_ajaran_id,
           ROW_NUMBER() OVER (
             PARTITION BY n.siswa_id, n.semester
             ORDER BY ta.tahun_mulai DESC, n.tahun_ajaran_id DESC
           ) AS rn
    FROM nilais n
    JOIN tahun_ajarans ta ON ta.id = n.tahun_ajaran_id
    WHERE n.siswa_id IN (:siswa_ids) AND n.semester BETWEEN 1 AND 5
    GROUP BY n.siswa_id, n.semester, n.tahun_ajaran_id, ta.tahun_mulai
  ) x
  WHERE rn = 1
)
SELECT n.siswa_id, n.mapel_id, ROUND(AVG(n.nilai), 4) AS rata_mapel
FROM nilais n
JOIN ta_terbaru t ON t.siswa_id = n.siswa_id
                 AND t.semester = n.semester
                 AND t.tahun_ajaran_id = n.tahun_ajaran_id
WHERE n.mapel_id IN (:priority_mapel_ids)
GROUP BY n.siswa_id, n.mapel_id;
```

3. **Pengurutan per jurusan di `StatusEligibleService`** (R-SNBP-07):
   - `(1)` `rata_rata_snbp DESC`
   - `(2)` `rata_mapel` untuk tiap mapel di `snbp_mapel_prioritas` jurusan itu sesuai `urutan ASC` (nilai 0 bila siswa tidak punya nilai mapel tersebut), `DESC`
   - `(3)` fallback: `rata_sem5 DESC`, `rata_sem4 DESC`, `rata_sem3 DESC`, `rata_sem2 DESC`, `rata_sem1 DESC`
   - `(4)` `nis ASC` (dibandingkan secara numerik bila seluruh NIS angka, selain itu secara teks; tentukan satu cara di Service dan uji)
   - Urutan `1..kuota` = `eligible`, urutan `> kuota` = `cadangan`.

## 5. Integritas dan Seeder

- CHECK constraint: `nilai BETWEEN 0 AND 100`, `semester BETWEEN 1 AND 5` (tabel `nilais`), `semester BETWEEN 1 AND 6` (tabel `kunci_semesters`), `tingkat IN (10,11,12)`.
- Penghapusan master yang sudah dipakai ditolak (`ON DELETE RESTRICT`); gunakan `is_aktif = 0`.
- Penguncian nilai: (1) jika `kunci_semesters.is_terkunci = 1` untuk `(tahun_ajaran_id, semester)`, seluruh import, koreksi, dan input nilai ditolak sampai admin membuka kunci (R-IMP-16); (2) nilai semester 1–5 milik peserta periode SNBP berstatus `final` dikunci di Service (R-SNBP-32).
- Seeder awal: 1 akun admin (password awal `admin123`), jurusan contoh, tahun ajaran aktif, 1 akun BK (password awal `guru123`); password awal akun siswa otomatis `siswa123`. Semua akun awal memakai `must_change_password = 1`.
- Seeder dev: kelas, mapel, kurikulum, siswa dummy 3 angkatan (termasuk 1 siswa tinggal kelas dan 1 siswa pindahan yang dilengkapi nilainya dari semester 1 untuk uji).
