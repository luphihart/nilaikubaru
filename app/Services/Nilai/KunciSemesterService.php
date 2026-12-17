<?php

namespace App\Services\Nilai;

use App\Enums\StatusSnbp;
use App\Models\KunciSemester;
use App\Models\RiwayatKelas;
use App\Models\SnbpSetting;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\Auth;

class KunciSemesterService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function isTerkunci(int $tahunAjaranId, int $semester): bool
    {
        return KunciSemester::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->where('is_terkunci', true)
            ->exists();
    }

    public function pastikanTidakTerkunci(int $tahunAjaranId, int $semester): void
    {
        if ($this->isTerkunci($tahunAjaranId, $semester)) {
            throw new DomainException("Nilai semester {$semester} pada tahun ajaran ini sedang terkunci. Buka kunci terlebih dahulu bila dibutuhkan perbaikan.");
        }
    }

    /**
     * Cek apakah ada siswa dalam daftar yang menjadi peserta periode SNBP berstatus final (R-IMP-15, R-SNBP-32).
     */
    public function pastikanTidakTerkunciSnbpFinal(array $siswaIds, int $semester): void
    {
        if ($semester < 1 || $semester > 5 || $siswaIds === []) {
            return;
        }

        $taFinalIds = SnbpSetting::where('status', StatusSnbp::Final)
            ->pluck('tahun_ajaran_id')
            ->all();

        if ($taFinalIds === []) {
            return;
        }

        $terkunci = RiwayatKelas::whereIn('siswa_id', $siswaIds)
            ->whereIn('tahun_ajaran_id', $taFinalIds)
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12))
            ->exists();

        if ($terkunci) {
            throw new DomainException('Sebagian siswa termasuk peserta periode SNBP yang sudah final. Nilai semester 1–5 terkunci kecuali periode SNBP dibuka kembali.');
        }
    }

    public function kunci(int $tahunAjaranId, int $semester): KunciSemester
    {
        $kunci = KunciSemester::firstOrNew([
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => $semester,
        ]);

        $lama = $kunci->exists ? $kunci->toArray() : null;

        $kunci->fill([
            'is_terkunci' => true,
            'dikunci_at' => now(),
            'dikunci_by' => Auth::id(),
        ])->save();

        $this->audit->catat('kunci_semester', $kunci, $lama, $kunci->toArray());

        return $kunci;
    }

    public function bukaKunci(int $tahunAjaranId, int $semester, string $alasan): KunciSemester
    {
        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan membuka kunci nilai wajib diisi.');
        }

        $kunci = KunciSemester::firstOrNew([
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => $semester,
        ]);

        $lama = $kunci->exists ? $kunci->toArray() : null;

        $kunci->fill([
            'is_terkunci' => false,
            'dibuka_at' => now(),
            'dibuka_by' => Auth::id(),
            'alasan_buka' => $alasanBersih,
        ])->save();

        $this->audit->catat('buka_kunci_semester', $kunci, $lama, $kunci->toArray());

        return $kunci;
    }
}
