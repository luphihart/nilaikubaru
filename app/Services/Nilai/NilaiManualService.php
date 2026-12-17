<?php

namespace App\Services\Nilai;

use App\Enums\StatusSnbp;
use App\Jobs\HitungUlangRankingJob;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\SnbpSetting;
use App\Services\AuditLogService;
use App\Services\Ranking\RankingSnbpService;
use App\Services\Snbp\StatusEligibleService;
use App\Support\AkademikHelper;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NilaiManualService
{
    public function __construct(
        private readonly KunciSemesterService $kunciService,
        private readonly AuditLogService $audit,
        private readonly RankingSnbpService $rankingSnbpService,
        private readonly StatusEligibleService $statusEligibleService,
    ) {}

    public function koreksiNilai(Nilai $nilai, mixed $nilaiBaruRaw, string $alasan): Nilai
    {
        $this->kunciService->pastikanTidakTerkunci($nilai->tahun_ajaran_id, $nilai->semester);
        $this->kunciService->pastikanTidakTerkunciSnbpFinal([$nilai->siswa_id], $nilai->semester);

        [$valid, $nilaiAngka, $pesanError] = AkademikHelper::parseNilai($nilaiBaruRaw);
        if (! $valid) {
            throw new DomainException("Nilai tidak valid: {$pesanError}.");
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan koreksi nilai wajib diisi.');
        }

        $lama = [
            'nilai' => $nilai->nilai,
            'siswa_id' => $nilai->siswa_id,
            'mapel_id' => $nilai->mapel_id,
            'semester' => $nilai->semester,
        ];

        $nilai->update(['nilai' => $nilaiAngka]);

        $this->audit->catat('koreksi_nilai', $nilai, $lama, [
            'nilai' => $nilaiAngka,
            'alasan' => $alasanBersih,
        ]);

        if ($nilai->kelas_id !== null) {
            HitungUlangRankingJob::dispatchSync($nilai->tahun_ajaran_id, $nilai->semester);
        } else {
            $this->hitungUlangSnbpNonFinal();
        }

        return $nilai;
    }

    /**
     * Melengkapi nilai semester 1–5 bagi siswa pindahan (R-AKD-10).
     * Disimpan dengan kelas_id = NULL agar tidak mengubah peringkat kelas tahun ajaran lampau.
     *
     * @param  array<int, mixed>  $nilaiPerMapel  mapel_id => nilai
     */
    public function simpanNilaiPindahan(
        int $siswaId,
        int $tahunAjaranId,
        int $semester,
        array $nilaiPerMapel,
    ): int {
        if ($semester < 1 || $semester > 5) {
            throw new DomainException('Semester nilai siswa pindahan harus antara 1 sampai 5.');
        }

        $this->kunciService->pastikanTidakTerkunci($tahunAjaranId, $semester);
        $this->kunciService->pastikanTidakTerkunciSnbpFinal([$siswaId], $semester);

        $siswa = Siswa::findOrFail($siswaId);
        $tingkat = AkademikHelper::tingkatDariSemester($semester);

        $kurikulum = MapelKurikulum::with('mapel')
            ->where('jurusan_id', $siswa->jurusan_id)
            ->where('tingkat', $tingkat)
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        if ($kurikulum->isEmpty()) {
            throw new DomainException("Kurikulum tingkat {$tingkat} jurusan siswa belum diatur.");
        }

        $siapSimpan = [];
        foreach ($kurikulum as $mk) {
            $raw = $nilaiPerMapel[$mk->mapel_id] ?? null;
            [$valid, $nilaiAngka, $alasan] = AkademikHelper::parseNilai($raw);
            if (! $valid) {
                throw new DomainException("Mapel {$mk->mapel->nama}: {$alasan}.");
            }
            $siapSimpan[] = [
                'mapel_id' => $mk->mapel_id,
                'nilai' => $nilaiAngka,
            ];
        }

        $jumlah = DB::transaction(function () use ($siswa, $tahunAjaranId, $semester, $siapSimpan) {
            $now = now();
            $userId = Auth::id();

            $rows = array_map(fn ($item) => [
                'siswa_id' => $siswa->id,
                'mapel_id' => $item['mapel_id'],
                'semester' => $semester,
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_id' => null,
                'nilai' => $item['nilai'],
                'import_batch_id' => null,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $siapSimpan);

            Nilai::upsert(
                $rows,
                ['siswa_id', 'mapel_id', 'semester', 'tahun_ajaran_id'],
                ['nilai', 'created_by', 'updated_at']
            );

            $this->audit->catat('input_nilai_pindahan', $siswa, null, [
                'tahun_ajaran_id' => $tahunAjaranId,
                'semester' => $semester,
                'jumlah_mapel' => count($siapSimpan),
            ]);

            return count($siapSimpan);
        });

        // Perbarui ranking SNBP & penanda status periode yang belum final (chain effect)
        $this->hitungUlangSnbpNonFinal();

        return $jumlah;
    }

    private function hitungUlangSnbpNonFinal(): void
    {
        $settingsAktif = SnbpSetting::where('status', '!=', StatusSnbp::Final)->get();
        foreach ($settingsAktif as $setting) {
            $this->rankingSnbpService->hitungUlang($setting->tahun_ajaran_id);
            $this->statusEligibleService->sinkronkanPenanda($setting);
        }
    }
}
