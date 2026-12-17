<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportNilaiRequest;
use App\Models\ImportBatch;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\Import\ImportNilaiService;
use App\Services\Import\TemplateNilaiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportNilaiController extends Controller
{
    public function __construct(
        private readonly TemplateNilaiService $templateService,
        private readonly ImportNilaiService $importService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $kelasList = Kelas::with('jurusan')
            ->orderBy('tahun_ajaran_id')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $riwayat = ImportBatch::with(['tahunAjaran', 'kelas', 'jurusan', 'user'])
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.import-nilai.index', compact(
            'tahunAjarans',
            'jurusans',
            'taTerpilih',
            'kelasList',
            'riwayat',
        ));
    }

    public function unduhTemplate(Request $request): StreamedResponse|RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'semester' => ['required', 'integer', 'between:1,5'],
            'cakupan' => ['required', 'in:kelas,jurusan,semua'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
        ]);

        try {
            $hasil = $this->templateService->buatTemplateNilai(
                (int) $data['tahun_ajaran_id'],
                (int) $data['semester'],
                $data['cakupan'],
                ! empty($data['kelas_id']) ? (int) $data['kelas_id'] : null,
                ! empty($data['jurusan_id']) ? (int) $data['jurusan_id'] : null,
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.import-nilai.index')->with('error', $e->getMessage());
        }

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xls($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function store(ImportNilaiRequest $request): RedirectResponse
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
                semester: (int) $data['semester'],
                cakupan: $data['cakupan'],
                kelasId: isset($data['kelas_id']) ? (int) $data['kelas_id'] : null,
                jurusanId: isset($data['jurusan_id']) ? (int) $data['jurusan_id'] : null,
                konfirmasiTimpa: $request->boolean('konfirmasi_timpa'),
            );
        } catch (DomainException $e) {
            Storage::delete($storedPath);

            return redirect()->route('admin.import-nilai.index')
                ->withInput()
                ->with('error', $e->getMessage());
        } finally {
            Storage::delete($storedPath);
        }

        if ($result->butuhKonfirmasi()) {
            return redirect()->route('admin.import-nilai.index')
                ->withInput()
                ->with('konfirmasi_timpa_info', [
                    'jumlah_siswa' => $result->jumlahSiswa,
                    'jumlah_mapel' => $result->jumlahMapel,
                    'jumlah_timpa' => $result->jumlahTimpa,
                ]);
        }

        if (! $result->berhasil()) {
            return redirect()->route('admin.import-nilai.index')
                ->withInput()
                ->with('import_errors', $result->errors)
                ->with('import_batch_id', $result->batch?->id);
        }

        return redirect()->route('admin.import-nilai.index')
            ->with('sukses', "Nilai {$result->jumlahSiswa} siswa × {$result->jumlahMapel} mapel berhasil disimpan.");
    }

    public function unduhLaporanError(ImportBatch $batch): StreamedResponse
    {
        $errors = $batch->detail_error ?? [];
        $filename = "laporan_error_import_{$batch->id}.csv";

        return response()->streamDownload(function () use ($errors) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Baris', 'Kolom', 'Alasan']);
            foreach ($errors as $err) {
                fputcsv($out, [
                    $err['baris'] ?? '-',
                    $err['kolom'] ?? '-',
                    $err['alasan'] ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
