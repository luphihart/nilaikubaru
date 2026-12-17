# Design.md

Panduan Desain Antarmuka: Aplikasi Pendataan Nilai & Eligible SNBP (SMK)

Prinsip utama: **mobile-first, modern, mudah dibaca**. Siswa hampir selalu membuka dari HP; admin dan guru BK bekerja dari laptop tetapi tetap harus nyaman di tablet dan HP.

---

## 1. Arah Visual

**Konsep: "Papan peringkat yang tenang."** Aplikasi ini tentang angka dan posisi. Angka adalah tokoh utama: besar, jelas, dan memakai angka tabular agar rapi sejajar. Sisanya sengaja tenang: latar terang kebiruan-hijau, teks gelap pekat, satu warna aksen kuning kunyit yang hanya dipakai sebagai penanda posisi/peringkat (garis, latar, ikon), tidak pernah sebagai warna teks.

Elemen yang paling diingat: **Kartu Posisi**, yaitu blok peringkat dengan angka besar ("7") dan konteks kecil ("dari 36 siswa"), dipakai konsisten di dashboard siswa, ranking, dan status SNBP.

Hal yang dihindari: gradasi dekoratif, bayangan seragam di semua kartu, label huruf kapital berjarak di atas tiap judul, ikon tanpa fungsi.

## 2. Token Desain

### 2.1 Warna

| Token | Hex | Pemakaian |
|---|---|---|
| `--tinta` | `#0E3B43` | Warna utama: header, tombol utama, tautan aktif |
| `--tinta-gelap` | `#092A30` | Hover/pressed tombol utama |
| `--kertas` | `#F3F6F5` | Latar halaman |
| `--permukaan` | `#FFFFFF` | Kartu, tabel, form |
| `--kunyit` | `#F0A202` | Aksen peringkat **non-teks**: garis bawah angka posisi, titik/ikon penanda 3 besar. **DILARANG** dipakai sebagai warna teks (kontras terhadap putih < 3:1) |
| `--kunyit-lembut` | `#FFF3D1` | Latar penanda peringkat |
| `--teks` | `#16242A` | Teks utama |
| `--teks-redup` | `#52646A` | Teks sekunder, keterangan |
| `--garis` | `#D9E1DF` | Garis pembatas, border input |
| `--sukses` | `#166B4D` | Eligible, import berhasil (digelapkan dari `#1B7F5C` agar kontras di atas `--sukses-lembut` ≥ 4.5:1) |
| `--sukses-lembut` | `#DFF3EA` | Latar status sukses |
| `--peringatan` | `#9A5B00` | Cadangan, nilai belum lengkap |
| `--peringatan-lembut` | `#FFF0D6` | Latar status peringatan |
| `--bahaya` | `#B3261E` | Error, import gagal |
| `--bahaya-lembut` | `#FBE4E2` | Latar error |
| `--info` | `#2A5DB0` | Informasi netral |

Aturan: kontras teks terhadap latar minimal 4.5:1 (verifikasi dengan alat pemeriksa kontras saat implementasi). Teks pada tombol `--tinta` berwarna putih. Teks di atas `--kunyit` memakai `--teks`. **Status tidak boleh hanya dibedakan lewat warna**; selalu sertakan teks dan ikon ("Eligible", "Cadangan").

Mode gelap: tidak termasuk rilis pertama; token disusun sebagai variabel CSS agar bisa ditambah kemudian.

### 2.2 Tipografi

| Peran | Font | Fallback |
|---|---|---|
| Judul dan angka peringkat | **Bricolage Grotesque** (600–700) | `system-ui, sans-serif` |
| Isi dan antarmuka | **Figtree** (400, 500, 600) | `system-ui, sans-serif` |

Muat dari Google Fonts dengan `display=swap`. Semua angka nilai memakai `font-variant-numeric: tabular-nums`.

| Skala | Ukuran / tinggi baris | Pemakaian |
|---|---|---|
| Angka posisi | 56 / 1.0 (HP), 72 / 1.0 (desktop) | Peringkat di Kartu Posisi |
| H1 | 28 / 1.2 | Judul halaman |
| H2 | 22 / 1.3 | Judul bagian |
| H3 | 18 / 1.35 | Judul kartu |
| Isi | 16 / 1.6 | Teks umum (minimal 16 px di HP) |
| Kecil | 14 / 1.5 | Keterangan, metadata |

