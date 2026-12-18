<?php

namespace App\Http\Controllers\Bk;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\SnbpKuota;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use App\Services\Snbp\EligibleExportService;
use App\Services\Snbp\StatusEligibleService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EligibleController extends Controller
{
    public function __construct(
        private readonly StatusEligibleService $statusService,
        private readonly EligibleExportService $exportService,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $setting = $taTerpilih
            ? SnbpSetting::with('tahunAjaran')->where('tahun_ajaran_id', $taTerpilih)->first()
            : null;

        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $jurusanTerpilih = $request->integer('jurusan_id') ?: ($jurusans->first()?->id ?? 0);

        // R-SNBP-11: saat modul belum dibuka (nonaktif / draft), BK tidak melihat data pendaftaran
        $dibuka = $setting && $setting->isTerbukaUntukSiswa();
        $daftarEligible = collect();
        $kuota = 0;

        if ($dibuka) {
            $daftarEligible = $this->statusService->daftarPerJurusan($setting, $jurusanTerpilih);
            $kuota = (int) (SnbpKuota::where('snbp_setting_id', $setting->id)
                ->where('jurusan_id', $jurusanTerpilih)
                ->value('kuota') ?? 0);
        }

        return view('bk.eligible', compact(
            'tahunAjarans',
            'taTerpilih',
            'setting',
            'dibuka',
            'jurusans',
            'jurusanTerpilih',
            'daftarEligible',
            'kuota',
        ));
    }

    public function eksporExcel(Request $request): StreamedResponse
    {
        $taAktif = TahunAjaran::aktif()->first();
        $taId = $request->integer('tahun_ajaran_id') ?: $taAktif?->id;
        $setting = SnbpSetting::where('tahun_ajaran_id', $taId)->firstOrFail();

        if (! $setting->isTerbukaUntukSiswa()) {
            abort(403, 'Modul SNBP belum dibuka.');
        }

        $jurusanId = $request->integer('jurusan_id') ?: null;
        $hasil = $this->exportService->buatExcel($setting, $jurusanId);

        $this->audit->catat('ekspor_excel', $setting, null, [
            'jenis' => 'Daftar eligible SNBP',
            'nama_file' => $hasil['filename'],
        ]);

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xlsx($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function eksporPdss(Request $request): StreamedResponse
    {
        $taAktif = TahunAjaran::aktif()->first();
        $taId = $request->integer('tahun_ajaran_id') ?: $taAktif?->id;
        $setting = SnbpSetting::where('tahun_ajaran_id', $taId)->firstOrFail();

        if (! $setting->isTerbukaUntukSiswa()) {
            abort(403, 'Modul SNBP belum dibuka.');
        }

        $jurusanId = $request->integer('jurusan_id') ?: null;
        $hasil = $this->exportService->buatExcelPdss($setting, $jurusanId);

        $this->audit->catat('ekspor_excel', $setting, null, [
            'jenis' => 'Format PDSS SNBP',
            'nama_file' => $hasil['filename'],
        ]);

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xlsx($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
