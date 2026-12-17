# rules.md

Aturan Bisnis dan Aturan Pengembangan

Dokumen ini adalah sumber kebenaran untuk perilaku sistem. Bila kode dan dokumen berbeda, dokumen ini yang dirujuk, lalu diperbarui bila aturan berubah.

Kata kunci: **WAJIB** (harus), **DILARANG** (tidak boleh), **SEBAIKNYA** (disarankan).

---

# Bagian A. Aturan Bisnis

## A1. Struktur Akademik

| ID | Aturan |
|---|---|
| R-AKD-01 | Semester 1–2 = kelas X (10), semester 3–4 = kelas XI (11), semester 5–6 = kelas XII (12). |
| R-AKD-02 | Semester 1–5 menyimpan nilai per mapel (tabel `nilais`). Semester 6 adalah nilai PKL berupa satu angka akhir skala 0–100 (tabel `nilai_pkl`). |
| R-AKD-03 | Nilai PKL **DILARANG** masuk perhitungan rata-rata semester maupun SNBP. |
| R-AKD-04 | Nilai berupa angka 0–100, maksimal 2 desimal. |
| R-AKD-05 | Siswa tetap pada satu jurusan selama 3 tahun. |
| R-AKD-06 | Kenaikan kelas **WAJIB** membuat baris baru di `riwayat_kelas`. **DILARANG** menimpa kelas lama. |
| R-AKD-07 | Satu siswa hanya punya satu kelas per tahun ajaran. |
| R-AKD-08 | **Tinggal kelas**: siswa mendapat baris `riwayat_kelas` baru dengan tingkat yang sama dan nilai semester itu diimpor ulang pada tahun ajaran baru. Nilai lama tetap tersimpan. Untuk ranking SNBP dipakai nilai dari tahun ajaran **terbaru** tiap semester. |
| R-AKD-09 | Peserta SNBP ditentukan dari kelas, bukan dari tahun masuk: siswa aktif yang tercatat di kelas XII pada tahun ajaran periode SNBP. |
| R-AKD-10 | **Siswa pindahan**: wajib melengkapi nilai mulai dari semester 1 agar memenuhi syarat peringkat SNBP. Admin menginput nilai semester sebelumnya (dari rapor sekolah asal) ke `nilais` dengan `kelas_id = NULL` sehingga nilai tetap dihitung pada ranking SNBP tanpa mengubah ranking kelas/semester tahun ajaran lampau di sekolah ini. |

## A2. Mapel dan Kurikulum

| ID | Aturan |
|---|---|
| R-MPL-01 | Daftar mapel yang berlaku ditentukan oleh `mapel_kurikulum` per kombinasi **tingkat + jurusan**. |
| R-MPL-02 | Urutan mapel diatur admin lewat kolom `urutan`; urutan ini dipakai di tampilan nilai dan kolom template Excel. |
| R-MPL-03 | Mapel yang sudah memiliki nilai **DILARANG** dihapus; nonaktifkan dengan `is_aktif = 0`. |
| R-MPL-04 | Mengubah kurikulum tidak mengubah nilai yang sudah tersimpan maupun status lengkap semester lama. Perubahan hanya berlaku untuk import berikutnya. |
| R-MPL-05 | Tidak ada pembobotan. Setiap mapel bernilai sama dalam rata-rata. |

## A3. Import Nilai

