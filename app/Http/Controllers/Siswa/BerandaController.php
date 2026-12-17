<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\RankingSemester;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        $siswa = $request->user()->siswa()->with('jurusan')->first();
        $tahunAjaranAktif = TahunAjaran::aktif()->first();

        $kelasAktif = null;
        $rankingTerakhir = null;
        $selisihKelas = null;
        $selisihJurusan = null;
        $snbpDibuka = false;
        $snbpSetting = null;

        if ($siswa) {
            if ($tahunAjaranAktif) {
                $kelasAktif = $siswa->riwayatKelas()
                    ->with(['kelas', 'tahunAjaran'])
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->first();

                $snbpSetting = SnbpSetting::where('tahun_ajaran_id', $tahunAjaranAktif->id)->first();
                $snbpDibuka = $snbpSetting ? $snbpSetting->isTerbukaUntukSiswa() : false;
            }

            $rankings = RankingSemester::with(['kelas', 'tahunAjaran'])
                ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'ranking_semesters.tahun_ajaran_id')
                ->where('ranking_semesters.siswa_id', $siswa->id)
                ->orderByDesc('ranking_semesters.semester')
                ->orderByDesc('tahun_ajarans.tahun_mulai')
                ->orderByDesc('ranking_semesters.tahun_ajaran_id')
                ->select('ranking_semesters.*')
                ->get()
                ->unique('semester')
                ->values();

            $rankingTerakhir = $rankings->first();

            if ($rankingTerakhir && $rankingTerakhir->is_lengkap) {
                $sebelumnya = $rankings->firstWhere('semester', $rankingTerakhir->semester - 1);
                if ($sebelumnya && $sebelumnya->is_lengkap) {
                    if ($rankingTerakhir->rank_kelas !== null && $sebelumnya->rank_kelas !== null) {
                        $selisihKelas = $sebelumnya->rank_kelas - $rankingTerakhir->rank_kelas;
                    }
                    if ($rankingTerakhir->rank_jurusan !== null && $sebelumnya->rank_jurusan !== null) {
                        $selisihJurusan = $sebelumnya->rank_jurusan - $rankingTerakhir->rank_jurusan;
                    }
                }
            }
        }

        return view('siswa.beranda', compact(
            'siswa',
            'kelasAktif',
            'rankingTerakhir',
            'selisihKelas',
            'selisihJurusan',
            'snbpDibuka',
            'snbpSetting',
        ));
    }
}
