<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportNilaiPklRequest;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KunciSemester;
use App\Models\NilaiPkl;
use App\Models\TahunAjaran;
use App\Services\Import\ImportNilaiPklService;
use App\Services\Import\TemplateNilaiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiPklController extends Controller
{
    public function __construct(
        private readonly TemplateNilaiService $templateService,
        private readonly ImportNilaiPklService $importService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $kelasXii = Kelas::with('jurusan')
            ->where('tingkat', 12)
            ->orderBy('tahun_ajaran_id')
            ->orderBy('nama')
            ->get();

        $kunciSem6 = $taTerpilih
            ? KunciSemester::where('tahun_ajaran_id', $taTerpilih)->where('semester', 6)->first()
            : null;

        $daftarPkl = NilaiPkl::with(['siswa.jurusan'])
            ->when($taTerpilih, fn ($q) => $q->where('tahun_ajaran_id', $taTerpilih))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.nilai-pkl.index', compact(
            'tahunAjarans',
            'jurusans',
            'taTerpilih',
            'kelasXii',
            'kunciSem6',
            'daftarPkl',
        ));
    }

    public function unduhTemplate(Request $request): StreamedResponse|RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'cakupan' => ['required', 'in:kelas,jurusan,semua'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
        ]);

        try {
            $hasil = $this->templateService->buatTemplatePkl(
                (int) $data['tahun_ajaran_id'],
                $data['cakupan'],
                ! empty($data['kelas_id']) ? (int) $data['kelas_id'] : null,
                ! empty($data['jurusan_id']) ? (int) $data['jurusan_id'] : null,
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.nilai-pkl.index')->with('error', $e->getMessage());
        }

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xls($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function store(ImportNilaiPklRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('file');
        $storedPath = $file->store('imports');
        $fullPath = Storage::path($storedPath);

        try {
            $result = $this->importService->impor(
                filePath: $fullPath,
                namaFileAsli: $file->getClientOriginalName(),
                tahunAjaranId: (int) $data['tahun_ajaran_id'],
                cakupan: $data['cakupan'],
                kelasId: isset($data['kelas_id']) ? (int) $data['kelas_id'] : null,
                jurusanId: isset($data['jurusan_id']) ? (int) $data['jurusan_id'] : null,
                konfirmasiTimpa: $request->boolean('konfirmasi_timpa'),
            );
        } catch (DomainException $e) {
            Storage::delete($storedPath);

            return redirect()->route('admin.nilai-pkl.index')->with('error', $e->getMessage());
        } finally {
            Storage::delete($storedPath);
        }

        if ($result->butuhKonfirmasi()) {
            return redirect()->route('admin.nilai-pkl.index')
                ->withInput()
                ->with('konfirmasi_timpa_info', [
                    'jumlah_siswa' => $result->jumlahSiswa,
                    'jumlah_timpa' => $result->jumlahTimpa,
                ]);
        }

        if (! $result->berhasil()) {
            return redirect()->route('admin.nilai-pkl.index')
                ->withInput()
                ->with('import_errors', $result->errors)
                ->with('import_batch_id', $result->batch?->id);
        }

        return redirect()->route('admin.nilai-pkl.index')
            ->with('sukses', "Nilai PKL {$result->jumlahSiswa} siswa berhasil disimpan.");
    }
}
