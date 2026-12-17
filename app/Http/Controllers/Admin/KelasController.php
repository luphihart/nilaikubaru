<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportExcelTahunAjaranRequest;
use App\Http\Requests\Admin\KelasRequest;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Import\ImportKelasService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ImportKelasService $importService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();

        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $kelasList = Kelas::with(['jurusan', 'tahunAjaran', 'waliKelasUser'])
            ->withCount('riwayatKelas')
            ->when($taTerpilih, fn ($q) => $q->where('tahun_ajaran_id', $taTerpilih))
            ->when($request->integer('jurusan_id'), fn ($q, $id) => $q->where('jurusan_id', $id))
            ->when($request->integer('tingkat'), fn ($q, $t) => $q->where('tingkat', $t))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $waliKelasUsers = User::where('role', Role::WaliKelas)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.kelas.index', compact('kelasList', 'tahunAjarans', 'jurusans', 'taTerpilih', 'waliKelasUsers'));
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! empty($data['wali_kelas_user_id']) && empty($data['wali_kelas'])) {
            $data['wali_kelas'] = User::find($data['wali_kelas_user_id'])?->name;
        }

        $kelas = Kelas::create($data);
        $this->audit->catat('create', $kelas, null, $kelas->toArray());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])
            ->with('sukses', "Kelas {$kelas->nama} berhasil ditambahkan.");
    }

    public function update(KelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $lama = $kelas->toArray();
        $data = $request->validated();
        if (! empty($data['wali_kelas_user_id']) && empty($data['wali_kelas'])) {
            $data['wali_kelas'] = User::find($data['wali_kelas_user_id'])?->name;
        }

        $kelas->update($data);
        $this->audit->catat('update', $kelas, $lama, $kelas->fresh()->toArray());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])
            ->with('sukses', "Kelas {$kelas->nama} berhasil diperbarui.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if (
            $kelas->riwayatKelas()->exists()
            || $kelas->nilais()->exists()
            || $kelas->rankingSemesters()->exists()
            || $kelas->importBatches()->exists()
        ) {
            return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])
                ->with('error', "Kelas {$kelas->nama} sudah dipakai pada riwayat siswa, nilai, ranking, atau import sehingga tidak dapat dihapus.");
        }

        $lama = $kelas->toArray();
        $kelas->delete();
        $this->audit->catat('delete', Kelas::class, $lama, null, $lama['id']);

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $lama['tahun_ajaran_id']])
            ->with('sukses', "Kelas {$lama['nama']} berhasil dihapus.");
    }

    public function unduhTemplate(Request $request): StreamedResponse|RedirectResponse
    {
        $taId = $request->integer('tahun_ajaran_id') ?: TahunAjaran::aktif()->value('id');
        if (! $taId) {
            return redirect()->route('admin.kelas.index')->with('error', 'Buat tahun ajaran terlebih dahulu.');
        }

        try {
            $hasil = $this->importService->buatTemplate((int) $taId);
        } catch (DomainException $e) {
            return redirect()->route('admin.kelas.index')->with('error', $e->getMessage());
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
            return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
                ->with('error', $e->getMessage());
        } finally {
            Storage::delete($storedPath);
        }

        if (! $hasil['berhasil']) {
            return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
                ->with('import_kelas_errors', $hasil['errors']);
        }

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $data['tahun_ajaran_id']])
            ->with('sukses', "{$hasil['jumlah']} kelas berhasil diimpor.");
    }
}
