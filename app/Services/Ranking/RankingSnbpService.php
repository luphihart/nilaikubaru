<?php

namespace App\Services\Ranking;

use App\Enums\StatusSiswa;
use App\Enums\StatusSnbp;
use App\Models\MapelKurikulum;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\SnbpSetting;
use App\Support\AkademikHelper;
use Illuminate\Support\Facades\DB;

class RankingSnbpService
{
    /**
     * Hitung ulang ranking SNBP untuk peserta kelas XII pada satu tahun ajaran (R-SNBP-01..R-SNBP-06):
     * - Peserta: siswa aktif di kelas XII pada tahun_ajaran_id (R-AKD-09).
     * - Mengambil nilai tahun ajaran TERBARU tiap semester 1..5 (R-AKD-08), termasuk nilai siswa pindahan (kelas_id IS NULL, R-AKD-10).
     * - Rata-rata SNBP = SUM(nilai) / COUNT(nilai) seluruh mapel semester 1–5 (R-SNBP-02).
     * - Tidak menghitung ulang jika periode SNBP sudah berstatus final (R-SNBP-06).
     */
    public function hitungUlang(int $tahunAjaranId): int
    {
        $setting = SnbpSetting::where('tahun_ajaran_id', $tahunAjaranId)->first();
        if ($setting && $setting->status === StatusSnbp::Final) {
            return 0;
        }

        // Peserta kelas XII aktif pada tahun ajaran periode SNBP
        $peserta = RiwayatKelas::with(['siswa', 'kelas'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12))
            ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif))
            ->get();

        if ($peserta->isEmpty()) {
            RankingSnbp::where('tahun_ajaran_id', $tahunAjaranId)->delete();

            return 0;
        }

        $siswaIds = $peserta->pluck('siswa_id')->all();

        // Ambil nilai semester 1..5 dari tahun ajaran TERBARU (berdasarkan tahun_mulai DESC) untuk tiap (siswa_id, semester)
        $placeholders = implode(',', array_fill(0, count($siswaIds), '?'));
        $nilaiTerbaru = DB::select(
            <<<SQL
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
                    WHERE n.siswa_id IN ({$placeholders})
                      AND n.semester BETWEEN 1 AND 5
                    GROUP BY n.siswa_id, n.semester, n.tahun_ajaran_id, ta.tahun_mulai
                ) x
                WHERE rn = 1
            )
            SELECT n.siswa_id, n.semester, n.tahun_ajaran_id, n.kelas_id, n.nilai
            FROM nilais n
            JOIN ta_terbaru t ON t.siswa_id = n.siswa_id
                             AND t.semester = n.semester
                             AND t.tahun_ajaran_id = n.tahun_ajaran_id
            SQL,
            $siswaIds
        );

        // Hitung mapel wajib per (tahun_ajaran_id, semester, jurusan_id) dari nilai kelas reguler
        $mapelWajibReguler = DB::table('nilais as n')
            ->join('kelas as k', 'k.id', '=', 'n.kelas_id')
            ->whereBetween('n.semester', [1, 5])
            ->selectRaw('n.tahun_ajaran_id, n.semester, k.jurusan_id, COUNT(DISTINCT n.mapel_id) as jumlah')
            ->groupBy('n.tahun_ajaran_id', 'n.semester', 'k.jurusan_id')
            ->get()
            ->keyBy(fn ($r) => "{$r->tahun_ajaran_id}|{$r->semester}|{$r->jurusan_id}");

        // Fallback mapel wajib dari kurikulum aktif per (jurusan_id, tingkat) untuk nilai siswa pindahan (kelas_id IS NULL)
        $mapelKurikulumCount = MapelKurikulum::where('is_aktif', true)
            ->selectRaw('jurusan_id, tingkat, COUNT(*) as jumlah')
            ->groupBy('jurusan_id', 'tingkat')
            ->get()
            ->keyBy(fn ($r) => "{$r->jurusan_id}|{$r->tingkat}");

        // Kelompokkan nilai per siswa & semester
        $grouped = [];
        foreach ($nilaiTerbaru as $row) {
            $grouped[(int) $row->siswa_id][(int) $row->semester][] = $row;
        }

        // Hitung agregat per siswa
        $hasilPerSiswa = [];
        foreach ($peserta as $riwayat) {
            $sid = (int) $riwayat->siswa_id;
            $jurusanId = (int) $riwayat->kelas->jurusan_id;
            $rataSem = [1 => null, 2 => null, 3 => null, 4 => null, 5 => null];
            $semuaLengkap = true;
            $sumTotal = 0.0;
            $countTotal = 0;

            for ($sem = 1; $sem <= 5; $sem++) {
                $rowsSem = $grouped[$sid][$sem] ?? [];
                $jumlahAda = count($rowsSem);

                if ($jumlahAda === 0) {
                    $semuaLengkap = false;

                    continue;
                }

                $taSem = (int) $rowsSem[0]->tahun_ajaran_id;
                $tingkatSem = AkademikHelper::tingkatDariSemester($sem);

                // Utamakan jumlah mapel wajib reguler pada TA tersebut agar perubahan kurikulum di masa depan tidak merusak semester lampau (R-MPL-04)
                $wajib = (int) ($mapelWajibReguler["{$taSem}|{$sem}|{$jurusanId}"]->jumlah ?? 0);
                if ($wajib === 0) {
                    $wajib = (int) ($mapelKurikulumCount["{$jurusanId}|{$tingkatSem}"]->jumlah ?? 0);
                }

                if ($wajib === 0 || $jumlahAda < $wajib) {
                    $semuaLengkap = false;

                    continue;
                }

                $sumSem = 0.0;
                foreach ($rowsSem as $r) {
                    $val = (float) $r->nilai;
                    $sumSem += $val;
                    $sumTotal += $val;
                    $countTotal++;
                }

                $rataSem[$sem] = round($sumSem / $jumlahAda, 4);
            }

            $hasilPerSiswa[] = [
                'siswa_id' => $sid,
                'tahun_ajaran_id' => $tahunAjaranId,
                'jurusan_id' => $jurusanId,
                'rata_sem1' => $rataSem[1],
                'rata_sem2' => $rataSem[2],
                'rata_sem3' => $rataSem[3],
                'rata_sem4' => $rataSem[4],
                'rata_sem5' => $rataSem[5],
                'jumlah_mapel_total' => $semuaLengkap ? $countTotal : null,
                'rata_rata_snbp' => ($semuaLengkap && $countTotal > 0) ? round($sumTotal / $countTotal, 4) : null,
                'is_lengkap' => $semuaLengkap,
                'rank_jurusan' => null,
                'total_jurusan' => 0,
            ];
        }

        // Hitung competition ranking per jurusan hanya untuk siswa yang lengkap (R-SNBP-03, R-SNBP-04)
        $byJurusan = [];
        foreach ($hasilPerSiswa as $idx => $item) {
            $byJurusan[$item['jurusan_id']][] = $idx;
        }

        foreach ($byJurusan as $indices) {
            $lengkapIndices = array_values(array_filter($indices, fn ($i) => $hasilPerSiswa[$i]['is_lengkap']));
            $totalLengkap = count($lengkapIndices);

            foreach ($indices as $i) {
                $hasilPerSiswa[$i]['total_jurusan'] = $totalLengkap;
            }

            usort($lengkapIndices, fn ($a, $b) => $hasilPerSiswa[$b]['rata_rata_snbp'] <=> $hasilPerSiswa[$a]['rata_rata_snbp']);

            $prevVal = null;
            $rank = 0;
            foreach ($lengkapIndices as $pos => $i) {
                $val = $hasilPerSiswa[$i]['rata_rata_snbp'];
                if ($prevVal === null || $val < $prevVal) {
                    $rank = $pos + 1;
                    $prevVal = $val;
                }
                $hasilPerSiswa[$i]['rank_jurusan'] = $rank;
            }
        }

        DB::transaction(function () use ($tahunAjaranId, $siswaIds, $hasilPerSiswa) {
            RankingSnbp::where('tahun_ajaran_id', $tahunAjaranId)
                ->whereNotIn('siswa_id', $siswaIds)
                ->delete();

            $now = now();
            $payload = array_map(fn ($item) => array_merge($item, [
                'dihitung_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]), $hasilPerSiswa);

            foreach (array_chunk($payload, 500) as $chunk) {
                RankingSnbp::upsert(
                    $chunk,
                    ['siswa_id', 'tahun_ajaran_id'],
                    [
                        'jurusan_id',
                        'rata_sem1',
                        'rata_sem2',
                        'rata_sem3',
                        'rata_sem4',
                        'rata_sem5',
                        'jumlah_mapel_total',
                        'rata_rata_snbp',
                        'is_lengkap',
                        'rank_jurusan',
                        'total_jurusan',
                        'dihitung_at',
                        'updated_at',
                    ]
                );
            }
        });

        return count($hasilPerSiswa);
    }
}
