<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusSiswa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportExcelTahunAjaranRequest;
use App\Http\Requests\Admin\NaikKelasRequest;
use App\Http\Requests\Admin\PenempatanMassalRequest;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Import\ImportRiwayatKelasService;
use App\Services\Master\RiwayatKelasService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiwayatKelasController extends Controller
{
    public function __construct(
        private readonly RiwayatKelasService $service,
        private readonly ImportRiwayatKelasService $importService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $kelasList = Kelas::with('jurusan')
            ->when($taTerpilih, fn ($q) => $q->where('tahun_ajaran_id', $taTerpilih))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $kelasId = $request->integer('kelas_id') ?: ($kelasList->first()?->id ?? 0);
        $kelasTerpilih = $kelasList->firstWhere('id', $kelasId);

        $anggotaKelas = collect();
        $calonSiswa = collect();
        $kelasAsalList = collect();

        if ($kelasTerpilih) {
            $anggotaKelas = RiwayatKelas::with('siswa')
                ->where('kelas_id', $kelasTerpilih->id)
                ->get()
                ->sortBy(fn ($r) => $r->siswa->nama)
                ->values();

            $sudahDitempatkanDiTaIni = RiwayatKelas::where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                ->pluck('siswa_id')
                ->all();

            $calonSiswa = Siswa::aktif()
                ->where('jurusan_id', $kelasTerpilih->jurusan_id)
                ->whereNotIn('id', $sudahDitempatkanDiTaIni)
                ->orderByDesc('angkatan')
                ->orderBy('nama')
                ->get();

            // Daftar kelas di tahun ajaran lain dengan jurusan sama untuk fitur "Naik kelas 1 klik"
            $kelasAsalList = Kelas::with('tahunAjaran')
                ->withCount('riwayatKelas')
                ->where('jurusan_id', $kelasTerpilih->jurusan_id)
                ->where('tahun_ajaran_id', '!=', $kelasTerpilih->tahun_ajaran_id)
                ->orderByDesc('tahun_ajaran_id')
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get();
        }

        $kelasXiiTaIni = Kelas::with('jurusan')
            ->withCount(['riwayatKelas as siswa_aktif_count' => fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('status', StatusSiswa::Aktif->value))])
            ->when($taTerpilih, fn ($q) => $q->where('tahun_ajaran_id', $taTerpilih))
            ->where('tingkat', 12)
            ->orderBy('nama')
            ->get();

        return view('admin.riwayat-kelas.index', compact(
            'tahunAjarans',
            'jurusans',
            'taTerpilih',
            'kelasList',
            'kelasTerpilih',
            'anggotaKelas',
            'calonSiswa',
            'kelasAsalList',
            'kelasXiiTaIni',
        ));
    }

    public function store(PenempatanMassalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $kelas = Kelas::findOrFail($data['kelas_id']);

        try {
            $jumlah = $this->service->tempatkanMassal($kelas->id, $data['siswa_ids']);
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'kelas_id' => $kelas->id,
            ])->with('error', $e->getMessage());
        }

        return redirect()->route('admin.riwayat-kelas.index', [
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'kelas_id' => $kelas->id,
        ])->with('sukses', "{$jumlah} siswa berhasil ditempatkan ke kelas {$kelas->nama}.");
    }

    public function naikDariKelas(NaikKelasRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $tujuan = Kelas::findOrFail($data['kelas_tujuan_id']);

        try {
            $jumlah = $this->service->naikDariKelasAsal((int) $data['kelas_asal_id'], $tujuan->id);
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', [
                'tahun_ajaran_id' => $tujuan->tahun_ajaran_id,
                'kelas_id' => $tujuan->id,
            ])->with('error', $e->getMessage());
        }

        return redirect()->route('admin.riwayat-kelas.index', [
            'tahun_ajaran_id' => $tujuan->tahun_ajaran_id,
            'kelas_id' => $tujuan->id,
        ])->with('sukses', "{$jumlah} siswa berhasil dinaikkan/ditempatkan ke kelas {$tujuan->nama}.");
    }

    public function unduhTemplate(Request $request): StreamedResponse|RedirectResponse
    {
        $taId = $request->integer('tahun_ajaran_id') ?: TahunAjaran::aktif()->value('id');
        if (! $taId) {
            return redirect()->route('admin.riwayat-kelas.index')->with('error', 'Buat tahun ajaran terlebih dahulu.');
        }

        try {
            $hasil = $this->importService->buatTemplate(
                (int) $taId,
                $request->integer('jurusan_id') ?: null,
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $taId])->with('error', $e->getMessage());
        }

        return response()->streamDownload(function () use ($hasil) {
            (new Xls($hasil['spreadsheet']))->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function impor(ImportExcelTahunAjaranRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $storedPath = $request->file('file')->store('imports');
        $fullPath = Storage::path($storedPath);

        try {
            $hasil = $this->importService->impor($fullPath, (int) $data['tahun_ajaran_id']);
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
                ->with('error', $e->getMessage());
        } finally {
            Storage::delete($storedPath);
        }

        if (! $hasil['berhasil']) {
            return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
                ->with('import_penempatan_errors', $hasil['errors']);
        }

        $pesan = "{$hasil['jumlah']} siswa berhasil ditempatkan ke kelas.";
        if ($hasil['dilewati'] > 0) {
            $pesan .= " ({$hasil['dilewati']} baris dilewati karena kolom kelas kosong atau sudah ditempatkan.)";
        }

        return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
            ->with('sukses', $pesan);
    }

    public function destroy(RiwayatKelas $riwayatKelas): RedirectResponse
    {
        $taId = $riwayatKelas->tahun_ajaran_id;
        $kelasId = $riwayatKelas->kelas_id;

        try {
            $this->service->hapusPenempatan($riwayatKelas);
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', [
                'tahun_ajaran_id' => $taId,
                'kelas_id' => $kelasId,
            ])->with('error', $e->getMessage());
        }

        return redirect()->route('admin.riwayat-kelas.index', [
            'tahun_ajaran_id' => $taId,
            'kelas_id' => $kelasId,
        ])->with('sukses', 'Siswa dikeluarkan dari penempatan kelas.');
    }

    public function luluskan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
        ]);

        $taId = (int) $validated['tahun_ajaran_id'];
        $kelasId = ! empty($validated['kelas_id']) ? (int) $validated['kelas_id'] : null;

        try {
            $jumlah = $this->service->luluskanKelasXii($taId, $kelasId);
        } catch (DomainException $e) {
            return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $taId])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.riwayat-kelas.index', ['tahun_ajaran_id' => $taId])
            ->with('sukses', "{$jumlah} siswa kelas XII berhasil diluluskan. Seluruh arsip nilai dan peringkat tetap tersimpan aman.");
    }
}
