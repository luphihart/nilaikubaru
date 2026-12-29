<?php

namespace App\Services\Snbp;

use App\Enums\StatusSnbp;
use App\Models\Jurusan;
use App\Models\SnbpKuota;
use App\Models\SnbpMapelPrioritas;
use App\Models\SnbpSetting;
use App\Services\AuditLogService;
use App\Services\Ranking\RankingSnbpService;
use DomainException;
use Illuminate\Support\Facades\DB;

class SnbpPengaturanService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly RankingSnbpService $rankingSnbpService,
        private readonly StatusEligibleService $statusService,
    ) {}

    public function buatAtauAmbil(int $tahunAjaranId): SnbpSetting
    {
        return SnbpSetting::firstOrCreate(
            ['tahun_ajaran_id' => $tahunAjaranId],
            [
                'is_aktif' => false,
                'tampilkan_pendaftar_siswa' => false,
                'status' => StatusSnbp::Draft,
                'poin_prestasi_kota' => 0.50,
                'poin_prestasi_provinsi' => 1.00,
                'poin_prestasi_nasional' => 2.00,
                'poin_prestasi_internasional' => 3.00,
            ]
        );
    }

    public function perbaruiJadwalDanCatatan(SnbpSetting $setting, array $data): SnbpSetting
    {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Periode SNBP sudah final dan terkunci.');
        }

        $lama = $setting->toArray();
        $setting->update([
            'tanggal_buka' => $data['tanggal_buka'] ?: null,
            'tanggal_tutup' => $data['tanggal_tutup'] ?: null,
            'catatan' => $data['catatan'] ?: null,
        ]);

        $this->audit->catat('update', $setting, $lama, $setting->fresh()->toArray());

        return $setting;
    }

    public function ubahAktif(SnbpSetting $setting, bool $aktifkan): SnbpSetting
    {
        $lama = $setting->toArray();

        if ($aktifkan) {
            $setting->update(['is_aktif' => true]);

            // Pastikan ranking SNBP sudah terhitung saat modul diaktifkan
            $this->rankingSnbpService->hitungUlang($setting->tahun_ajaran_id);
            $this->statusService->sinkronkanPenanda($setting->fresh());

            $this->audit->catat('aktifkan_modul', $setting, $lama, $setting->fresh()->toArray());
        } else {
            $setting->update(['is_aktif' => false]);
            $this->audit->catat('nonaktifkan_modul', $setting, $lama, $setting->fresh()->toArray());
        }

        return $setting->fresh();
    }

    public function ubahTampilkanPendaftarSiswa(SnbpSetting $setting, bool $tampilkan): SnbpSetting
    {
        $lama = ['tampilkan_pendaftar_siswa' => (bool) $setting->tampilkan_pendaftar_siswa];
        $setting->update(['tampilkan_pendaftar_siswa' => $tampilkan]);
        $this->audit->catat('toggle_pendaftar_siswa', $setting, $lama, [
            'tampilkan_pendaftar_siswa' => $tampilkan,
        ]);

        return $setting->fresh();
    }

    public function bukaPeriode(SnbpSetting $setting): SnbpSetting
    {
        if ($setting->status !== StatusSnbp::Draft) {
            throw new DomainException('Hanya periode berstatus Draft yang dapat dibuka dari awal.');
        }

        if (! $setting->tanggal_tutup) {
            throw new DomainException('Atur deadline pendaftaran (tanggal tutup) terlebih dahulu sebelum membuka pendaftaran SNBP.');
        }

        if ($setting->tanggal_tutup->isPast()) {
            throw new DomainException('Deadline pendaftaran (tanggal tutup) sudah terlewat. Perbarui tanggal tutup terlebih dahulu sebelum membuka pendaftaran.');
        }

        $lama = $setting->toArray();
        $setting->update(['status' => StatusSnbp::Buka]);

        $this->rankingSnbpService->hitungUlang($setting->tahun_ajaran_id);
        $this->statusService->sinkronkanPenanda($setting->fresh());

        $this->audit->catat('buka_periode', $setting, $lama, $setting->fresh()->toArray());

        return $setting->fresh();
    }

    public function tutupPeriode(SnbpSetting $setting): SnbpSetting
    {
        if ($setting->status !== StatusSnbp::Buka) {
            throw new DomainException('Hanya periode berstatus Dibuka yang dapat ditutup.');
        }

        $lama = $setting->toArray();
        $setting->update(['status' => StatusSnbp::Tutup]);
        $this->audit->catat('tutup_periode', $setting, $lama, $setting->fresh()->toArray());

        return $setting->fresh();
    }

    public function bukaPeriodeDariTutup(SnbpSetting $setting): SnbpSetting
    {
        if ($setting->status !== StatusSnbp::Tutup) {
            throw new DomainException('Periode tidak berstatus Tutup.');
        }

        if (! $setting->tanggal_tutup || $setting->tanggal_tutup->isPast()) {
            throw new DomainException('Deadline pendaftaran (tanggal tutup) sudah terlewat. Perbarui tanggal tutup terlebih dahulu sebelum membuka kembali pendaftaran.');
        }

        $lama = $setting->toArray();
        $setting->update(['status' => StatusSnbp::Buka]);
        $this->audit->catat('buka_periode', $setting, $lama, $setting->fresh()->toArray());

        return $setting->fresh();
    }

    /**
     * @param  array<int, int>  $kuotaPerJurusan  [jurusan_id => kuota]
     */
    public function simpanKuota(SnbpSetting $setting, array $kuotaPerJurusan): void
    {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Kuota terkunci karena periode SNBP sudah final (R-SNBP-32).');
        }

        $jurusanValidIds = Jurusan::pluck('id')->all();

        DB::transaction(function () use ($setting, $kuotaPerJurusan, $jurusanValidIds) {
            $lama = SnbpKuota::where('snbp_setting_id', $setting->id)
                ->pluck('kuota', 'jurusan_id')
                ->all();

            foreach ($kuotaPerJurusan as $jurusanId => $kuota) {
                $jId = (int) $jurusanId;
                if (! in_array($jId, $jurusanValidIds, true)) {
                    throw new DomainException("Jurusan dengan ID {$jId} tidak ditemukan.");
                }

                $nilaiKuota = max(0, (int) $kuota);
                SnbpKuota::updateOrCreate(
                    ['snbp_setting_id' => $setting->id, 'jurusan_id' => $jId],
                    ['kuota' => $nilaiKuota]
                );
            }

            $baru = SnbpKuota::where('snbp_setting_id', $setting->id)
                ->pluck('kuota', 'jurusan_id')
                ->all();

            $this->audit->catat('ubah_kuota', $setting, $lama, $baru);
        });

        $this->statusService->sinkronkanPenanda($setting);
    }

    /**
     * @param  array{poin_prestasi_kota: float|int|string, poin_prestasi_provinsi: float|int|string, poin_prestasi_nasional: float|int|string, poin_prestasi_internasional: float|int|string}  $bobot
     */
    public function simpanBobotPrestasi(SnbpSetting $setting, array $bobot): SnbpSetting
    {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Poin prestasi terkunci karena periode SNBP sudah final.');
        }

        $lama = [
            'poin_prestasi_kota' => (float) $setting->poin_prestasi_kota,
            'poin_prestasi_provinsi' => (float) $setting->poin_prestasi_provinsi,
            'poin_prestasi_nasional' => (float) $setting->poin_prestasi_nasional,
            'poin_prestasi_internasional' => (float) $setting->poin_prestasi_internasional,
        ];

        $baru = [
            'poin_prestasi_kota' => round((float) $bobot['poin_prestasi_kota'], 2),
            'poin_prestasi_provinsi' => round((float) $bobot['poin_prestasi_provinsi'], 2),
            'poin_prestasi_nasional' => round((float) $bobot['poin_prestasi_nasional'], 2),
            'poin_prestasi_internasional' => round((float) $bobot['poin_prestasi_internasional'], 2),
        ];

        $setting->update($baru);
        $this->audit->catat('ubah_bobot_prestasi', $setting, $lama, $baru);
        $this->statusService->sinkronkanPenanda($setting->fresh());

        return $setting->fresh();
    }

    public function tambahMapelPrioritas(SnbpSetting $setting, int $jurusanId, int $mapelId): SnbpMapelPrioritas
    {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Mapel prioritas terkunci karena periode SNBP sudah final.');
        }

        $item = DB::transaction(function () use ($setting, $jurusanId, $mapelId) {
            $ada = SnbpMapelPrioritas::where('snbp_setting_id', $setting->id)
                ->where('jurusan_id', $jurusanId)
                ->where('mapel_id', $mapelId)
                ->exists();

            if ($ada) {
                throw new DomainException('Mata pelajaran tersebut sudah masuk daftar prioritas jurusan ini.');
            }

            $maxUrutan = (int) SnbpMapelPrioritas::where('snbp_setting_id', $setting->id)
                ->where('jurusan_id', $jurusanId)
                ->max('urutan');

            $created = SnbpMapelPrioritas::create([
                'snbp_setting_id' => $setting->id,
                'jurusan_id' => $jurusanId,
                'mapel_id' => $mapelId,
                'urutan' => $maxUrutan + 1,
            ]);

            $this->audit->catat('ubah_mapel_prioritas', $setting, null, [
                'aksi' => 'tambah',
                'jurusan_id' => $jurusanId,
                'mapel_id' => $mapelId,
                'urutan' => $created->urutan,
            ]);

            return $created;
        });

        $this->statusService->sinkronkanPenanda($setting);

        return $item;
    }

    public function geserMapelPrioritas(SnbpMapelPrioritas $item, string $arah): void
    {
        $setting = $item->snbpSetting;
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Mapel prioritas terkunci karena periode SNBP sudah final.');
        }

        DB::transaction(function () use ($item, $arah, $setting) {
            $daftar = SnbpMapelPrioritas::where('snbp_setting_id', $item->snbp_setting_id)
                ->where('jurusan_id', $item->jurusan_id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->values();

            $idx = $daftar->search(fn ($r) => $r->id === $item->id);
            if ($idx === false) {
                return;
            }

            $targetIdx = $arah === 'naik' ? $idx - 1 : $idx + 1;
            if ($targetIdx < 0 || $targetIdx >= $daftar->count()) {
                return;
            }

            $lain = $daftar[$targetIdx];
            $uLama = $item->urutan;
            $item->update(['urutan' => $lain->urutan]);
            $lain->update(['urutan' => $uLama]);

            $this->normalisasiPrioritas($item->snbp_setting_id, $item->jurusan_id);

            $this->audit->catat('ubah_mapel_prioritas', $setting, null, [
                'aksi' => "geser_{$arah}",
                'jurusan_id' => $item->jurusan_id,
                'mapel_id' => $item->mapel_id,
            ]);
        });

        $this->statusService->sinkronkanPenanda($setting);
    }

    public function hapusMapelPrioritas(SnbpMapelPrioritas $item): void
    {
        $setting = $item->snbpSetting;
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Mapel prioritas terkunci karena periode SNBP sudah final.');
        }

        DB::transaction(function () use ($item, $setting) {
            $lama = $item->toArray();
            $sId = $item->snbp_setting_id;
            $jId = $item->jurusan_id;
            $item->delete();
            $this->normalisasiPrioritas($sId, $jId);

            $this->audit->catat('ubah_mapel_prioritas', $setting, $lama, ['aksi' => 'hapus']);
        });

        $this->statusService->sinkronkanPenanda($setting);
    }

    private function normalisasiPrioritas(int $settingId, int $jurusanId): void
    {
        $items = SnbpMapelPrioritas::where('snbp_setting_id', $settingId)
            ->where('jurusan_id', $jurusanId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        foreach ($items as $i => $row) {
            if ($row->urutan !== $i + 1) {
                $row->update(['urutan' => $i + 1]);
            }
        }
    }
}