| ID | Aturan |
|---|---|
| R-IMP-01 | Hanya admin yang boleh mengimpor nilai. |
| R-IMP-02 | Format file `.xls` (juga diterima `.xlsx`), maksimal 5 MB, baris judul di baris pertama. |
| R-IMP-03 | Cakupan import: **satu kelas** atau **satu jurusan pada satu tingkat** dalam satu tahun ajaran. |
| R-IMP-04 | Semester yang dipilih **WAJIB** sesuai tingkat kelas cakupan (mis. semester 3 hanya untuk kelas XI). |
| R-IMP-05 | Header kolom **WAJIB** sama persis dengan mapel kurikulum cakupan (kode mapel). Kolom kurang, lebih, atau asing menyebabkan gagal. |
| R-IMP-06 | Setiap NIS **WAJIB** terdaftar pada kelas cakupan di tahun ajaran terpilih. |
| R-IMP-07 | Semua siswa **berstatus aktif** dalam cakupan **WAJIB** ada di file. Siswa yang sudah pindah/keluar boleh tidak dicantumkan; bila tidak ada nilainya, ia ditandai "belum lengkap". |
| R-IMP-08 | **Sel nilai kosong = gagal.** Seluruh import dibatalkan, tidak ada satu pun baris tersimpan. |
| R-IMP-09 | Nilai non-angka, di luar 0–100, lebih dari 2 desimal, atau NIS ganda dalam file juga menyebabkan pembatalan seluruh import. |
| R-IMP-10 | Semua error **WAJIB** dikumpulkan sekaligus (bukan berhenti di error pertama) dan ditampilkan dengan baris, kolom, dan alasan. |
| R-IMP-11 | Penulisan data **WAJIB** dalam satu transaksi database. |
| R-IMP-12 | Import pada cakupan yang sudah punya nilai berarti menimpa, **WAJIB** dengan konfirmasi eksplisit; nilai lama dicatat di audit log. |
| R-IMP-13 | Setiap percobaan import (berhasil atau gagal) dicatat di `import_batches`. |
| R-IMP-14 | Ranking **WAJIB** dihitung ulang setelah import berhasil. Import gagal tidak memicu perhitungan. |
| R-IMP-15 | Import atau koreksi nilai semester 1–5 untuk siswa yang periode SNBP-nya sudah **final** ditolak (R-SNBP-32), kecuali admin membuka kembali periode itu. |
| R-IMP-16 | **Penguncian nilai per semester**: setelah selesai menginput nilai suatu semester, admin mengunci `(tahun_ajaran_id, semester)` pada `kunci_semesters`. Selama terkunci, seluruh import, koreksi, dan input nilai (termasuk nilai PKL semester 6) pada tahun ajaran dan semester tersebut **WAJIB** ditolak. Admin dapat membuka kunci kembali bila dibutuhkan perbaikan (tercatat di audit log beserta alasannya). |

Contoh pesan error:

> Import dibatalkan. Tidak ada nilai yang disimpan. Ditemukan 3 masalah:
> Baris 7, kolom "Matematika": nilai kosong.
> Baris 12, kolom "Bahasa Inggris": nilai 105 melebihi batas 100.
> Baris 20: NIS 12345 tidak terdaftar di kelas XI TKJ 1.

## A4. Ranking Semester

| ID | Aturan |
|---|---|
| R-RNK-01 | Rata-rata semester = jumlah nilai seluruh mapel yang dinilai pada semester itu (sesuai kurikulum jurusan + tingkat saat import) dibagi jumlah mapel tersebut. Siswa **lengkap** bila memiliki nilai untuk semua mapel tersebut. |
| R-RNK-02 | **Rank kelas**: urutan dalam satu kelas pada tahun ajaran dan semester tersebut. |
| R-RNK-03 | **Rank jurusan**: urutan lintas semua kelas paralel pada jurusan, tingkat, dan tahun ajaran yang sama. |
| R-RNK-04 | Nilai rata-rata sama menghasilkan peringkat sama (competition ranking: 1, 2, 2, 4). |
| R-RNK-05 | Perbandingan memakai presisi penuh (4 desimal); tampilan dibulatkan 2 desimal. |
| R-RNK-06 | Siswa dengan nilai belum lengkap pada semester itu tidak diberi peringkat dan ditandai "belum lengkap"; **disaring sebelum peringkat dihitung** sehingga tidak memengaruhi peringkat siswa lain dan tidak dihitung dalam total peserta. |
| R-RNK-07 | Siswa berstatus pindah atau keluar tidak masuk peringkat tahun ajaran setelah ia keluar (tidak memiliki `riwayat_kelas` di tahun ajaran tersebut). Peringkat tahun ajaran sebelumnya tidak berubah. |
| R-RNK-08 | Ranking disimpan di `ranking_semesters` dan dibaca dari sana; **DILARANG** dihitung ulang tiap halaman dibuka. |

## A5. Ranking SNBP