Panjang baris teks maksimal 70 karakter. Gunakan sentence case; tidak memakai huruf kapital semua untuk label.

### 2.3 Jarak, Sudut, Elevasi

- Skala jarak kelipatan 4 px: 4, 8, 12, 16, 24, 32, 48.
- Radius bertingkat sesuai peran: input dan tombol **10 px**, kartu **16 px**, penanda (pill) **999 px**, kartu posisi **20 px**.
- Elevasi dibedakan fungsi, bukan hiasan: kartu biasa hanya border 1 px `--garis` tanpa bayangan; hanya elemen melayang (menu, dialog, bilah aksi lengket) yang memakai bayangan.
- Target sentuh minimal **44 × 44 px**; jarak antar target minimal 8 px.

### 2.4 Gerak

- Gerak hanya sebagai respons tindakan pengguna: buka/tutup panel, konfirmasi, perubahan status (durasi 150–220 ms, `ease-out`).
- Satu momen terarah: angka peringkat di Kartu Posisi menghitung naik singkat saat halaman pertama kali dibuka.
- Hormati `prefers-reduced-motion`: matikan semua animasi.
- Tidak ada animasi masuk di setiap bagian halaman.

## 3. Breakpoint dan Tata Letak

| Nama | Lebar | Perilaku |
|---|---|---|
| Dasar (HP) | < 640 px | Satu kolom, navigasi bawah (siswa) atau menu laci (admin/BK) |
| sm (tablet kecil) | ≥ 640 px | Dua kolom untuk kartu ringkasan |
| lg (laptop) | ≥ 1024 px | Sidebar tetap di kiri, konten maks. 1200 px |

Tailwind dipakai dengan pendekatan mobile-first (gaya dasar = HP, `sm:` dan `lg:` untuk layar lebih besar). Perataan: teks rata kiri; angka dalam tabel rata kanan; judul tidak diratatengahkan kecuali halaman login dan keadaan kosong.

### Navigasi per role

| Role | HP | Laptop |
|---|---|---|
| Siswa | Bilah bawah 4 tab: Beranda, Nilai, Peringkat, SNBP | Bilah atas dengan tab yang sama |
| Guru BK | Header + menu laci | Sidebar: Nilai, Peringkat, Eligible SNBP |
| Admin | Header + menu laci | Sidebar: Beranda, Master Data, Nilai & Import, Peringkat, SNBP, Pengguna, Log |

## 4. Komponen

### 4.1 Kartu Posisi (komponen khas)

```
┌──────────────────────────────┐
│  Peringkat jurusan           │
│                              │
│   7        dari 36 siswa     │
│  ───                         │
│  Rata-rata 86,42   ▲ naik 2  │
└──────────────────────────────┘
```

- Angka besar berwarna `--tinta`, garis bawah pendek `--kunyit` tebal 4 px.
- Peringkat 1–3 memakai latar `--kunyit-lembut` dan tulisan "3 besar".
- Perbandingan dengan semester sebelumnya memakai teks plus ikon panah ("naik 2"), bukan hanya warna.

### 4.2 Tombol

| Jenis | Gaya | Pemakaian |
|---|---|---|
| Utama | Isi `--tinta`, teks putih | Satu per layar: "Daftar", "Simpan", "Impor nilai" |
| Sekunder | Border `--tinta`, teks `--tinta` | "Unduh template", "Batal" |
| Bahaya | Isi `--bahaya` | "Batalkan pendaftaran", "Timpa nilai" (selalu dengan konfirmasi) |
| Teks | Tanpa border | Tindakan ringan |

Tinggi 48 px di HP. Teks tombol menyebut aksi spesifik ("Simpan perubahan", bukan "Kirim"). Status memuat: tombol menampilkan indikator dan dinonaktifkan agar tidak terkirim ganda.

### 4.3 Form

- Label selalu di atas kolom, tidak memakai placeholder sebagai pengganti label.
- Tinggi input 48 px, font 16 px (mencegah zoom otomatis di iOS).
- Error muncul di bawah kolom dengan ikon dan teks `--bahaya`; fokus dipindah ke error pertama.
- Tipe keyboard sesuai isi (`inputmode="numeric"` untuk NIS dan nilai).

### 4.4 Tabel dan Daftar

