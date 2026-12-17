<?php

namespace App\Services;

use App\Enums\StatusSiswa;
use App\Enums\StatusVerifikasiPrestasi;
use App\Models\Jurusan;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpKuota;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class DashboardStatistikService
{
    /**
     * Menghitung statistik jurusan dan progres kuota SNBP untuk Tahun Ajaran aktif.
     *
     * @return array{
     *     tahun_ajaran: ?TahunAjaran,
     *     snbp_setting: ?SnbpSetting,
     *     snbp_tampil: bool,
     *     ringkasan: array{total_siswa_aktif: int, total_kelas_xii: int, total_belum_lengkap: int, total_kuota: int, total_pendaftar: int, total_menunggu_prestasi: int},
     *     per_jurusan: array<int, array{id: int, kode: string, nama: string, siswa_aktif: int, kelas_xii: int, lengkap_snbp: int, belum_lengkap_snbp: int, rata_jurusan: ?float, kuota: int, pendaftar: int, persen_kuota: int, menunggu_verifikasi: int}>
     * }
     */
    public function ambilStatistikJurusan(bool $hanyaJikaSnbpTerbuka = false): array
    {
        $taAktif = TahunAjaran::aktif()->first();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();

        $siswaAktifMap = Siswa::aktif()
            ->selectRaw('jurusan_id, COUNT(*) as total')
            ->groupBy('jurusan_id')
            ->pluck('total', 'jurusan_id')
            ->all();

        $kelasXiiMap = [];
        $rankingSnbpMap = [];
        $rataFallbackMap = [];
        $snbpSetting = null;
        $snbpTampil = false;
        $kuotaMap = [];
        $pendaftarMap = [];
        $menungguMap = [];

        if ($taAktif) {
            $kelasXiiMap = RiwayatKelas::where('riwayat_kelas.tahun_ajaran_id', $taAktif->id)
                ->join('kelas', 'kelas.id', '=', 'riwayat_kelas.kelas_id')
                ->join('siswas', 'siswas.id', '=', 'riwayat_kelas.siswa_id')
                ->where('kelas.tingkat', 12)
                ->where('siswas.status', StatusSiswa::Aktif->value)
                ->selectRaw('kelas.jurusan_id, COUNT(*) as total')
                ->groupBy('kelas.jurusan_id')
                ->pluck('total', 'jurusan_id')
                ->all();

            $rankingSnbpRows = RankingSnbp::where('tahun_ajaran_id', $taAktif->id)
                ->selectRaw('jurusan_id, SUM(CASE WHEN is_lengkap = 1 THEN 1 ELSE 0 END) as lengkap, ROUND(AVG(rata_rata_snbp), 2) as rata')
                ->groupBy('jurusan_id')
                ->get();

            foreach ($rankingSnbpRows as $r) {
                $rankingSnbpMap[(int) $r->jurusan_id] = [
                    'lengkap' => (int) $r->lengkap,
                    'rata' => $r->rata !== null ? (float) $r->rata : null,
                ];
            }

            $rataFallbackMap = DB::table('ranking_semesters')
                ->where('tahun_ajaran_id', $taAktif->id)
                ->whereNotNull('rata_rata')
                ->selectRaw('jurusan_id, ROUND(AVG(rata_rata), 2) as rata')
                ->groupBy('jurusan_id')
                ->pluck('rata', 'jurusan_id')
                ->all();

            $snbpSetting = SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->first();
            $snbpTampil = $snbpSetting !== null && (! $hanyaJikaSnbpTerbuka || $snbpSetting->isTerbukaUntukSiswa());

            if ($snbpTampil && $snbpSetting) {
                $kuotaMap = SnbpKuota::where('snbp_setting_id', $snbpSetting->id)
                    ->pluck('kuota', 'jurusan_id')
                    ->all();

                $pendaftarMap = SnbpPendaftaran::where('snbp_setting_id', $snbpSetting->id)
                    ->whereNull('dibatalkan_at')
                    ->selectRaw('jurusan_id, COUNT(*) as total')
                    ->groupBy('jurusan_id')
                    ->pluck('total', 'jurusan_id')
                    ->all();

                $menungguMap = SnbpPendaftaran::where('snbp_setting_id', $snbpSetting->id)
                    ->whereNull('dibatalkan_at')
                    ->where('punya_prestasi', true)
                    ->where('prestasi_status', StatusVerifikasiPrestasi::Menunggu->value)
                    ->selectRaw('jurusan_id, COUNT(*) as total')
                    ->groupBy('jurusan_id')
                    ->pluck('total', 'jurusan_id')
                    ->all();
            }
        }

        $perJurusan = [];
        $totSiswa = 0;
        $totXii = 0;
        $totBelumLengkap = 0;
        $totKuota = 0;
        $totPendaftar = 0;
        $totMenunggu = 0;

        foreach ($jurusans as $j) {
            $sAktif = (int) ($siswaAktifMap[$j->id] ?? 0);
            $kXii = (int) ($kelasXiiMap[$j->id] ?? 0);
            $lengkap = min($kXii, (int) ($rankingSnbpMap[$j->id]['lengkap'] ?? 0));
            $belumLengkap = max(0, $kXii - $lengkap);
            $rata = $rankingSnbpMap[$j->id]['rata'] ?? (isset($rataFallbackMap[$j->id]) ? (float) $rataFallbackMap[$j->id] : null);

            $kuota = $snbpTampil ? (int) ($kuotaMap[$j->id] ?? 0) : 0;
            $pendaftar = $snbpTampil ? (int) ($pendaftarMap[$j->id] ?? 0) : 0;
            $menunggu = $snbpTampil ? (int) ($menungguMap[$j->id] ?? 0) : 0;
            $persen = $kuota > 0 ? (int) min(100, round(($pendaftar / $kuota) * 100)) : 0;

            $totSiswa += $sAktif;
            $totXii += $kXii;
            $totBelumLengkap += $belumLengkap;
            $totKuota += $kuota;
            $totPendaftar += $pendaftar;
            $totMenunggu += $menunggu;

            $perJurusan[] = [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'siswa_aktif' => $sAktif,
                'kelas_xii' => $kXii,
                'lengkap_snbp' => $lengkap,
                'belum_lengkap_snbp' => $belumLengkap,
                'rata_jurusan' => $rata,
                'kuota' => $kuota,
                'pendaftar' => $pendaftar,
                'persen_kuota' => $persen,
                'menunggu_verifikasi' => $menunggu,
            ];
        }

        return [
            'tahun_ajaran' => $taAktif,
            'snbp_setting' => $snbpSetting,
            'snbp_tampil' => $snbpTampil,
            'ringkasan' => [
                'total_siswa_aktif' => $totSiswa,
                'total_kelas_xii' => $totXii,
                'total_belum_lengkap' => $totBelumLengkap,
                'total_kuota' => $totKuota,
                'total_pendaftar' => $totPendaftar,
                'total_menunggu_prestasi' => $totMenunggu,
            ],
            'per_jurusan' => $perJurusan,
        ];
    }
}