| ID | Aturan |
|---|---|
| R-SNBP-01 | Basis: semester 1 sampai 5. Semester 6 (PKL) tidak ikut. |
| R-SNBP-02 | Rata-rata SNBP = rata-rata **seluruh nilai mapel** semester 1–5 (`SUM(nilai) / COUNT(nilai)` dari semua mapel semester 1–5; untuk siswa tinggal kelas dipakai nilai tahun ajaran terbaru tiap semester). |
| R-SNBP-03 | Peringkat dihitung **per jurusan** dalam satu periode SNBP (satu tahun ajaran kelas XII), lintas kelas paralel. |
| R-SNBP-04 | Siswa yang salah satu semester 1–5 belum lengkap tidak diperingkat dan tidak dapat mendaftar. Termasuk siswa pindahan sebelum nilai semester awalnya dilengkapi (R-AKD-10). |
| R-SNBP-05 | Hanya siswa aktif yang tercatat di kelas XII pada tahun ajaran periode SNBP yang dihitung (R-AKD-09). |
| R-SNBP-06 | Ranking SNBP dihitung ulang setiap ada perubahan nilai semester 1–5. Setelah finalisasi, hasil tidak berubah lagi (lihat R-SNBP-30). |
| R-SNBP-07 | **Aturan imbang** (tie-break) untuk menentukan urutan pendaftar: (1) rata-rata SNBP lebih tinggi, (2) nilai rata-rata semester 1–5 pada **mapel prioritas** sesuai urutan prioritas yang ditetapkan admin per jurusan pada periode SNBP (`snbp_mapel_prioritas`: prioritas 1, lalu 2, dst.; bila siswa tidak memiliki mapel prioritas tersebut dihitung 0), (3) fallback bila masih imbang atau belum ada mapel prioritas: rata-rata semester 5 → 4 → 3 → 2 → 1, (4) NIS terkecil. Pada tampilan peringkat umum, nilai sama tetap berperingkat sama. |

## A6. Modul SNBP

| ID | Aturan |
|---|---|
| R-SNBP-10 | Modul **nonaktif secara default** dan hanya admin yang dapat mengubah `is_aktif` dan `status`. |
| R-SNBP-10a | `is_aktif` adalah sakelar tampil; `status` adalah tahap periode (`draft → buka → tutup → final`). Modul dianggap **dibuka** bagi siswa hanya bila `is_aktif = 1` dan `status` bukan `draft`. Pendaftaran dan pembatalan hanya bila `is_aktif = 1` **dan** `status = buka`. Mengaktifkan modul yang masih `draft` sekaligus mengubah status menjadi `buka` (dengan konfirmasi). Tabel lengkap ada di `schema.md` 2.13. |
| R-SNBP-11 | Saat modul tidak dibuka (`is_aktif = 0` atau `status = draft`): siswa tidak dapat mendaftar (termasuk lewat URL langsung), menu menampilkan "belum dibuka". Guru BK tidak melihat daftar pendaftaran. |
| R-SNBP-12 | Kuota adalah **angka** (jumlah siswa) per jurusan per periode SNBP, diisi admin. Bukan persentase. Jurusan yang belum diisi kuotanya dianggap kuota 0. |
| R-SNBP-13 | Pendaftaran, daftar ulang, dan pembatalan hanya bisa saat `is_aktif = 1`, `status = buka`, dan masih dalam batas waktu (`tanggal_tutup` wajib diatur admin sebagai deadline pendaftaran; `tanggal_buka` opsional). Setelah melewati `tanggal_tutup`, seluruh aksi pendaftaran/batal otomatis ditolak. |
| R-SNBP-14 | Syarat daftar: siswa aktif, tercatat di kelas XII pada tahun ajaran periode, nilai semester 1–5 lengkap, belum memiliki pendaftaran aktif di periode yang sama. |
| R-SNBP-15 | Pendaftaran bersifat mandiri oleh siswa. Admin tidak mendaftarkan atas nama siswa, kecuali koreksi tercatat di audit log. |
| R-SNBP-16 | Siswa boleh membatalkan selama periode buka dan belum melewati `tanggal_tutup`. Pembatalan mengisi `dibatalkan_at`; baris tidak dihapus. |
| R-SNBP-17 | Siswa yang membatalkan **bebas mendaftar ulang lagi secara mandiri tanpa batas jumlah** selama periode masih `buka` dan belum melewati `tanggal_tutup`. Daftar ulang memakai baris pendaftaran yang sama: `dibatalkan_at` dikosongkan, `tanggal_daftar` diperbarui, dan `jumlah_daftar_ulang` bertambah. |

## A7. Status Eligible (Dinamis)

