<?php

namespace App\Services\Snbp;

use App\Enums\StatusSnbp;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinalisasiService
{
    public function __construct(
        private readonly StatusEligibleService $statusService,
        private readonly AuditLogService $audit,
    ) {}

    public function finalisasi(SnbpSetting $setting): SnbpSetting
    {
        if ($setting->status === StatusSnbp::Final) {
            throw new DomainException('Periode SNBP ini sudah difinalisasi.');
        }

        if ($setting->status === StatusSnbp::Draft) {
            throw new DomainException('Periode masih berstatus Draft. Buka dan tutup periode terlebih dahulu sebelum finalisasi.');
        }

        $daftar = $this->statusService->daftarPerJurusan($setting);

        DB::transaction(function () use ($setting, $daftar) {
            $lama = $setting->toArray();

            foreach ($daftar as $row) {
                /** @var SnbpPendaftaran $p */
                $p = $row['pendaftaran'];
                $p->update([
                    'status_final' => $row['status'],
                    'rank_snapshot' => $row['rank_jurusan'],
                    'urutan_snapshot' => $row['urutan'],
                    'rata_snapshot' => $row['rata_rata_snbp'],
                    'poin_prestasi_snapshot' => $row['poin_prestasi'],
                    'skor_snapshot' => $row['skor_akhir'],
                ]);
            }

            $setting->update([
                'status' => StatusSnbp::Final,
                'is_aktif' => true,
                'finalized_at' => now(),
                'finalized_by' => Auth::id(),
            ]);

            $this->audit->catat('finalisasi', $setting, $lama, [
                'status' => StatusSnbp::Final->value,
                'total_pendaftar_aktif' => $daftar->count(),
            ]);
        });

        return $setting->fresh();
    }

    public function bukaKembali(SnbpSetting $setting, string $alasan): SnbpSetting
    {
        if ($setting->status !== StatusSnbp::Final) {
            throw new DomainException('Periode SNBP tidak berstatus Final.');
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan membuka kembali periode final wajib diisi.');
        }

        DB::transaction(function () use ($setting, $alasanBersih) {
            $lama = $setting->toArray();

            SnbpPendaftaran::where('snbp_setting_id', $setting->id)->update([
                'status_final' => null,
                'rank_snapshot' => null,
                'urutan_snapshot' => null,
                'rata_snapshot' => null,
                'poin_prestasi_snapshot' => null,
                'skor_snapshot' => null,
            ]);

            $setting->update([
                'status' => StatusSnbp::Tutup,
                'finalized_at' => null,
                'finalized_by' => null,
            ]);

            $this->audit->catat('buka_kembali', $setting, $lama, [
                'status' => StatusSnbp::Tutup->value,
                'alasan' => $alasanBersih,
            ]);
        });

        return $setting->fresh();
    }
}
