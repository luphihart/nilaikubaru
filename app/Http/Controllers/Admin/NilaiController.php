<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BukaKunciSemesterRequest;
use App\Http\Requests\Admin\KoreksiNilaiRequest;
use App\Http\Requests\Admin\KunciSemesterRequest;
use App\Http\Requests\Admin\NilaiPindahanRequest;
use App\Models\Kelas;
use App\Models\KunciSemester;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Nilai\KunciSemesterService;
use App\Services\Nilai\NilaiManualService;
use App\Support\AkademikHelper;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function __construct(
        private readonly KunciSemesterService $kunciService,
        private readonly NilaiManualService $manualService,
    ) {}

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

        $kunciSemester = $taTerpilih
            ? KunciSemester::with(['pengunci', 'pembuka'])
                ->where('tahun_ajaran_id', $taTerpilih)
                ->where('semester', $semester)
                ->first()
            : null;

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
                    $nilaiMatrix[$n->siswa_id][$n->mapel_id] = $n;
                }
            }
        }

        return view('admin.nilai.index', compact(
            'tahunAjarans',
            'taTerpilih',
            'semester',
            'kelasList',
            'kelasTerpilih',
            'kunciSemester',
            'mapelList',
            'peserta',
            'nilaiMatrix',
        ));
    }

    public function koreksi(KoreksiNilaiRequest $request, Nilai $nilai): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->manualService->koreksiNilai($nilai, $data['nilai'], $data['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Nilai berhasil dikoreksi dan dicatat di audit log.');
    }

    public function kunci(KunciSemesterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->kunciService->kunci((int) $data['tahun_ajaran_id'], (int) $data['semester']);

        return back()->with('sukses', "Nilai semester {$data['semester']} berhasil dikunci.");
    }

    public function bukaKunci(BukaKunciSemesterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->kunciService->bukaKunci((int) $data['tahun_ajaran_id'], (int) $data['semester'], $data['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', "Kunci nilai semester {$data['semester']} dibuka kembali.");
    }

    public function pindahan(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $siswas = Siswa::aktif()->with('jurusan')->orderBy('nama')->get();

        $siswaId = $request->integer('siswa_id');
        $taId = $request->integer('tahun_ajaran_id') ?: ($tahunAjarans->first()?->id ?? 0);
        $semester = in_array($request->integer('semester'), [1, 2, 3, 4, 5], true) ? $request->integer('semester') : 1;

        $siswaTerpilih = $siswaId ? $siswas->firstWhere('id', $siswaId) : null;
        $mapelList = collect();
        $nilaiEksisting = [];

        if ($siswaTerpilih) {
            $tingkat = AkademikHelper::tingkatDariSemester($semester);
            $mapelList = MapelKurikulum::with('mapel')
                ->where('jurusan_id', $siswaTerpilih->jurusan_id)
                ->where('tingkat', $tingkat)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get();

            $nilaiEksisting = Nilai::where('siswa_id', $siswaTerpilih->id)
                ->where('tahun_ajaran_id', $taId)
                ->where('semester', $semester)
                ->pluck('nilai', 'mapel_id')
                ->all();
        }

        return view('admin.nilai.pindahan', compact(
            'tahunAjarans',
            'siswas',
            'siswaTerpilih',
            'taId',
            'semester',
            'mapelList',
            'nilaiEksisting',
        ));
    }

    public function simpanPindahan(NilaiPindahanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $jumlah = $this->manualService->simpanNilaiPindahan(
                (int) $data['siswa_id'],
                (int) $data['tahun_ajaran_id'],
                (int) $data['semester'],
                $data['nilai'],
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.nilai.pindahan', [
            'siswa_id' => $data['siswa_id'],
            'tahun_ajaran_id' => $data['tahun_ajaran_id'],
            'semester' => $data['semester'],
        ])->with('sukses', "{$jumlah} nilai siswa pindahan berhasil disimpan.");
    }
}