| ID | Aturan |
|---|---|
| R-SNBP-20 | Status dihitung dari pendaftar **aktif** satu jurusan, diurutkan menurut aturan imbang lengkap R-SNBP-07 (bukan hanya `rank_jurusan`), sehingga setiap pendaftar punya urutan unik. |
| R-SNBP-21 | Urutan 1 sampai kuota = **Eligible**. Urutan di atas kuota = **Cadangan**. |
| R-SNBP-22 | Status berubah otomatis bila ada pendaftar baru, pembatalan, perubahan nilai, perubahan kuota, atau perubahan daftar mapel prioritas. |
| R-SNBP-23 | Kuota 0 berarti semua pendaftar jurusan itu berstatus Cadangan. Kuota lebih besar dari jumlah pendaftar berarti semua Eligible. |
| R-SNBP-24 | Siswa melihat status sendiri, urutan di antara pendaftar, peringkat jurusan, dan kuota. Siswa **DILARANG** melihat nama atau nilai siswa lain. |
| R-SNBP-25 | Perubahan status (mis. Cadangan naik menjadi Eligible) diberi penanda "Terakhir berubah" di halaman siswa (tanpa notifikasi eksternal pada versi 1). Untuk itu `StatusEligibleService` menyinkronkan kolom penanda `status_terakhir` dan `status_berubah_at` setiap kali ada pemicu R-SNBP-22. Kolom ini bukan status resmi; status resmi tetap hasil perhitungan dinamis (sebelum final) atau snapshot (setelah final). |

## A8. Finalisasi

| ID | Aturan |
|---|---|
| R-SNBP-30 | Admin menutup periode lalu memfinalisasi. Finalisasi menyimpan snapshot `status_final`, `rank_snapshot`, `urutan_snapshot`, `rata_snapshot`. |
| R-SNBP-31 | Setelah final, daftar resmi memakai data snapshot, bukan perhitungan dinamis. |
| R-SNBP-32 | Setelah final, pendaftaran, pembatalan, kuota, mapel prioritas, dan nilai sumber terkunci. |
| R-SNBP-33 | Membuka kembali periode final hanya oleh admin, dengan alasan tertulis di audit log. |

## A9. Hak Akses

| ID | Aturan |
|---|---|
| R-ACL-01 | Hanya tiga role: `admin`, `bk`, `siswa`. |
| R-ACL-02 | Admin: akses global (master, import, koreksi nilai, SNBP, akun, audit log). |
| R-ACL-03 | Guru BK: **hanya baca** nilai, ranking semester, ranking SNBP, dan daftar eligible. Tidak boleh ada route tulis untuk BK. |
| R-ACL-04 | Siswa: baca data **milik sendiri**; boleh mendaftar dan membatalkan pendaftaran SNBP milik sendiri. |
| R-ACL-05 | Akses lintas data (siswa A ke data siswa B) ditolak dengan 403, diverifikasi oleh Policy. |
| R-ACL-06 | Akun siswa dibuat otomatis dari data siswa (username = NIS). Password awal bawaan per role: siswa = `siswa123`, guru BK = `guru123`, admin = `admin123`. Semua akun **WAJIB** mengganti password pada login pertama (`must_change_password = 1`). |

## A10. Audit

| ID | Aturan |
|---|---|
| R-AUD-01 | Dicatat di `audit_logs`: koreksi dan timpa nilai, input nilai siswa pindahan, import, kunci dan buka kunci nilai semester, perubahan kuota, perubahan mapel prioritas, aktivasi/penonaktifan modul, penutupan periode, finalisasi, buka kembali, reset password. |
| R-AUD-02 | Log berisi pelaku, waktu, target, data lama, data baru, alamat IP. |
| R-AUD-03 | Log tidak dapat diubah atau dihapus dari antarmuka aplikasi. |

---

# Bagian B. Aturan Pengembangan

## B1. Konvensi Kode

| ID | Aturan |
|---|---|
| R-DEV-01 | Ikuti PSR-12; format dengan Laravel Pint sebelum commit. |
| R-DEV-02 | Nama tabel, kolom, dan route dalam bahasa Indonesia snake_case/kebab-case sesuai `schema.md`; nama class PascalCase, method camelCase. |
| R-DEV-03 | Controller **DILARANG** berisi logika bisnis; letakkan di `app/Services`. |
| R-DEV-04 | Validasi input **WAJIB** lewat FormRequest. |
| R-DEV-05 | Nilai tetap (role, status) memakai PHP Enum, bukan string literal tersebar. |
| R-DEV-06 | Semua teks antarmuka berbahasa Indonesia, kalimat sederhana, tanpa istilah teknis. |

## B2. Database

