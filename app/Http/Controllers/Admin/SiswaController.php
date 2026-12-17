<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisKelamin;
use App\Enums\StatusSiswa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSiswaRequest;
use App\Http\Requests\Admin\SiswaRequest;
use App\Models\Jurusan;
use App\Models\Siswa;
use App\Services\Import\ImportSiswaService;
use App\Services\Master\SiswaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaController extends Controller
{
    public function __construct(
        private readonly SiswaService $service,
        private readonly ImportSiswaService $importService,
    ) {}

    public function index(Request $request): View
    {
        $jurusans = Jurusan::orderBy('kode')->get();
        $cari = trim((string) $request->input('cari', ''));

        $siswas = Siswa::with(['jurusan', 'user'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nis', 'like', "%{$cari}%")
                        ->orWhere('nisn', 'like', "%{$cari}%");
                });
            })
            ->when($request->integer('jurusan_id'), fn ($q, $id) => $q->where('jurusan_id', $id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('angkatan')
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('admin.siswa.index', [
            'siswas' => $siswas,
            'jurusans' => $jurusans,
            'statusList' => StatusSiswa::cases(),
            'jenisKelaminList' => JenisKelamin::cases(),
            'cari' => $cari,
        ]);
    }

    public function store(SiswaRequest $request): RedirectResponse
    {
        $siswa = $this->service->buat($request->validated());

        return redirect()->route('admin.siswa.index')
            ->with('sukses', "Siswa {$siswa->nama} berhasil ditambahkan. Akun login dibuat otomatis (username: {$siswa->nis}, password awal: siswa123).");
    }

    public function update(SiswaRequest $request, Siswa $siswa): RedirectResponse
    {
        $this->service->perbarui($siswa, $request->validated());

        return redirect()->route('admin.siswa.index')
            ->with('sukses', "Data siswa {$siswa->nama} berhasil diperbarui.");
    }

    public function resetPassword(Siswa $siswa): RedirectResponse
    {
        $this->service->resetPassword($siswa);

        return redirect()->route('admin.siswa.index')
            ->with('sukses', "Kata sandi siswa {$siswa->nama} telah direset ke siswa123.");
    }

    public function unduhTemplate(): StreamedResponse
    {
        $hasil = $this->importService->buatTemplate();

        return response()->streamDownload(function () use ($hasil) {
            (new Xls($hasil['spreadsheet']))->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function impor(ImportSiswaRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $storedPath = $file->store('imports');
        $fullPath = Storage::path($storedPath);

        try {
            $hasil = $this->importService->impor($fullPath, $file->getClientOriginalName());
        } finally {
            Storage::delete($storedPath);
        }

        if (! $hasil['berhasil']) {
            return redirect()->route('admin.siswa.index')
                ->with('import_siswa_errors', $hasil['errors']);
        }

        return redirect()->route('admin.siswa.index')
            ->with('sukses', "{$hasil['jumlah']} siswa berhasil diimpor ({$hasil['baru']} baru dengan akun otomatis siswa123, {$hasil['diperbarui']} diperbarui).");
    }
}
