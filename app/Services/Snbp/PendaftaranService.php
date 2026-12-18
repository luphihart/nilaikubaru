<?php

namespace App\Services\Snbp;

use App\Enums\StatusSiswa;
use App\Enums\StatusSnbp;
use App\Enums\StatusVerifikasiPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PendaftaranService
{
    public function __construct(
        private readonly StatusEligibleService $statusService,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array{punya_prestasi?: bool, prestasi_nama?: ?string, prestasi_tingkat?: ?string, prestasi_keterangan?: ?string}  $dataPrestasi
     */
    public function daftar(
        Siswa $siswa,
        SnbpSetting $setting,
        array $dataPrestasi = [],
        ?UploadedFile $buktiFile = null,
    ): SnbpPendaftaran {
        // Pertahanan berlapis (R-DEV-22, R-SNBP-13)
        if (! $setting->isBisaDaftar()) {
            throw new DomainException('Pendaftaran SNBP sedang tidak dibuka atau telah melewati batas waktu pendaftaran.');
        }

        if ($siswa->status !== StatusSiswa::Aktif) {
            throw new DomainException('Hanya siswa berstatus aktif yang dapat mendaftar SNBP.');
        }

        // Syarat kelas XII pada tahun ajaran periode (R-AKD-09, R-SNBP-14)
        $diKelasXii = RiwayatKelas::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12))
            ->exists();

        if (! $diKelasXii) {
            throw new DomainException('Hanya siswa kelas XII pada periode ini yang dapat mendaftar SNBP.');
        }

        $ranking = RankingSnbp::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->first();

        if (! $ranking || ! $ranking->is_lengkap) {
            throw new DomainException('Nilai semester 1–5 Anda belum lengkap sehingga belum dapat mendaftar SNBP.');
        }

        $punyaPrestasi = (bool) ($dataPrestasi['punya_prestasi'] ?? false);
        $prestasiNama = $punyaPrestasi ? trim((string) ($dataPrestasi['prestasi_nama'] ?? '')) : null;
        $prestasiTingkat = $punyaPrestasi ? TingkatPrestasi::tryFrom((string) ($dataPrestasi['prestasi_tingkat'] ?? '')) : null;
        $prestasiKeterangan = $punyaPrestasi ? (trim((string) ($dataPrestasi['prestasi_keterangan'] ?? '')) ?: null) : null;

        if ($punyaPrestasi) {
            if ($prestasiNama === '') {
                throw new DomainException('Nama prestasi tertinggi wajib diisi.');
            }
            if (! $prestasiTingkat) {
                throw new DomainException('Tingkat prestasi minimal Kota/Kabupaten wajib dipilih.');
            }
        }

        $buktiBaruPath = null;
        $buktiLamaUntukHapus = null;

        try {
            $pendaftaran = DB::transaction(function () use (
                $siswa,
                $setting,
                $punyaPrestasi,
                $prestasiNama,
                $prestasiTingkat,
                $prestasiKeterangan,
                $buktiFile,
                &$buktiBaruPath,
                &$buktiLamaUntukHapus,
            ) {
                $ada = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                    ->where('siswa_id', $siswa->id)
                    ->lockForUpdate()
                    ->first();

                if ($ada && $ada->dibatalkan_at === null) {
                    throw new DomainException('Anda sudah terdaftar pada periode SNBP ini.');
                }

                $pathBuktiFinal = null;
                if ($punyaPrestasi) {
                    if ($buktiFile !== null) {
                        $buktiBaruPath = $this->simpanBuktiPrestasi($buktiFile, $setting->id, $siswa->id);
                        $pathBuktiFinal = $buktiBaruPath;
                        if ($ada?->prestasi_bukti_path) {
                            $buktiLamaUntukHapus = $ada->prestasi_bukti_path;
                        }
                    } elseif ($ada?->prestasi_bukti_path && is_file(public_path($ada->prestasi_bukti_path))) {
                        $pathBuktiFinal = $ada->prestasi_bukti_path;
                    } else {
                        throw new DomainException('Bukti sertifikat prestasi (JPG, PNG, atau PDF) wajib diunggah.');
                    }
                } elseif ($ada?->prestasi_bukti_path) {
                    $buktiLamaUntukHapus = $ada->prestasi_bukti_path;
                }

                $payloadPrestasi = $punyaPrestasi
                    ? [
                        'punya_prestasi' => true,
                        'prestasi_nama' => $prestasiNama,
                        'prestasi_tingkat' => $prestasiTingkat,
                        'prestasi_keterangan' => $prestasiKeterangan,
                        'prestasi_bukti_path' => $pathBuktiFinal,
                        'prestasi_status' => StatusVerifikasiPrestasi::Menunggu,
                        'prestasi_catatan_admin' => null,
                        'prestasi_diverifikasi_by' => null,
                        'prestasi_diverifikasi_at' => null,
                    ]
                    : [
                        'punya_prestasi' => false,
                        'prestasi_nama' => null,
                        'prestasi_tingkat' => null,
                        'prestasi_keterangan' => null,
                        'prestasi_bukti_path' => null,
                        'prestasi_status' => null,
                        'prestasi_catatan_admin' => null,
                        'prestasi_diverifikasi_by' => null,
                        'prestasi_diverifikasi_at' => null,
                    ];

                if ($ada) {
                    // Daftar ulang setelah batal bebas tanpa batas selama belum lewat deadline (R-SNBP-17)
                    $ada->update(array_merge([
                        'dibatalkan_at' => null,
                        'tanggal_daftar' => now(),
                        'jumlah_daftar_ulang' => $ada->jumlah_daftar_ulang + 1,
                        'status_terakhir' => null,
                        'status_berubah_at' => null,
                    ], $payloadPrestasi));

                    return $ada;
                }

                return SnbpPendaftaran::create(array_merge([
                    'snbp_setting_id' => $setting->id,
                    'siswa_id' => $siswa->id,
                    'jurusan_id' => $siswa->jurusan_id,
                    'tanggal_daftar' => now(),
                    'jumlah_daftar_ulang' => 0,
                ], $payloadPrestasi));
            });
        } catch (\Throwable $e) {
            if ($buktiBaruPath) {
                $this->hapusFilePublik($buktiBaruPath);
            }
            throw $e;
        }

        if ($buktiLamaUntukHapus && $buktiLamaUntukHapus !== $buktiBaruPath) {
            $this->hapusFilePublik($buktiLamaUntukHapus);
        }

        $this->statusService->sinkronkanPenanda($setting);

        $this->audit->catat('daftar_snbp', $pendaftaran, null, [
            'nama' => $siswa->nama,
            'nis' => $siswa->nis,
            'punya_prestasi' => $punyaPrestasi,
            'prestasi_tingkat' => $prestasiTingkat?->label(),
            'prestasi_nama' => $prestasiNama,
        ]);

        return $pendaftaran->fresh();
    }

    public function batalkan(Siswa $siswa, SnbpSetting $setting): SnbpPendaftaran
    {
        if (! $setting->isBisaDaftar()) {
            throw new DomainException('Pembatalan tidak dapat dilakukan karena periode sudah ditutup atau melewati batas waktu.');
        }

        $pendaftaran = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
            ->where('siswa_id', $siswa->id)
            ->whereNull('dibatalkan_at')
            ->first();

        if (! $pendaftaran) {
            throw new DomainException('Anda tidak memiliki pendaftaran aktif untuk dibatalkan.');
        }

        $pendaftaran->update([
            'dibatalkan_at' => now(),
        ]);

        $this->audit->catat('batal_snbp_siswa', $pendaftaran, null, [
            'nama' => $siswa->nama,
            'nis' => $siswa->nis,
        ]);

        // Cadangan otomatis naik dan penanda diperbarui (R-SNBP-22, R-SNBP-25)
        $this->statusService->sinkronkanPenanda($setting);

        return $pendaftaran->fresh();
    }

    /**
     * Pendaftaran siswa eligible SNBP secara manual oleh Admin.
     *
     * @param  array{punya_prestasi?: bool, prestasi_nama?: ?string, prestasi_tingkat?: ?string, prestasi_keterangan?: ?string, langsung_setujui?: bool}  $dataPrestasi
     */
    public function daftarkanOlehAdmin(
        Siswa $siswa,
        SnbpSetting $setting,
        array $dataPrestasi = [],
        ?UploadedFile $buktiFile = null,
    ): SnbpPendaftaran {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Pendaftaran manual tidak dapat dilakukan karena periode SNBP sudah final. Buka kembali periode terlebih dahulu.');
        }

        if ($siswa->status !== StatusSiswa::Aktif) {
            throw new DomainException("Siswa {$siswa->nama} tidak berstatus aktif sehingga tidak dapat didaftarkan.");
        }

        $diKelasXii = RiwayatKelas::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12))
            ->exists();

        if (! $diKelasXii) {
            throw new DomainException("Siswa {$siswa->nama} belum terdaftar di kelas XII pada tahun ajaran ini.");
        }

        $ranking = RankingSnbp::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->first();

        if (! $ranking || ! $ranking->is_lengkap) {
            throw new DomainException("Nilai semester 1–5 milik {$siswa->nama} belum lengkap atau ranking SNBP belum dihitung ulang.");
        }

        $punyaPrestasi = (bool) ($dataPrestasi['punya_prestasi'] ?? false);
        $prestasiNama = $punyaPrestasi ? trim((string) ($dataPrestasi['prestasi_nama'] ?? '')) : null;
        $prestasiTingkat = $punyaPrestasi ? TingkatPrestasi::tryFrom((string) ($dataPrestasi['prestasi_tingkat'] ?? '')) : null;
        $prestasiKeterangan = $punyaPrestasi ? (trim((string) ($dataPrestasi['prestasi_keterangan'] ?? '')) ?: null) : null;
        $langsungSetujui = (bool) ($dataPrestasi['langsung_setujui'] ?? true);

        if ($punyaPrestasi) {
            if ($prestasiNama === '') {
                throw new DomainException('Nama prestasi tertinggi wajib diisi bila memilih memiliki prestasi.');
            }
            if (! $prestasiTingkat) {
                throw new DomainException('Tingkat prestasi minimal Kota/Kabupaten wajib dipilih.');
            }
        }

        $buktiBaruPath = null;
        $buktiLamaUntukHapus = null;

        try {
            $pendaftaran = DB::transaction(function () use (
                $siswa,
                $setting,
                $punyaPrestasi,
                $prestasiNama,
                $prestasiTingkat,
                $prestasiKeterangan,
                $langsungSetujui,
                $buktiFile,
                &$buktiBaruPath,
                &$buktiLamaUntukHapus,
            ) {
                $ada = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                    ->where('siswa_id', $siswa->id)
                    ->lockForUpdate()
                    ->first();

                if ($ada && $ada->dibatalkan_at === null) {
                    throw new DomainException("Siswa {$siswa->nama} sudah terdaftar aktif pada periode SNBP ini.");
                }

                $pathBuktiFinal = null;
                if ($punyaPrestasi) {
                    if ($buktiFile !== null) {
                        $buktiBaruPath = $this->simpanBuktiPrestasi($buktiFile, $setting->id, $siswa->id);
                        $pathBuktiFinal = $buktiBaruPath;
                        if ($ada?->prestasi_bukti_path) {
                            $buktiLamaUntukHapus = $ada->prestasi_bukti_path;
                        }
                    } elseif ($ada?->prestasi_bukti_path && is_file(public_path($ada->prestasi_bukti_path))) {
                        $pathBuktiFinal = $ada->prestasi_bukti_path;
                    }
                } elseif ($ada?->prestasi_bukti_path) {
                    $buktiLamaUntukHapus = $ada->prestasi_bukti_path;
                }

                $payloadPrestasi = $punyaPrestasi
                    ? [
                        'punya_prestasi' => true,
                        'prestasi_nama' => $prestasiNama,
                        'prestasi_tingkat' => $prestasiTingkat,
                        'prestasi_keterangan' => $prestasiKeterangan,
                        'prestasi_bukti_path' => $pathBuktiFinal,
                        'prestasi_status' => $langsungSetujui ? StatusVerifikasiPrestasi::Disetujui : StatusVerifikasiPrestasi::Menunggu,
                        'prestasi_catatan_admin' => $langsungSetujui ? 'Didaftarkan & disetujui langsung oleh admin' : null,
                        'prestasi_diverifikasi_by' => $langsungSetujui ? Auth::id() : null,
                        'prestasi_diverifikasi_at' => $langsungSetujui ? now() : null,
                    ]
                    : [
                        'punya_prestasi' => false,
                        'prestasi_nama' => null,
                        'prestasi_tingkat' => null,
                        'prestasi_keterangan' => null,
                        'prestasi_bukti_path' => null,
                        'prestasi_status' => null,
                        'prestasi_catatan_admin' => null,
                        'prestasi_diverifikasi_by' => null,
                        'prestasi_diverifikasi_at' => null,
                    ];

                if ($ada) {
                    $ada->update(array_merge([
                        'dibatalkan_at' => null,
                        'tanggal_daftar' => now(),
                        'jumlah_daftar_ulang' => $ada->jumlah_daftar_ulang + 1,
                        'status_terakhir' => null,
                        'status_berubah_at' => null,
                    ], $payloadPrestasi));
                    $model = $ada;
                } else {
                    $model = SnbpPendaftaran::create(array_merge([
                        'snbp_setting_id' => $setting->id,
                        'siswa_id' => $siswa->id,
                        'jurusan_id' => $siswa->jurusan_id,
                        'tanggal_daftar' => now(),
                        'jumlah_daftar_ulang' => 0,
                    ], $payloadPrestasi));
                }

                $this->audit->catat('daftar_manual_snbp', $model, null, [
                    'nama' => $siswa->nama,
                    'nis' => $siswa->nis,
                    'punya_prestasi' => $punyaPrestasi,
                    'prestasi_tingkat' => $prestasiTingkat?->label(),
                ]);

                return $model;
            });
        } catch (\Throwable $e) {
            if ($buktiBaruPath) {
                $this->hapusFilePublik($buktiBaruPath);
            }
            throw $e;
        }

        if ($buktiLamaUntukHapus && $buktiLamaUntukHapus !== $buktiBaruPath) {
            $this->hapusFilePublik($buktiLamaUntukHapus);
        }

        $this->statusService->sinkronkanPenanda($setting);

        return $pendaftaran->fresh();
    }

    public function batalkanOlehAdmin(SnbpPendaftaran $pendaftaran, ?string $alasan = null): SnbpPendaftaran
    {
        $pendaftaran->loadMissing(['snbpSetting', 'siswa']);
        $setting = $pendaftaran->snbpSetting;

        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Pendaftaran tidak dapat dibatalkan karena periode SNBP sudah final. Buka kembali periode terlebih dahulu bila perlu membatalkan.');
        }

        if ($pendaftaran->dibatalkan_at !== null) {
            throw new DomainException('Pendaftaran siswa ini sudah dibatalkan sebelumnya.');
        }

        DB::transaction(function () use ($pendaftaran, $alasan) {
            $pendaftaran->update([
                'dibatalkan_at' => now(),
            ]);

            $this->audit->catat('batalkan_pendaftaran', $pendaftaran, null, [
                'nama' => $pendaftaran->siswa?->nama,
                'nis' => $pendaftaran->siswa?->nis,
                'alasan' => $alasan ?: 'Dibatalkan oleh admin',
            ]);
        });

        // Cadangan otomatis naik dan penanda diperbarui (R-SNBP-22, R-SNBP-25)
        $this->statusService->sinkronkanPenanda($setting);

        return $pendaftaran->fresh();
    }

    public function verifikasiPrestasi(
        SnbpPendaftaran $pendaftaran,
        StatusVerifikasiPrestasi $status,
        ?string $catatan = null,
    ): SnbpPendaftaran {
        $pendaftaran->loadMissing(['snbpSetting', 'siswa']);
        $setting = $pendaftaran->snbpSetting;

        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Verifikasi prestasi terkunci karena periode SNBP sudah final. Buka kembali periode terlebih dahulu.');
        }

        if ($pendaftaran->dibatalkan_at !== null) {
            throw new DomainException('Pendaftaran siswa ini sudah dibatalkan.');
        }

        if (! $pendaftaran->punya_prestasi) {
            throw new DomainException('Siswa ini tidak mengajukan prestasi.');
        }

        if (! in_array($status, [StatusVerifikasiPrestasi::Disetujui, StatusVerifikasiPrestasi::Ditolak], true)) {
            throw new DomainException('Status verifikasi harus Disetujui atau Ditolak.');
        }

        $catatanBersih = trim((string) $catatan) ?: null;

        DB::transaction(function () use ($pendaftaran, $status, $catatanBersih) {
            $lama = [
                'prestasi_status' => $pendaftaran->prestasi_status?->value,
                'prestasi_catatan_admin' => $pendaftaran->prestasi_catatan_admin,
            ];

            $pendaftaran->update([
                'prestasi_status' => $status,
                'prestasi_catatan_admin' => $catatanBersih,
                'prestasi_diverifikasi_by' => Auth::id(),
                'prestasi_diverifikasi_at' => now(),
            ]);

            $this->audit->catat('verifikasi_prestasi', $pendaftaran, $lama, [
                'nama' => $pendaftaran->siswa?->nama,
                'nis' => $pendaftaran->siswa?->nis,
                'prestasi_nama' => $pendaftaran->prestasi_nama,
                'prestasi_tingkat' => $pendaftaran->prestasi_tingkat?->label(),
                'prestasi_status' => $status->label(),
                'prestasi_catatan_admin' => $catatanBersih,
            ]);
        });

        $this->statusService->sinkronkanPenanda($setting);

        return $pendaftaran->fresh();
    }

    private function simpanBuktiPrestasi(UploadedFile $file, int $settingId, int $siswaId): string
    {
        $folderRelatif = 'uploads/prestasi';
        $folderAbsolut = public_path($folderRelatif);

        if (! is_dir($folderAbsolut)) {
            mkdir($folderAbsolut, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $namaFile = sprintf('prestasi-%d-%d-%d-%s.%s', $settingId, $siswaId, time(), Str::lower(Str::random(6)), $ext);
        $file->move($folderAbsolut, $namaFile);

        return "{$folderRelatif}/{$namaFile}";
    }

    private function hapusFilePublik(?string $pathRelatif): void
    {
        if (! $pathRelatif || ! str_starts_with($pathRelatif, 'uploads/prestasi/')) {
            return;
        }

        $fullPath = public_path($pathRelatif);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
