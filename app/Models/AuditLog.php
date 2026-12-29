<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'aksi',
        'target_type',
        'target_id',
        'data_lama',
        'data_baru',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label bahasa Indonesia untuk setiap kode aksi audit.
     */
    public static function labelAksi(string $aksi): string
    {
        return match ($aksi) {
            'create' => 'Tambah data',
            'update' => 'Ubah data',
            'delete' => 'Hapus data',
            'import' => 'Impor Excel',
            'timpa_nilai' => 'Timpa nilai',
            'koreksi_nilai' => 'Koreksi nilai',
            'input_nilai_pindahan' => 'Nilai pindahan',
            'kunci_semester' => 'Kunci semester',
            'buka_kunci_semester' => 'Buka kunci',
            'reset_password' => 'Reset sandi',
            'aktifkan_modul' => 'Aktifkan modul SNBP',
            'nonaktifkan_modul' => 'Nonaktifkan modul SNBP',
            'toggle_pendaftar_siswa' => 'Visibilitas pendaftar SNBP',
            'buka_periode' => 'Buka pendaftaran SNBP',
            'tutup_periode' => 'Tutup pendaftaran SNBP',
            'finalisasi' => 'Finalisasi SNBP',
            'buka_kembali' => 'Batalkan finalisasi SNBP',
            'ubah_kuota' => 'Ubah kuota SNBP',
            'ubah_mapel_prioritas' => 'Mapel prioritas',
            'ubah_bobot_prestasi' => 'Bobot prestasi SNBP',
            'verifikasi_prestasi' => 'Verifikasi prestasi',
            'batalkan_pendaftaran' => 'Batalkan SNBP',
            'daftar_manual_snbp' => 'Tambah SNBP manual',
            'luluskan_kelas' => 'Luluskan kelas XII',
            'tangani_laporan_nilai' => 'Tangani laporan nilai',
            'login' => 'Masuk sistem',
            'logout' => 'Keluar sistem',
            'ganti_password' => 'Ganti sandi',
            'daftar_snbp' => 'Daftar SNBP',
            'batal_snbp_siswa' => 'Batal SNBP',
            'lapor_nilai' => 'Lapor nilai',
            'unduh_transkrip' => 'Unduh transkrip',
            'ekspor_excel' => 'Ekspor Excel',
            default => ucfirst(str_replace('_', ' ', $aksi)),
        };
    }

    /**
     * Warna badge semantik sesuai Design.md.
     *
     * @return array{label: string, kelas: string}
     */
    public function badgeAksi(): array
    {
        $kelas = match ($this->aksi) {
            'create', 'aktifkan_modul', 'buka_periode', 'verifikasi_prestasi', 'daftar_manual_snbp', 'luluskan_kelas', 'daftar_snbp', 'login' => 'bg-sukses-lembut text-sukses border-sukses/25',
            'delete', 'buka_kunci_semester', 'buka_kembali', 'finalisasi', 'batalkan_pendaftaran', 'batal_snbp_siswa' => 'bg-bahaya-lembut text-bahaya border-bahaya/25',
            'timpa_nilai', 'koreksi_nilai', 'kunci_semester', 'reset_password', 'nonaktifkan_modul', 'tutup_periode', 'tangani_laporan_nilai', 'lapor_nilai', 'ganti_password' => 'bg-peringatan-lembut text-peringatan border-peringatan/25',
            'unduh_transkrip', 'ekspor_excel' => 'bg-info-lembut text-info border-info/25',
            default => 'bg-kertas text-tinta border-garis',
        };

        return [
            'label' => self::labelAksi($this->aksi),
            'kelas' => $kelas,
        ];
    }

    /**
     * Nama objek/target yang mudah dipahami pengguna.
     */
    public function labelTarget(): string
    {
        return match (class_basename((string) $this->target_type)) {
            'Jurusan' => 'Jurusan',
            'TahunAjaran' => 'Tahun Ajaran',
            'Kelas' => 'Kelas',
            'Mapel' => 'Mata Pelajaran',
            'MapelKurikulum' => 'Kurikulum',
            'Siswa' => 'Siswa',
            'RiwayatKelas' => 'Penempatan Kelas',
            'ImportBatch' => 'Impor Excel',
            'NilaiSemester' => 'Nilai Semester',
            'KunciSemester' => 'Kunci Semester',
            'SnbpSetting' => 'Modul SNBP',
            'SnbpPendaftaran' => 'Pendaftaran SNBP',
            'PengaturanSekolah' => 'Pengaturan Sekolah',
            'LaporanNilai' => 'Laporan Nilai',
            'User' => 'Akun Pengguna',
            default => class_basename((string) $this->target_type),
        };
    }

    /**
     * Ringkasan 1 kalimat yang langsung mudah dipahami admin.
     */
    public function ringkasan(): string
    {
        $lama = is_array($this->data_lama) ? $this->data_lama : [];
        $baru = is_array($this->data_baru) ? $this->data_baru : [];
        $data = $baru ?: $lama;
        $target = class_basename((string) $this->target_type);

        $namaObjek = $this->ekstrakNamaObjek($target, $data, $lama);

        return match ($this->aksi) {
            'create' => match ($target) {
                'RiwayatKelas' => isset($baru['jumlah'])
                    ? "Menempatkan {$baru['jumlah']} siswa ke kelas"
                    : 'Menempatkan siswa ke kelas',
                'MapelKurikulum' => isset($baru['jumlah_disalin'])
                    ? "Menyalin {$baru['jumlah_disalin']} mapel ke kurikulum"
                    : 'Menambah mata pelajaran ke kurikulum',
                default => trim("Menambah {$this->labelTarget()}{$namaObjek}"),
            },
            'update' => match ($target) {
                'User' => array_key_exists('is_active', $baru)
                    ? (($baru['is_active'] ? 'Mengaktifkan' : 'Menonaktifkan')." akun pengguna{$namaObjek}")
                    : trim("Mengubah akun pengguna{$namaObjek}"),
                'TahunAjaran' => (! empty($baru['is_aktif']) && empty($lama['is_aktif']))
                    ? trim("Mengaktifkan tahun ajaran{$namaObjek}")
                    : trim("Mengubah tahun ajaran{$namaObjek}"),
                default => trim("Mengubah {$this->labelTarget()}{$namaObjek}"),
            },
            'delete' => trim("Menghapus {$this->labelTarget()}{$namaObjek}"),
            'import' => $this->ringkasanImpor($target, $baru),
            'timpa_nilai' => isset($baru['jumlah_timpa'])
                ? "Menimpa {$baru['jumlah_timpa']} nilai yang sudah ada"
                : 'Menimpa nilai lama lewat impor Excel',
            'koreksi_nilai' => $this->ringkasanKoreksiNilai($lama, $baru),
            'input_nilai_pindahan' => isset($baru['semester'])
                ? "Melengkapi nilai siswa pindahan (Semester {$baru['semester']})"
                : 'Melengkapi nilai siswa pindahan',
            'kunci_semester' => isset($baru['semester'])
                ? "Mengunci nilai Semester {$baru['semester']}"
                : 'Mengunci nilai semester',
            'buka_kunci_semester' => isset($baru['semester'])
                ? "Membuka kunci Semester {$baru['semester']}".(! empty($baru['alasan_buka']) ? " — {$baru['alasan_buka']}" : '')
                : 'Membuka kunci semester',
            'reset_password' => 'Mereset kata sandi akun'.(! empty($baru['username']) ? " ({$baru['username']})" : ''),
            'aktifkan_modul' => 'Mengaktifkan visibilitas Modul SNBP',
            'nonaktifkan_modul' => 'Menonaktifkan visibilitas Modul SNBP',
            'toggle_pendaftar_siswa' => ! empty($baru['tampilkan_pendaftar_siswa'])
                ? 'Menampilkan daftar pendaftar eligible di halaman siswa'
                : 'Menyembunyikan daftar pendaftar eligible dari halaman siswa',
            'buka_periode' => 'Membuka pendaftaran periode SNBP',
            'tutup_periode' => 'Menutup periode pendaftaran SNBP',
            'finalisasi' => 'Memfinalisasi hasil pendaftaran SNBP',
            'buka_kembali' => 'Membatalkan finalisasi periode SNBP'.(! empty($baru['alasan']) ? " — {$baru['alasan']}" : ''),
            'ubah_kuota' => 'Memperbarui kuota SNBP per jurusan',
            'ubah_mapel_prioritas' => 'Mengubah daftar/urutan mapel prioritas SNBP',
            'ubah_bobot_prestasi' => 'Memperbarui poin prestasi per tingkat SNBP',
            'verifikasi_prestasi' => 'Memverifikasi prestasi SNBP'.(! empty($baru['nama']) ? " atas nama {$baru['nama']}" : '').(! empty($baru['prestasi_status']) ? " ({$baru['prestasi_status']})" : ''),
            'batalkan_pendaftaran' => 'Membatalkan pendaftaran SNBP'.(! empty($baru['nama']) ? " atas nama {$baru['nama']}" : '').(! empty($baru['nis']) ? " (NIS {$baru['nis']})" : ''),
            'daftar_manual_snbp' => 'Mendaftarkan siswa ke SNBP secara manual'.(! empty($baru['nama']) ? " ({$baru['nama']})" : ''),
            'luluskan_kelas' => isset($baru['jumlah_lulus'])
                ? "Meluluskan {$baru['jumlah_lulus']} siswa kelas XII".(! empty($baru['cakupan']) ? " ({$baru['cakupan']})" : '')
                : 'Meluluskan siswa kelas XII',
            'tangani_laporan_nilai' => 'Menangani laporan ketidaksesuaian nilai'.(! empty($baru['nama']) ? " dari {$baru['nama']}" : '').(! empty($baru['status']) ? " ({$baru['status']})" : ''),
            'login' => 'Masuk ke aplikasi'.(! empty($baru['role']) ? " sebagai {$baru['role']}" : ''),
            'logout' => 'Keluar dari aplikasi'.(! empty($baru['role']) ? " ({$baru['role']})" : ''),
            'ganti_password' => 'Mengubah kata sandi akun sendiri',
            'daftar_snbp' => 'Mendaftar eligible SNBP'.(! empty($baru['punya_prestasi']) ? ' (dengan pengajuan prestasi'.(! empty($baru['prestasi_tingkat']) ? " tingkat {$baru['prestasi_tingkat']}" : '').')' : ''),
            'batal_snbp_siswa' => 'Membatalkan pendaftaran eligible SNBP secara mandiri',
            'lapor_nilai' => 'Melaporkan ketidaksesuaian nilai'.(! empty($baru['mapel']) ? " {$baru['mapel']}" : '').(! empty($baru['semester']) ? " (Sem {$baru['semester']})" : ''),
            'unduh_transkrip' => 'Mengunduh transkrip nilai PDF'.(! empty($baru['nama']) ? " milik {$baru['nama']}" : ''),
            'ekspor_excel' => 'Mengekspor Excel'.(! empty($baru['jenis']) ? " ({$baru['jenis']})" : ''),
            default => trim(self::labelAksi($this->aksi)." {$this->labelTarget()}{$namaObjek}"),
        };
    }

    /**
     * Daftar perubahan/detail yang bersih & mudah dibaca (tanpa JSON mentah).
     *
     * @return array<int, array{label: string, lama: ?string, baru: ?string}>
     */
    public function daftarDetail(): array
    {
        $lama = is_array($this->data_lama) ? $this->data_lama : [];
        $baru = is_array($this->data_baru) ? $this->data_baru : [];

        $abaikan = [
            'id', 'created_at', 'updated_at', 'deleted_at',
            'password', 'remember_token', 'email_verified_at',
            'user_id', 'siswa_id', 'kelas_id', 'jurusan_id',
            'tahun_ajaran_id', 'mapel_id', 'snbp_setting_id',
            'import_batch_id', 'dikunci_oleh', 'dibuka_oleh',
        ];

        $kunciSemua = array_values(array_unique(array_merge(array_keys($lama), array_keys($baru))));
        $hasil = [];

        foreach ($kunciSemua as $k) {
            if (in_array($k, $abaikan, true)) {
                continue;
            }

            $adaLama = array_key_exists($k, $lama);
            $adaBaru = array_key_exists($k, $baru);

            // Jika kedua sisi ada (aksi update), tampilkan hanya kolom yang benar-benar berubah
            if ($adaLama && $adaBaru && $lama[$k] === $baru[$k]) {
                continue;
            }

            $hasil[] = [
                'label' => $this->labelKolom((string) $k),
                'lama' => $adaLama ? $this->formatNilai($lama[$k]) : null,
                'baru' => $adaBaru ? $this->formatNilai($baru[$k]) : null,
            ];
        }

        return $hasil;
    }

    private function ekstrakNamaObjek(string $target, array $data, array $lama): string
    {
        $sumber = $data ?: $lama;

        if ($target === 'Jurusan' && ! empty($sumber['kode'])) {
            return ' '.$sumber['kode'].(! empty($sumber['nama']) ? " ({$sumber['nama']})" : '');
        }

        if ($target === 'Mapel' && ! empty($sumber['nama'])) {
            return ' '.$sumber['nama'].(! empty($sumber['kode']) ? " ({$sumber['kode']})" : '');
        }

        if ($target === 'Siswa' && ! empty($sumber['nama'])) {
            return ' '.$sumber['nama'].(! empty($sumber['nis']) ? " (NIS {$sumber['nis']})" : '');
        }

        if (! empty($sumber['nama'])) {
            return ' '.$sumber['nama'];
        }

        if (! empty($sumber['name'])) {
            return ' '.$sumber['name'].(! empty($sumber['username']) ? " ({$sumber['username']})" : '');
        }

        if (! empty($sumber['username'])) {
            return ' '.$sumber['username'];
        }

        return '';
    }

    private function ringkasanImpor(string $target, array $baru): string
    {
        $jumlah = $baru['jumlah'] ?? $baru['jumlah_baris'] ?? $baru['jumlah_tersimpan'] ?? null;

        if ($target === 'Kelas') {
            return $jumlah ? "Mengimpor {$jumlah} kelas dari Excel" : 'Mengimpor daftar kelas dari Excel';
        }

        if ($target === 'RiwayatKelas') {
            return $jumlah ? "Mengimpor penempatan {$jumlah} siswa ke kelas" : 'Mengimpor penempatan kelas dari Excel';
        }

        if ($target === 'User') {
            return $jumlah ? "Mengimpor {$jumlah} akun pengguna dari Excel" : 'Mengimpor akun pengguna dari Excel';
        }

        if (isset($baru['semester']) && (int) $baru['semester'] === 6) {
            return $jumlah ? "Mengimpor {$jumlah} nilai PKL (Semester 6)" : 'Mengimpor nilai PKL (Semester 6)';
        }

        if (isset($baru['semester'])) {
            return $jumlah
                ? "Mengimpor nilai Semester {$baru['semester']} ({$jumlah} data)"
                : "Mengimpor nilai Semester {$baru['semester']}";
        }

        if (! empty($baru['nama_file'])) {
            return "Mengimpor file {$baru['nama_file']}".($jumlah ? " ({$jumlah} baris)" : '');
        }

        return $jumlah ? "Mengimpor {$jumlah} data dari Excel" : 'Mengimpor data dari Excel';
    }

    private function ringkasanKoreksiNilai(array $lama, array $baru): string
    {
        $dari = isset($lama['nilai']) ? number_format((float) $lama['nilai'], 2, ',', '.') : null;
        $ke = isset($baru['nilai']) ? number_format((float) $baru['nilai'], 2, ',', '.') : null;
        $alasan = ! empty($baru['alasan']) ? " — {$baru['alasan']}" : '';

        if ($dari !== null && $ke !== null) {
            return "Koreksi nilai dari {$dari} menjadi {$ke}{$alasan}";
        }

        return "Koreksi nilai siswa{$alasan}";
    }

    private function labelKolom(string $kolom): string
    {
        return match ($kolom) {
            'kode' => 'Kode',
            'nama' => 'Nama',
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'role' => 'Peran',
            'nis' => 'NIS',
            'nisn' => 'NISN',
            'jenis_kelamin' => 'Jenis kelamin',
            'angkatan' => 'Angkatan',
            'tingkat' => 'Tingkat',
            'wali_kelas' => 'Wali kelas',
            'kelompok' => 'Kelompok',
            'tahun_mulai' => 'Tahun mulai',
            'is_aktif' => 'Aktif',
            'is_active' => 'Status aktif',
            'is_terkunci' => 'Terkunci',
            'status' => 'Status',
            'semester' => 'Semester',
            'nilai' => 'Nilai',
            'alasan' => 'Alasan',
            'alasan_buka' => 'Alasan dibuka',
            'catatan' => 'Catatan',
            'tanggal_buka' => 'Tanggal buka',
            'tanggal_tutup' => 'Deadline tutup',
            'urutan' => 'Urutan',
            'nama_file' => 'Nama file',
            'jumlah', 'jumlah_baris', 'jumlah_tersimpan' => 'Jumlah data',
            'jumlah_timpa' => 'Jumlah ditimpa',
            'jumlah_disalin' => 'Jumlah disalin',
            'cakupan' => 'Cakupan',
            'tempat_pkl' => 'Tempat PKL',
            'keterangan' => 'Keterangan',
            'nama_sekolah' => 'Nama sekolah',
            'npsn' => 'NPSN',
            'alamat' => 'Alamat sekolah',
            'kktp' => 'KKTP',
            'logo_path' => 'Logo sekolah',
            'wali_kelas_user_id' => 'Akun wali kelas',
            'poin_prestasi_kota' => 'Poin Kota/Kabupaten',
            'poin_prestasi_provinsi' => 'Poin Provinsi',
            'poin_prestasi_nasional' => 'Poin Nasional',
            'poin_prestasi_internasional' => 'Poin Internasional',
            'prestasi_nama' => 'Nama prestasi',
            'prestasi_tingkat' => 'Tingkat prestasi',
            'prestasi_status' => 'Status verifikasi',
            'prestasi_catatan_admin' => 'Catatan verifikasi',
            default => ucfirst(str_replace('_', ' ', $kolom)),
        };
    }

    private function formatNilai(mixed $val): string
    {
        if ($val === null || $val === '') {
            return '—';
        }

        if (is_bool($val)) {
            return $val ? 'Ya' : 'Tidak';
        }

        if (is_array($val)) {
            $potongan = [];
            foreach ($val as $k => $v) {
                $nilaiStr = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                $potongan[] = is_string($k) ? "{$k}: {$nilaiStr}" : $nilaiStr;
            }

            return implode(', ', $potongan) ?: '—';
        }

        return (string) $val;
    }
}
