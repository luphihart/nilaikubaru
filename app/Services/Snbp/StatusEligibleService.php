<?php

namespace App\Services\Snbp;

use App\Enums\StatusEligible;
use App\Enums\StatusSnbp;
use App\Enums\StatusVerifikasiPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\RiwayatKelas;
use App\Models\SnbpKuota;
use App\Models\SnbpMapelPrioritas;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StatusEligibleService
{
    /**
     * Menghitung atau membaca (bila final) daftar pendaftar aktif per jurusan lengkap dengan
     * urutan, poin prestasi terverifikasi, skor akhir, dan status Eligible/Cadangan.
     *
     * @return Collection<int, array{
     *     pendaftaran: SnbpPendaftaran,
     *     siswa_id: int,
     *     jurusan_id: int,
     *     nis: string,
     *     nama: string,
     *     kelas_nama: string,
     *     rata_rata_snbp: float,
     *     poin_prestasi: float,
     *     skor_akhir: float,
     *     punya_prestasi: bool,
     *     prestasi_nama: ?string,
     *     prestasi_tingkat: ?TingkatPrestasi,
     *     prestasi_keterangan: ?string,
     *     prestasi_bukti_url: ?string,
     *     prestasi_status: ?StatusVerifikasiPrestasi,
     *     prestasi_catatan_admin: ?string,
     *     rank_jurusan: ?int,
     *     urutan: int,
     *     kuota: int,
     *     status: StatusEligible,
     *     status_berubah_at: ?Carbon,
     *     is_final: bool,
     * }>
     */
    public function daftarPerJurusan(SnbpSetting $setting, ?int $jurusanId = null): Collection
    {
        $kuotaByJurusan = SnbpKuota::where('snbp_setting_id', $setting->id)
            ->pluck('kuota', 'jurusan_id')
            ->all();

        $pendaftarans = SnbpPendaftaran::with(['siswa', 'jurusan'])
            ->where('snbp_setting_id', $setting->id)
            ->whereNull('dibatalkan_at')
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->get();

        if ($pendaftarans->isEmpty()) {
            return collect();
        }

        $siswaIds = $pendaftarans->pluck('siswa_id')->all();

        $kelasBySiswa = RiwayatKelas::with('kelas')
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->mapWithKeys(fn ($r) => [$r->siswa_id => $r->kelas->nama])
            ->all();

        // Bila periode sudah FINAL, baca langsung dari snapshot (R-SNBP-31)
        if ($setting->status === StatusSnbp::Final) {
            return $pendaftarans
                ->sortBy([
                    ['jurusan_id', 'asc'],
                    ['urutan_snapshot', 'asc'],
                ])
                ->values()
                ->map(function (SnbpPendaftaran $p) use ($kuotaByJurusan, $kelasBySiswa) {
                    $rata = (float) ($p->rata_snapshot ?? 0);
                    $poin = (float) ($p->poin_prestasi_snapshot ?? 0);
                    $skor = $p->skor_snapshot !== null ? (float) $p->skor_snapshot : round($rata + $poin, 4);

                    return [
                        'pendaftaran' => $p,
                        'siswa_id' => $p->siswa_id,
                        'jurusan_id' => $p->jurusan_id,
                        'nis' => $p->siswa->nis,
                        'nama' => $p->siswa->nama,
                        'kelas_nama' => $kelasBySiswa[$p->siswa_id] ?? '—',
                        'rata_rata_snbp' => $rata,
                        'poin_prestasi' => $poin,
                        'skor_akhir' => $skor,
                        'punya_prestasi' => (bool) $p->punya_prestasi,
                        'prestasi_nama' => $p->prestasi_nama,
                        'prestasi_tingkat' => $p->prestasi_tingkat,
                        'prestasi_keterangan' => $p->prestasi_keterangan,
                        'prestasi_bukti_url' => $p->prestasiBuktiUrl(),
                        'prestasi_status' => $p->prestasi_status,
                        'prestasi_catatan_admin' => $p->prestasi_catatan_admin,
                        'rank_jurusan' => $p->rank_snapshot,
                        'urutan' => (int) ($p->urutan_snapshot ?? 0),
                        'kuota' => (int) ($kuotaByJurusan[$p->jurusan_id] ?? 0),
                        'status' => $p->status_final ?? StatusEligible::Cadangan,
                        'status_berubah_at' => $p->status_berubah_at,
                        'is_final' => true,
                    ];
                });
        }

        // Periode berjalan: hitung dinamis dengan skor akhir (rata-rata + poin prestasi terverifikasi) & aturan imbang
        $rankingBySiswa = DB::table('ranking_snbp')
            ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        $prioritasByJurusan = SnbpMapelPrioritas::where('snbp_setting_id', $setting->id)
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('jurusan_id')
            ->map(fn ($items) => $items->pluck('mapel_id')->map(fn ($id) => (int) $id)->all())
            ->all();

        $semuaPriorityMapelIds = collect($prioritasByJurusan)->flatten()->unique()->values()->all();
        $nilaiMapelPrioritas = $this->ambilRataMapelPrioritas($siswaIds, $semuaPriorityMapelIds);

        $poinByPendaftaranId = [];
        foreach ($pendaftarans as $p) {
            $poinByPendaftaranId[$p->id] = ($p->punya_prestasi && $p->prestasi_status === StatusVerifikasiPrestasi::Disetujui)
                ? $setting->poinUntukTingkat($p->prestasi_tingkat)
                : 0.0;
        }

        $hasil = collect();

        foreach ($pendaftarans->groupBy('jurusan_id') as $jId => $grup) {
            $kuota = (int) ($kuotaByJurusan[$jId] ?? 0);
            $priorityMapelIds = $prioritasByJurusan[$jId] ?? [];

            $items = $grup->all();
            usort($items, function (SnbpPendaftaran $a, SnbpPendaftaran $b) use ($rankingBySiswa, $priorityMapelIds, $nilaiMapelPrioritas, $poinByPendaftaranId) {
                $ra = $rankingBySiswa[$a->siswa_id] ?? null;
                $rb = $rankingBySiswa[$b->siswa_id] ?? null;

                $rataA = (float) ($ra->rata_rata_snbp ?? 0);
                $rataB = (float) ($rb->rata_rata_snbp ?? 0);
                $skorA = round($rataA + ($poinByPendaftaranId[$a->id] ?? 0.0), 4);
                $skorB = round($rataB + ($poinByPendaftaranId[$b->id] ?? 0.0), 4);

                // (1) Skor Akhir (Rata-rata Sem 1–5 + Poin Prestasi Terverifikasi) DESC
                $cmp = $skorB <=> $skorA;
                if ($cmp !== 0) {
                    return $cmp;
                }

                // (2) Rata-rata SNBP murni DESC
                $cmp = $rataB <=> $rataA;
                if ($cmp !== 0) {
                    return $cmp;
                }

                // (3) Nilai rata-rata mapel prioritas admin DESC sesuai urutan
                foreach ($priorityMapelIds as $mapelId) {
                    $va = $nilaiMapelPrioritas[$a->siswa_id][$mapelId] ?? 0.0;
                    $vb = $nilaiMapelPrioritas[$b->siswa_id][$mapelId] ?? 0.0;
                    $cmp = $vb <=> $va;
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                // (4) Fallback: rata-rata semester 5 -> 4 -> 3 -> 2 -> 1 DESC
                foreach (['rata_sem5', 'rata_sem4', 'rata_sem3', 'rata_sem2', 'rata_sem1'] as $kol) {
                    $cmp = ((float) ($rb->{$kol} ?? 0)) <=> ((float) ($ra->{$kol} ?? 0));
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                // (5) NIS terkecil ASC (numerik bila keduanya digit, selain itu teks)
                $nisA = trim($a->siswa->nis);
                $nisB = trim($b->siswa->nis);
                if (ctype_digit($nisA) && ctype_digit($nisB)) {
                    return (int) $nisA <=> (int) $nisB;
                }

                return strcmp($nisA, $nisB);
            });

            foreach ($items as $idx => $p) {
                $urutan = $idx + 1;
                $rk = $rankingBySiswa[$p->siswa_id] ?? null;
                $rata = (float) ($rk->rata_rata_snbp ?? 0);
                $poin = (float) ($poinByPendaftaranId[$p->id] ?? 0.0);
                $skor = round($rata + $poin, 4);
                $status = ($kuota > 0 && $urutan <= $kuota)
                    ? StatusEligible::Eligible
                    : StatusEligible::Cadangan;

                $hasil->push([
                    'pendaftaran' => $p,
                    'siswa_id' => $p->siswa_id,
                    'jurusan_id' => $p->jurusan_id,
                    'nis' => $p->siswa->nis,
                    'nama' => $p->siswa->nama,
                    'kelas_nama' => $kelasBySiswa[$p->siswa_id] ?? '—',
                    'rata_rata_snbp' => $rata,
                    'poin_prestasi' => $poin,
                    'skor_akhir' => $skor,
                    'punya_prestasi' => (bool) $p->punya_prestasi,
                    'prestasi_nama' => $p->prestasi_nama,
                    'prestasi_tingkat' => $p->prestasi_tingkat,
                    'prestasi_keterangan' => $p->prestasi_keterangan,
                    'prestasi_bukti_url' => $p->prestasiBuktiUrl(),
                    'prestasi_status' => $p->prestasi_status,
                    'prestasi_catatan_admin' => $p->prestasi_catatan_admin,
                    'rank_jurusan' => $rk?->rank_jurusan !== null ? (int) $rk->rank_jurusan : null,
                    'urutan' => $urutan,
                    'kuota' => $kuota,
                    'status' => $status,
                    'status_berubah_at' => $p->status_berubah_at,
                    'is_final' => false,
                ]);
            }
        }

        return $hasil;
    }

    /**
     * Menyinkronkan kolom penanda tampilan status_terakhir & status_berubah_at (R-SNBP-25).
     */
    public function sinkronkanPenanda(SnbpSetting $setting): void
    {
        if ($setting->status === StatusSnbp::Final) {
            return;
        }

        $daftar = $this->daftarPerJurusan($setting);
        $now = now();

        foreach ($daftar as $row) {
            /** @var SnbpPendaftaran $p */
            $p = $row['pendaftaran'];
            /** @var StatusEligible $statusBaru */
            $statusBaru = $row['status'];

            if ($p->status_terakhir !== $statusBaru) {
                $p->forceFill([
                    'status_terakhir' => $statusBaru,
                    'status_berubah_at' => $now,
                ])->save();
            }
        }
    }

    /**
     * Ambil rata-rata semester 1–5 (tahun ajaran terbaru per semester) untuk mapel prioritas dalam 1 query.
     *
     * @return array<int, array<int, float>> [siswa_id][mapel_id] => rata_mapel
     */
    private function ambilRataMapelPrioritas(array $siswaIds, array $priorityMapelIds): array
    {
        if ($siswaIds === [] || $priorityMapelIds === []) {
            return [];
        }

        $siswaPlaceholders = implode(',', array_fill(0, count($siswaIds), '?'));
        $mapelPlaceholders = implode(',', array_fill(0, count($priorityMapelIds), '?'));

        $rows = DB::select(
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
                    WHERE n.siswa_id IN ({$siswaPlaceholders})
                      AND n.semester BETWEEN 1 AND 5
                    GROUP BY n.siswa_id, n.semester, n.tahun_ajaran_id, ta.tahun_mulai
                ) x
                WHERE rn = 1
            )
            SELECT n.siswa_id, n.mapel_id, ROUND(AVG(n.nilai), 4) AS rata_mapel
            FROM nilais n
            JOIN ta_terbaru t ON t.siswa_id = n.siswa_id
                             AND t.semester = n.semester
                             AND t.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE n.mapel_id IN ({$mapelPlaceholders})
            GROUP BY n.siswa_id, n.mapel_id
            SQL,
            array_merge($siswaIds, $priorityMapelIds)
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r->siswa_id][(int) $r->mapel_id] = (float) $r->rata_mapel;
        }

        return $map;
    }
}
