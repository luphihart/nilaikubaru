<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\LaporanNilai;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\NilaiPkl;
use App\Models\RankingSemester;
use App\Models\Siswa;
use App\Support\AkademikHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function index(Request $request): View
    {
        $siswa = $request->user()->siswa()->with('jurusan')->firstOrFail();
        Gate::authorize('view', $siswa);

        $tab = (string) $request->input('tab', '1');
        if (! in_array($tab, ['1', '2', '3', '4', '5', 'pkl'], true)) {
            $tab = '1';
        }

        // Semester mana saja yang sudah punya nilai
        $semesterTersedia = Nilai::where('siswa_id', $siswa->id)
            ->distinct()
            ->pluck('semester')
            ->all();

        $nilaiPkl = null;
        $daftarNilai = collect();
        $ranking = null;
        $mapelLapor = collect();

        if ($tab === 'pkl') {
            $nilaiPkl = NilaiPkl::with('tahunAjaran')
                ->where('siswa_id', $siswa->id)
                ->latest('tahun_ajaran_id')
                ->first();
        } else {
            $semester = (int) $tab;
            $tingkat = AkademikHelper::tingkatDariSemester($semester);

            $mapelKurikulum = MapelKurikulum::with('mapel')
                ->where('jurusan_id', $siswa->jurusan_id)
                ->where('tingkat', $tingkat)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get();

            $mapelLapor = $mapelKurikulum->pluck('mapel')->filter()->values();

            // Ambil tahun ajaran terbaru untuk semester ini (menangani tinggal kelas, R-AKD-08)
            $taTerbaruId = Nilai::where('siswa_id', $siswa->id)
                ->where('semester', $semester)
                ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'nilais.tahun_ajaran_id')
                ->orderByDesc('tahun_ajarans.tahun_mulai')
                ->orderByDesc('nilais.tahun_ajaran_id')
                ->value('nilais.tahun_ajaran_id');

            if ($taTerbaruId) {
                $urutanMapel = $mapelKurikulum->pluck('urutan', 'mapel_id')->all();

                $daftarNilai = Nilai::with('mapel')
                    ->where('siswa_id', $siswa->id)
                    ->where('semester', $semester)
                    ->where('tahun_ajaran_id', $taTerbaruId)
                    ->get()
                    ->sortBy(fn ($n) => $urutanMapel[$n->mapel_id] ?? 9999)
                    ->values();

                // Gabungkan mapel yang sudah ada nilainya bila ada mapel di luar kurikulum aktif
                $mapelLapor = $daftarNilai->pluck('mapel')->merge($mapelLapor)->filter()->unique('id')->values();

                $ranking = RankingSemester::where('siswa_id', $siswa->id)
                    ->where('semester', $semester)
                    ->where('tahun_ajaran_id', $taTerbaruId)
                    ->first();
            }
        }

        $riwayatLaporan = LaporanNilai::with('mapel')
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('siswa.nilai', compact(
            'siswa',
            'tab',
            'semesterTersedia',
            'daftarNilai',
            'ranking',
            'nilaiPkl',
            'mapelLapor',
            'riwayatLaporan',
        ));
    }

    /**
     * Endpoint untuk verifikasi eksplisit Policy lintas siswa (R-ACL-05).
     */
    public function show(Siswa $siswa): View
    {
        Gate::authorize('view', $siswa);

        return $this->index(request());
    }
}
