<?php

namespace App\Services\Ranking;

use App\Models\RankingSemester;
use App\Support\AkademikHelper;
use Illuminate\Support\Facades\DB;

class RankingSemesterService
{
    /**
     * Hitung ulang dan simpan peringkat kelas & jurusan untuk satu (tahun_ajaran_id, semester).
     * Mengikuti schema.md 4.1 dan R-RNK-01..R-RNK-08:
     * - Siswa belum lengkap disaring SEBELUM RANK() sehingga tidak menggeser peringkat siswa lain.
     * - Nilai konversi siswa pindahan (kelas_id IS NULL) otomatis tidak memengaruhi mapel_wajib / kelas lama.
     */
    public function hitungUlang(int $tahunAjaranId, int $semester): int
    {
        if ($semester < 1 || $semester > 5) {
            return 0;
        }

        $tingkat = AkademikHelper::tingkatDariSemester($semester);

        $rows = DB::select(
            <<<'SQL'
            WITH peserta AS (
                SELECT rk.siswa_id, rk.kelas_id, k.jurusan_id, k.tingkat, rk.tahun_ajaran_id
                FROM riwayat_kelas rk
                JOIN kelas k ON k.id = rk.kelas_id
                WHERE rk.tahun_ajaran_id = ? AND k.tingkat = ?
            ),
            mapel_wajib AS (
                SELECT k.jurusan_id, COUNT(DISTINCT n.mapel_id) AS jumlah_wajib
                FROM nilais n
                JOIN kelas k ON k.id = n.kelas_id
                WHERE n.tahun_ajaran_id = ? AND n.semester = ?
                GROUP BY k.jurusan_id
            ),
            rata AS (
                SELECT p.siswa_id, p.kelas_id, p.jurusan_id, p.tingkat, p.tahun_ajaran_id,
                       COUNT(n.id) AS jumlah_mapel,
                       ROUND(AVG(n.nilai), 4) AS rata_rata,
                       CASE
                           WHEN COUNT(n.id) > 0 AND COUNT(n.id) = COALESCE(MAX(mw.jumlah_wajib), 0)
                           THEN 1 ELSE 0
                       END AS is_lengkap
                FROM peserta p
                LEFT JOIN nilais n
                    ON n.siswa_id = p.siswa_id
                   AND n.tahun_ajaran_id = p.tahun_ajaran_id
                   AND n.semester = ?
                   AND n.kelas_id = p.kelas_id
                LEFT JOIN mapel_wajib mw ON mw.jurusan_id = p.jurusan_id
                GROUP BY p.siswa_id, p.kelas_id, p.jurusan_id, p.tingkat, p.tahun_ajaran_id
            )
            SELECT r.*,
                   CASE WHEN r.is_lengkap = 1 THEN
                       RANK() OVER (PARTITION BY r.kelas_id, r.is_lengkap ORDER BY r.rata_rata DESC)
                   END AS rank_kelas,
                   SUM(r.is_lengkap) OVER (PARTITION BY r.kelas_id) AS total_kelas,
                   CASE WHEN r.is_lengkap = 1 THEN
                       RANK() OVER (PARTITION BY r.jurusan_id, r.is_lengkap ORDER BY r.rata_rata DESC)
                   END AS rank_jurusan,
                   SUM(r.is_lengkap) OVER (PARTITION BY r.jurusan_id) AS total_jurusan
            FROM rata r
            SQL,
            [$tahunAjaranId, $tingkat, $tahunAjaranId, $semester, $semester]
        );

        DB::transaction(function () use ($tahunAjaranId, $semester, $rows) {
            $pesertaIds = array_map(fn ($r) => (int) $r->siswa_id, $rows);

            // Bersihkan baris lama bagi siswa yang sudah tidak lagi tercatat di riwayat_kelas TA ini
            RankingSemester::where('tahun_ajaran_id', $tahunAjaranId)
                ->where('semester', $semester)
                ->when($pesertaIds !== [], fn ($q) => $q->whereNotIn('siswa_id', $pesertaIds))
                ->delete();

            if ($rows === []) {
                return;
            }

            $now = now();
            $payload = array_map(fn ($r) => [
                'siswa_id' => (int) $r->siswa_id,
                'tahun_ajaran_id' => (int) $r->tahun_ajaran_id,
                'kelas_id' => (int) $r->kelas_id,
                'jurusan_id' => (int) $r->jurusan_id,
                'tingkat' => (int) $r->tingkat,
                'semester' => $semester,
                'jumlah_mapel' => (int) $r->jumlah_mapel,
                'is_lengkap' => (bool) $r->is_lengkap,
                'rata_rata' => $r->rata_rata !== null ? (string) $r->rata_rata : null,
                'rank_kelas' => $r->rank_kelas !== null ? (int) $r->rank_kelas : null,
                'total_kelas' => (int) $r->total_kelas,
                'rank_jurusan' => $r->rank_jurusan !== null ? (int) $r->rank_jurusan : null,
                'total_jurusan' => (int) $r->total_jurusan,
                'dihitung_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ], $rows);

            foreach (array_chunk($payload, 500) as $chunk) {
                RankingSemester::upsert(
                    $chunk,
                    ['siswa_id', 'semester', 'tahun_ajaran_id'],
                    [
                        'kelas_id',
                        'jurusan_id',
                        'tingkat',
                        'jumlah_mapel',
                        'is_lengkap',
                        'rata_rata',
                        'rank_kelas',
                        'total_kelas',
                        'rank_jurusan',
                        'total_jurusan',
                        'dihitung_at',
                        'updated_at',
                    ]
                );
            }
        });

        return count($rows);
    }
}