- **Laptop**: tabel dengan header lengket, baris selang-seling sangat halus, angka rata kanan.
- **HP**: setiap baris menjadi kartu (nama mapel di kiri, nilai besar di kanan), atau tabel dalam wadah `overflow-x: auto` dengan kolom pertama lengket bila kolomnya banyak (misal rekap semester 1–5).
- Pencarian dan filter berada di atas daftar; filter di HP dibuka dari panel bawah (bottom sheet).
- Paginasi 25 baris; di HP memakai tombol "Muat lagi".

### 4.5 Penanda Status (badge)

| Status | Teks | Warna | Ikon |
|---|---|---|---|
| Eligible | Eligible | `--sukses` di atas `--sukses-lembut` | centang |
| Cadangan | Cadangan | `--peringatan` di atas `--peringatan-lembut` | jam |
| Belum lengkap | Nilai belum lengkap | `--peringatan` | tanda seru |
| Nonaktif | Belum dibuka | `--teks-redup` di atas `--garis` | gembok |
| Gagal | Gagal | `--bahaya` | silang |

### 4.6 Notifikasi, Dialog, Keadaan Kosong

- **Toast** muncul di atas (HP) atau kanan atas (laptop), 4 detik, dapat ditutup, berperan `role="status"`.
- **Notice error import** tidak berupa toast; berupa panel permanen di halaman (lihat 5.5) agar admin dapat menyalin dan mengunduh daftar error.
- **Dialog konfirmasi** untuk tindakan berisiko: judul menyebut tindakan, isi menyebut dampak, dua tombol jelas ("Ya, timpa nilai" dan "Batal").
- **Keadaan kosong** menjelaskan apa yang bisa dilakukan, mis. "Belum ada nilai semester 3. Nilai akan tampil setelah admin mengimpornya."

## 5. Layar Utama

### 5.1 Login (semua role)

```
┌────────────────────┐
│  [logo sekolah]    │
│  Masuk             │
│  Username          │
│  [______________]  │
│  Kata sandi        │
│  [___________ 👁]  │
│  [   Masuk       ] │
└────────────────────┘
```

Kolom lebar penuh di HP, kartu maks. 400 px di laptop. Tombol tampil/sembunyikan kata sandi tersedia.

### 5.2 Beranda Siswa (HP)

```
┌────────────────────────┐
│ Halo, Rina             │
│ XI TKJ 1 · 2025/2026   │
├────────────────────────┤
│ ┌────────────────────┐ │
│ │ Peringkat kelas    │ │
│ │  3     dari 36     │ │
│ └────────────────────┘ │
│ ┌────────────────────┐ │
│ │ Peringkat jurusan  │ │
│ │  9     dari 108    │ │
│ └────────────────────┘ │
│ Semester terakhir: 4   │
│ Rata-rata 87,10        │
│ [ Lihat nilai ]        │
├────────────────────────┤
│ SNBP: Belum dibuka 🔒  │
├────────────────────────┤
│ Beranda Nilai Rank SNBP│  ← bilah bawah
└────────────────────────┘
```

### 5.3 Nilai per Mapel (Siswa)

```
Nilai · Semester [ 3 ▾ ]   (atau tab 1 2 3 4 5 | PKL)

Rata-rata semester      87,10
Peringkat kelas 3 · jurusan 9

Pendidikan Agama            88
Bahasa Indonesia            90
Matematika                  82
...
```

Urutan mapel mengikuti pengaturan admin. Tab semester dapat digeser horizontal; semester yang belum ada nilainya tampil redup dengan keterangan. Tab "PKL" menampilkan nilai PKL dan tempat PKL, terpisah dari rata-rata.

### 5.4 Peringkat (Siswa)

Dua Kartu Posisi (kelas, jurusan) untuk semester terpilih, lalu grafik garis sederhana perkembangan rata-rata antar semester (rilis P2). Siswa tidak melihat nama atau nilai siswa lain.

### 5.5 SNBP (Siswa)

Tiga keadaan utama, ditentukan oleh `is_aktif` dan tahap periode (`rules.md` R-SNBP-10a):

**a. Modul belum dibuka** (nonaktif, atau aktif tetapi masih draft)

```
🔒 Pendaftaran SNBP belum dibuka
Halaman ini akan aktif saat sekolah membukanya.
```

**b. Modul aktif, belum mendaftar**

```
┌────────────────────────────┐
│ Posisimu di jurusan TKJ    │
│  12      dari 108          │
│ Rata-rata semester 1–5     │
│  88,37                     │
├────────────────────────────┤
│ Kuota TKJ: 20 siswa        │
│ Pendaftar saat ini: 14     │
│ Periode: 1–14 Feb 2027     │
├────────────────────────────┤
│ [      Daftar eligible   ] │
└────────────────────────────┘
```

