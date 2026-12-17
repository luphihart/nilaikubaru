<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\RankingSemester;
use App\Models\RankingSnbp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PeringkatController extends Controller
{
    public function index(Request $request): View
    {
        $siswa = $request->user()->siswa()->with('jurusan')->firstOrFail();
        Gate::authorize('view', $siswa);

        $semuaRanking = RankingSemester::with(['kelas', 'tahunAjaran'])
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'ranking_semesters.tahun_ajaran_id')
            ->where('ranking_semesters.siswa_id', $siswa->id)
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderByDesc('ranking_semesters.tahun_ajaran_id')
            ->select('ranking_semesters.*')
            ->get()
            ->unique('semester')
            ->sortBy('semester')
            ->values();

        $rankingSnbp = RankingSnbp::with('tahunAjaran')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'ranking_snbp.tahun_ajaran_id')
            ->where('ranking_snbp.siswa_id', $siswa->id)
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderByDesc('ranking_snbp.tahun_ajaran_id')
            ->select('ranking_snbp.*')
            ->first();

        $modeRekap = $request->input('semester') === 'rekap' && $rankingSnbp !== null;

        $semesterTerpilih = $modeRekap
            ? null
            : (in_array($request->integer('semester'), [1, 2, 3, 4, 5], true)
                ? $request->integer('semester')
                : ($semuaRanking->last()?->semester ?? 1));

        $rankingAktif = $modeRekap ? null : $semuaRanking->firstWhere('semester', $semesterTerpilih);
        $rankingSebelumnya = $modeRekap ? null : $semuaRanking->firstWhere('semester', $semesterTerpilih - 1);

        $selisihKelas = null;
        $selisihJurusan = null;
        if ($rankingAktif?->is_lengkap && $rankingSebelumnya?->is_lengkap) {
            if ($rankingAktif->rank_kelas !== null && $rankingSebelumnya->rank_kelas !== null) {
                $selisihKelas = $rankingSebelumnya->rank_kelas - $rankingAktif->rank_kelas;
            }
            if ($rankingAktif->rank_jurusan !== null && $rankingSebelumnya->rank_jurusan !== null) {
                $selisihJurusan = $rankingSebelumnya->rank_jurusan - $rankingAktif->rank_jurusan;
            }
        }

        return view('siswa.peringkat', compact(
            'siswa',
            'semuaRanking',
            'rankingSnbp',
            'modeRekap',
            'semesterTerpilih',
            'rankingAktif',
            'selisihKelas',
            'selisihJurusan',
        ));
    }
}