| ID | Aturan |
|---|---|
| R-DEV-10 | Semua perubahan skema lewat migration; **DILARANG** mengubah database langsung di produksi. |
| R-DEV-11 | Operasi yang menulis banyak baris (import, finalisasi, kenaikan kelas) **WAJIB** dalam `DB::transaction`. |
| R-DEV-12 | Integritas dijaga di database (unique, FK, CHECK) dan di aplikasi. |
| R-DEV-13 | Hindari N+1: gunakan eager loading; cek dengan `preventLazyLoading` di lingkungan non-produksi. |
| R-DEV-14 | Ranking memakai window function MySQL 8 atau perhitungan di Service, **bukan** loop query per siswa. |

## B3. Keamanan

| ID | Aturan |
|---|---|
| R-DEV-20 | Setiap route berada di grup middleware `auth` dan `role:...`; default tolak. |
| R-DEV-21 | Akses data per siswa **WAJIB** lewat Policy; **DILARANG** memercayai `siswa_id` dari input form untuk menentukan pemilik data. Ambil dari user yang login. |
| R-DEV-22 | Route pendaftaran SNBP **WAJIB** dilindungi middleware `snbp.aktif` dan diperiksa lagi di Service (pertahanan berlapis). |
| R-DEV-23 | Validasi MIME, ekstensi, dan ukuran file unggahan; simpan di storage non-publik. |
| R-DEV-24 | Rahasia (kunci, kredensial) hanya di `.env`; `.env` tidak masuk repositori. |
| R-DEV-25 | `APP_DEBUG=false` dan HTTPS di produksi; rate limit pada login. |

## B4. Pengujian

| ID | Aturan |
|---|---|
| R-DEV-30 | Service import, ranking, dan status eligible **WAJIB** memiliki unit/feature test. |
| R-DEV-31 | Skenario uji minimum: sel kosong membatalkan seluruh import; nilai ganda; nilai imbang; kelas paralel; siswa belum lengkap tidak menggeser peringkat siswa lain; rumus rata-rata SNBP semua mapel sem 1–5; aturan imbang R-SNBP-07 dengan mapel prioritas admin sampai fallback NIS; siswa tinggal kelas; siswa pindahan yang dilengkapi nilainya dari sem 1 (masuk ranking SNBP tanpa mengubah ranking kelas lama); semester terkunci menolak import/koreksi sampai dibuka admin; cadangan naik setelah pembatalan; daftar ulang berulang kali sebelum `tanggal_tutup` dan ditolak setelah melewati `tanggal_tutup`; modul nonaktif atau `draft` menolak pendaftaran; nilai terkunci setelah final; akses lintas siswa ditolak; BK tidak dapat menulis. |
| R-DEV-32 | Test berjalan pada database terpisah (RefreshDatabase). |
| R-DEV-33 | Pull request tidak digabung bila test gagal. |

## B5. UI dan Pengalaman

| ID | Aturan |
|---|---|
| R-DEV-40 | Mobile-first; setiap halaman diuji di lebar 360 px sebelum desktop. |
| R-DEV-41 | Ikuti token dan komponen di `Design.md`; jangan membuat gaya baru tanpa memperbarui dokumen. |
| R-DEV-42 | Tabel lebar pada HP diubah menjadi daftar kartu atau digulir horizontal di dalam wadahnya. |
| R-DEV-43 | Pesan error menyebut masalah dan cara memperbaikinya; tidak meminta maaf berlebihan, tidak samar. |
| R-DEV-44 | Nama aksi konsisten di seluruh alur (tombol "Daftar" menghasilkan notifikasi "Pendaftaran berhasil"). |

## B6. Git dan Rilis

| ID | Aturan |
|---|---|
| R-DEV-50 | Cabang: `main` (stabil), `develop`, `fitur/nama-fitur`. |
| R-DEV-51 | Pesan commit ringkas dalam bentuk perintah, contoh: `Tambah validasi nilai kosong pada import`. |
| R-DEV-52 | Rilis memakai tag versi; migration dijalankan dengan `--force` setelah backup database. |
| R-DEV-53 | Perubahan aturan bisnis **WAJIB** memperbarui `rules.md` dan `PRD.md` pada PR yang sama. |

## Catatan Pengembangan

- Seluruh pertanyaan bisnis utama dari sekolah sudah diputuskan (lihat `PRD.md` bagian 13). Bila ada perubahan aturan di kemudian hari, perbarui `rules.md` dan `PRD.md` bersamaan (R-DEV-53).