Tombol memunculkan dialog konfirmasi yang menjelaskan bahwa status akan menyesuaikan urutan pendaftar.

**c. Sudah mendaftar**

```
┌────────────────────────────┐
│ ✔ Eligible                 │  atau  ⏱ Cadangan
│ Urutan 11 dari 14 pendaftar│
│ Kuota 20                   │
│ Terakhir berubah: 3 Feb    │
├────────────────────────────┤
│ [ Batalkan pendaftaran ]   │  ← tombol bahaya, dengan konfirmasi
└────────────────────────────┘
```

Untuk Cadangan ditambahkan kalimat: "Status bisa naik jika pendaftar di atasmu membatalkan." Baris "Terakhir berubah" diambil dari penanda `status_berubah_at`; bila status baru saja naik menjadi Eligible, tampilkan juga teks "Statusmu naik menjadi Eligible" dengan ikon (bukan hanya warna).

Variasi keadaan c:

- **Periode ditutup (belum final)**: tombol batal hilang, tampil keterangan "Pendaftaran sudah ditutup. Status bisa berubah sampai hasil difinalisasi."
- **Final**: tombol batal hilang, status ditandai "Final" dan memakai data snapshot.
- **Sudah membatalkan**: tampil "Kamu sudah membatalkan pendaftaran." Selama periode masih buka dan belum melewati deadline (`tanggal_tutup`), tombol "Daftar lagi" langsung tersedia (tanpa batas jumlah daftar ulang). Setelah melewati deadline, tombol hilang dan tampil "Batas waktu pendaftaran telah berakhir."

Siswa yang belum mendaftar saat periode ditutup melihat "Pendaftaran sudah ditutup" tanpa tombol Daftar.

### 5.6 Admin: Impor Nilai

Alur 3 langkah di satu halaman (HP: langkah bertumpuk).

```
1. Pilih cakupan
   Tahun ajaran [2025/2026 ▾]   Semester [3 ▾]
   Cakupan (•) Per kelas  ( ) Per jurusan
   Kelas [XI TKJ 1 ▾]
   [ Unduh template ]

2. Unggah file
   [ Pilih file .xls ]  nilai_xi_tkj1.xls

3. Periksa dan simpan
   [ Impor nilai ]
```

**Hasil gagal** (panel permanen, warna bahaya):

```
✖ Import dibatalkan. Tidak ada nilai yang disimpan.
Ditemukan 3 masalah:
 • Baris 7, kolom "Matematika": nilai kosong
 • Baris 12, kolom "Bahasa Inggris": 105 melebihi batas 100
 • Baris 20: NIS 12345 tidak terdaftar di XI TKJ 1
[ Unduh laporan error ]   [ Unggah ulang ]
```

**Hasil berhasil**: "✔ Nilai 36 siswa × 14 mapel tersimpan. Peringkat sedang dihitung." Bila menimpa data lama, dialog konfirmasi tampil sebelum menyimpan.

Di halaman Nilai Admin tersedia juga:
- **Kunci nilai semester**: penanda status (Terbuka / Terkunci) dan tombol "Kunci nilai semester" setelah input selesai. Saat terkunci, import dan koreksi nilai untuk semester tersebut dinonaktifkan dengan keterangan jelas; tombol "Buka kunci" membuka dialog konfirmasi dengan kolom alasan (tercatat di audit log).
- **Lengkapi nilai siswa pindahan**: pilih siswa → pilih semester 1–5 yang belum terisi → isi nilai per mapel sesuai kurikulum jurusan + tingkat → simpan.

### 5.7 Admin: Daftar Mapel dan Kurikulum

- Pilih tingkat dan jurusan di atas, lalu daftar mapel yang berlaku.
- Urutan dapat diatur dengan seret-lepas (laptop) atau tombol naik/turun (HP; seret tidak diandalkan di layar sentuh).
- Tombol "Salin dari jurusan/tingkat lain".

### 5.8 Admin: Pengaturan SNBP

