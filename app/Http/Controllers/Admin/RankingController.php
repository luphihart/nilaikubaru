<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HitungUlangRankingRequest;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\RankingSemester;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use App\Services\Ranking\RankingExportService;
use App\Services\Ranking\RankingSemesterService;
use App\Services\Ranking\RankingSnbpService;
use App\Support\AkademikHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RankingController extends Controller
{
    public function __construct(
        private readonly RankingSemesterService $rankingService,
        private readonly RankingSnbpService $rankingSnbpService,
        private readonly RankingExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $semesterInput = (string) $request->input('semester', '1');
        $modeRekap = $semesterInput === 'rekap';

        if ($modeRekap) {
            $semester = 'rekap';
            $tingkat = 12;
        } else {
            $semester = in_array((int) $semesterInput, [1, 2, 3, 4, 5], true)
                ? (int) $semesterInput
                : 1;
            $tingkat = AkademikHelper::tingkatDariSemester($semester);
        }

        $jurusanId = $request->integer('jurusan_id') ?: ($jurusans->first()?->id ?? 0);

        $kelasList = Kelas::where('tahun_ajaran_id', $taTerpilih)
            ->where('jurusan_id', $jurusanId)
            ->where('tingkat', $tingkat)
            ->orderBy('nama')
            ->get();

        $kelasId = $request->integer('kelas_id') ?: null;
        if ($kelasId && ! $kelasList->contains('id', $kelasId)) {
            $kelasId = null;
        }

        $rankings = collect();
        $rekapRankings = collect();
        $kelasBySiswa = [];

        if ($modeRekap) {
            $riwayatQuery = RiwayatKelas::with('kelas')
                ->where('tahun_ajaran_id', $taTerpilih)
                ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12));

            if ($kelasId) {
                $riwayatQuery->where('kelas_id', $kelasId);
            } elseif ($jurusanId) {
                $riwayatQuery->whereHas('kelas', fn ($q) => $q->where('jurusan_id', $jurusanId));
            }

            $kelasBySiswa = $riwayatQuery->get()
                ->mapWithKeys(fn ($r) => [$r->siswa_id => $r->kelas->nama])
                ->all();

            $rekapRankings = RankingSnbp::with(['siswa', 'jurusan'])
                ->where('tahun_ajaran_id', $taTerpilih)
                ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
                ->when($kelasId, fn ($q) => $q->whereIn('siswa_id', array_keys($kelasBySiswa) ?: [-1]))
                ->orderByDesc('is_lengkap')
                ->orderBy('rank_jurusan')
                ->orderByDesc('rata_rata_snbp')
                ->get();
        } else {
            $rankings = RankingSemester::with(['siswa', 'kelas', 'jurusan'])
                ->where('tahun_ajaran_id', $taTerpilih)
                ->where('semester', $semester)
                ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                ->orderByDesc('is_lengkap')
                ->orderBy($kelasId ? 'rank_kelas' : 'rank_jurusan')
                ->orderByDesc('rata_rata')
                ->get();
        }

        return view('admin.ranking.index', compact(
            'tahunAjarans',
            'jurusans',
            'taTerpilih',
            'semester',
            'modeRekap',
            'jurusanId',
            'kelasList',
            'kelasId',
            'rankings',
            'rekapRankings',
            'kelasBySiswa',
        ));
    }

    public function hitungUlang(HitungUlangRankingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ((string) $data['semester'] === 'rekap') {
            $jumlah = $this->rankingSnbpService->hitungUlang((int) $data['tahun_ajaran_id']);

            return back()->with('sukses', "Rekap peringkat semester 1–5 berhasil dihitung ulang untuk {$jumlah} siswa kelas XII.");
        }

        $jumlah = $this->rankingService->hitungUlang((int) $data['tahun_ajaran_id'], (int) $data['semester']);

        return back()->with('sukses', "Peringkat semester {$data['semester']} berhasil dihitung ulang untuk {$jumlah} siswa.");
    }

    public function eksporExcel(Request $request): StreamedResponse
    {
        $taAktif = TahunAjaran::aktif()->first();
        $taId = $request->integer('tahun_ajaran_id') ?: $taAktif?->id;
        $semesterInput = (string) $request->input('semester', '1');

        if ($semesterInput === 'rekap') {
            $hasil = $this->exportService->buatExcelRekapSnbp(
                (int) $taId,
                $request->integer('jurusan_id') ?: null,
                $request->integer('kelas_id') ?: null,
            );
        } else {
            $semester = in_array((int) $semesterInput, [1, 2, 3, 4, 5], true) ? (int) $semesterInput : 1;
            $hasil = $this->exportService->buatExcel(
                (int) $taId,
                $semester,
                $request->integer('jurusan_id') ?: null,
                $request->integer('kelas_id') ?: null,
            );
        }

        return response()->streamDownload(function () use ($hasil) {
            (new Xlsx($hasil['spreadsheet']))->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
