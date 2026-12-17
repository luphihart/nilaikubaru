<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusLaporanNilai;
use App\Http\Controllers\Controller;
use App\Models\LaporanNilai;
use App\Models\Nilai;
use App\Services\AuditLogService;
use App\Services\Nilai\NilaiManualService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanNilaiController extends Controller
{
    public function __construct(
        private readonly NilaiManualService $manualService,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->input('status', 'menunggu');
        if (! in_array($statusFilter, ['semua', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $statusFilter = 'menunggu';
        }

        $laporans = LaporanNilai::with(['siswa.jurusan', 'mapel', 'tahunAjaran', 'penangan'])
            ->when($statusFilter !== 'semua', fn ($q) => $q->where('status', $statusFilter))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $ringkasan = [
            'menunggu' => LaporanNilai::where('status', StatusLaporanNilai::Menunggu->value)->count(),
            'disetujui' => LaporanNilai::where('status', StatusLaporanNilai::Disetujui->value)->count(),
            'ditolak' => LaporanNilai::where('status', StatusLaporanNilai::Ditolak->value)->count(),
        ];

        return view('admin.laporan-nilai.index', compact(
            'laporans',
            'statusFilter',
            'ringkasan',
        ));
    }

    public function tangani(Request $request, LaporanNilai $laporan): RedirectResponse
    {
        if ($request->filled('nilai_koreksi')) {
            $request->merge([
                'nilai_koreksi' => str_replace(',', '.', trim((string) $request->input('nilai_koreksi'))),
            ]);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
            'terapkan_koreksi' => ['nullable', 'boolean'],
            'nilai_koreksi' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'status.required' => 'Pilih keputusan laporan.',
            'nilai_koreksi.numeric' => 'Nilai koreksi harus berupa angka 0–100.',
        ]);

        $statusBaru = StatusLaporanNilai::from($validated['status']);
        $catatan = trim((string) ($validated['catatan_admin'] ?? '')) ?: null;
        $pesanTambahan = '';

        // Opsional: langsung koreksi nilai eksisting di sistem bila admin memilih terapkan_koreksi
        if (
            $statusBaru === StatusLaporanNilai::Disetujui
            && $request->boolean('terapkan_koreksi')
            && isset($validated['nilai_koreksi'])
        ) {
            $nilaiTarget = Nilai::where('siswa_id', $laporan->siswa_id)
                ->where('semester', $laporan->semester)
                ->where('mapel_id', $laporan->mapel_id)
                ->when($laporan->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $laporan->tahun_ajaran_id))
                ->latest('tahun_ajaran_id')
                ->first();

            if (! $nilaiTarget) {
                return back()->with('error', 'Data nilai asli belum ditemukan di sistem (kemungkinan nilai memang belum diimpor). Silakan impor/input nilai terlebih dahulu, atau setujui tanpa koreksi otomatis.');
            }

            try {
                $alasanKoreksi = 'Koreksi dari laporan siswa'.($catatan ? ": {$catatan}" : '');
                $this->manualService->koreksiNilai($nilaiTarget, (float) $validated['nilai_koreksi'], $alasanKoreksi);
                $pesanTambahan = ' Nilai di sistem telah dikoreksi & peringkat dihitung ulang.';
            } catch (DomainException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $lama = [
            'status' => $laporan->status->value,
            'catatan_admin' => $laporan->catatan_admin,
        ];

        $laporan->update([
            'status' => $statusBaru,
            'catatan_admin' => $catatan,
            'ditangani_by' => Auth::id(),
            'ditangani_at' => now(),
        ]);

        $laporan->loadMissing(['siswa', 'mapel']);

        $this->audit->catat('tangani_laporan_nilai', $laporan, $lama, [
            'nama' => $laporan->siswa?->nama,
            'mapel' => $laporan->mapel?->nama,
            'semester' => $laporan->semester,
            'status' => $statusBaru->label(),
            'catatan' => $catatan,
        ]);

        return back()->with('sukses', "Laporan dari {$laporan->siswa?->nama} ditandai {$statusBaru->label()}.{$pesanTambahan}");
    }
}
