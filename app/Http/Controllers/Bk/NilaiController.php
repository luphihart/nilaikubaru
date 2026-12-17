<?php

namespace App\Http\Controllers\Bk;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use App\Support\AkademikHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $semester = in_array($request->integer('semester'), [1, 2, 3, 4, 5], true)
            ? $request->integer('semester')
            : 1;
        $tingkat = AkademikHelper::tingkatDariSemester($semester);

        $kelasList = Kelas::with('jurusan')
            ->when($taTerpilih, fn ($q) => $q->where('tahun_ajaran_id', $taTerpilih))
            ->where('tingkat', $tingkat)
            ->orderBy('nama')
            ->get();

        $kelasId = $request->integer('kelas_id') ?: ($kelasList->first()?->id ?? 0);
        $kelasTerpilih = $kelasList->firstWhere('id', $kelasId);

        $mapelList = collect();
        $peserta = collect();
        $nilaiMatrix = [];

        if ($kelasTerpilih) {
            $mapelList = MapelKurikulum::with('mapel')
                ->where('jurusan_id', $kelasTerpilih->jurusan_id)
                ->where('tingkat', $kelasTerpilih->tingkat)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get();

            $peserta = RiwayatKelas::with('siswa')
                ->where('kelas_id', $kelasTerpilih->id)
                ->get()
                ->sortBy(fn ($r) => $r->siswa->nama)
                ->values();

            $siswaIds = $peserta->pluck('siswa_id')->all();
            if ($siswaIds !== []) {
                $nilais = Nilai::where('tahun_ajaran_id', $taTerpilih)
                    ->where('semester', $semester)
                    ->whereIn('siswa_id', $siswaIds)
                    ->get();

                foreach ($nilais as $n) {
                    $nilaiMatrix[$n->siswa_id][$n->mapel_id] = $n->nilai;
                }
            }
        }

        return view('bk.nilai', compact(
            'tahunAjarans',
            'taTerpilih',
            'semester',
            'kelasList',
            'kelasTerpilih',
            'mapelList',
            'peserta',
            'nilaiMatrix',
        ));
    }
}