- Sakelar besar **Modul SNBP: Aktif / Nonaktif** dengan penjelasan dampaknya, dikonfirmasi lewat dialog. Mengaktifkan periode yang masih draft sekaligus membuka pendaftaran.
- Penanda tahap periode (Draft → Buka → Tutup → Final) selalu terlihat di atas halaman.
- Tabel kuota per jurusan (kolom: jurusan, jumlah siswa kelas XII, kuota, pendaftar). Kuota kosong ditampilkan sebagai 0 dengan peringatan.
- Bagian **Mapel Prioritas (Aturan Imbang)** per jurusan: admin memilih mapel dan mengatur urutan prioritas 1, 2, dst. dengan seret-lepas (laptop) atau tombol naik/turun (HP). Setelah periode final, daftar ini terkunci.
- **Deadline pendaftaran (`tanggal_tutup`)** wajib diisi sebelum/saat membuka periode (`tanggal_buka` opsional), catatan pengumuman, tombol "Tutup periode" dan "Finalisasi".

### 5.9 Guru BK dan Admin: Daftar Eligible

- Tab per jurusan; setiap baris: urutan, nama, kelas, rata-rata SNBP, peringkat jurusan, badge status.
- Garis pemisah jelas antara Eligible dan Cadangan pada batas kuota.
- Tombol ekspor Excel. Guru BK tidak melihat tombol ubah apa pun.

## 6. Aksesibilitas

- Kontras teks ≥ 4.5:1; elemen UI ≥ 3:1.
- Cincin fokus terlihat jelas (2 px `--tinta` dengan offset 2 px) pada semua elemen interaktif.
- Struktur semantik: `header`, `nav`, `main`, judul berurutan; tabel memakai `th` dengan `scope`.
- Ikon bermakna memiliki teks; ikon dekoratif `aria-hidden`.
- Notifikasi memakai `aria-live`; dialog menjebak fokus dan dapat ditutup dengan Esc.
- Tidak mengandalkan warna saja untuk menyampaikan status.
- Uji di layar 360 px dan pembesaran teks 200%.

## 7. Gaya Bahasa (UX Writing)

- Bahasa Indonesia sederhana, kalimat aktif, sentence case.
- Nama aksi konsisten di seluruh alur: tombol "Daftar" → notifikasi "Pendaftaran berhasil".
- Error menyebut apa yang salah dan cara memperbaikinya: "Nilai Matematika kosong di baris 7. Isi lalu unggah ulang."
- Hindari istilah teknis (bukan "transaction rolled back", melainkan "Tidak ada nilai yang disimpan").
- Keadaan kosong mengajak bertindak, bukan sekadar "Tidak ada data".

## 8. Implementasi (Tailwind)

Contoh konfigurasi token:

```js
// tailwind.config.js
theme: {
  extend: {
    colors: {
      tinta: { DEFAULT: '#0E3B43', gelap: '#092A30' },
      kertas: '#F3F6F5',
      kunyit: { DEFAULT: '#F0A202', lembut: '#FFF3D1' },
      teks: { DEFAULT: '#16242A', redup: '#52646A' },
      garis: '#D9E1DF',
      sukses: { DEFAULT: '#166B4D', lembut: '#DFF3EA' },
      peringatan: { DEFAULT: '#9A5B00', lembut: '#FFF0D6' },
      bahaya: { DEFAULT: '#B3261E', lembut: '#FBE4E2' },
      info: '#2A5DB0',
    },
    fontFamily: {
      judul: ['"Bricolage Grotesque"', 'system-ui', 'sans-serif'],
      isi: ['Figtree', 'system-ui', 'sans-serif'],
    },
    borderRadius: { kontrol: '10px', kartu: '16px', posisi: '20px' },
  },
}
```

Komponen Blade yang dibuat sekali dan dipakai ulang: `<x-kartu-posisi>`, `<x-badge-status>`, `<x-tombol>`, `<x-form.input>`, `<x-tabel-responsif>`, `<x-panel-error-import>`, `<x-dialog-konfirmasi>`, `<x-bilah-bawah>`.

## 9. Daftar Periksa Sebelum Rilis

- [ ] Semua halaman diuji di 360 px, 768 px, dan 1280 px
- [ ] Kontras teks dan tombol lolos 4.5:1
- [ ] Cincin fokus terlihat dan urutan tab logis
- [ ] Gerak mati saat `prefers-reduced-motion`
- [ ] Status tidak hanya berbasis warna
- [ ] Keadaan kosong, memuat, dan error ada di setiap daftar
- [ ] Tidak ada tabel yang membuat halaman bergulir menyamping
- [ ] Teks seluruhnya berbahasa Indonesia dan konsisten
