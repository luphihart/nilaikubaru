<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\StatusLaporanNilai;
use App\Http\Controllers\Controller;
use App\Models\LaporanNilai;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LaporanNilaiController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function store(Request $request): RedirectResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();

        if ($request->filled('nilai_seharusnya')) {
            $request->merge([
                'nilai_seharusnya' => str_replace(',', '.', trim((string) $request->input('nilai_seharusnya'))),
            ]);
        }

        $validated = $request->validate([
            'semester' => ['required', 'integer', 'between:1,5'],
            'mapel_id' => ['required', 'integer', 'exists:mapels,id'],
            'nilai_seharusnya' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'keterangan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'semester.required' => 'Semester wajib dipilih.',
            'mapel_id.required' => 'Mata pelajaran wajib dipilih.',
            'nilai_seharusnya.numeric' => 'Nilai seharusnya harus berupa angka 0–100.',
            'keterangan.required' => 'Jelaskan ketidaksesuaian nilai secara singkat.',
            'keterangan.min' => 'Keterangan minimal 5 karakter.',
        ]);

        // Cegah duplikat laporan menunggu pada semester & mapel yang sama
        $sudahMenunggu = LaporanNilai::where('siswa_id', $siswa->id)
            ->where('semester', (int) $validated['semester'])
            ->where('mapel_id', (int) $validated['mapel_id'])
            ->where('status', StatusLaporanNilai::Menunggu->value)
            ->exists();

        if ($sudahMenunggu) {
            return back()->with('error', 'Anda masih memiliki laporan yang sedang ditinjau untuk mata pelajaran dan semester tersebut.');
        }

        // Ambil nilai sistem terbaru (bila sudah ada)
        $nilaiTerbaru = Nilai::where('siswa_id', $siswa->id)
            ->where('semester', (int) $validated['semester'])
            ->where('mapel_id', (int) $validated['mapel_id'])
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'nilais.tahun_ajaran_id')
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderByDesc('nilais.tahun_ajaran_id')
            ->select('nilais.*')
            ->first();

        $laporan = LaporanNilai::create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $nilaiTerbaru?->tahun_ajaran_id,
            'semester' => (int) $validated['semester'],
            'mapel_id' => (int) $validated['mapel_id'],
            'nilai_sistem' => $nilaiTerbaru?->nilai,
            'nilai_seharusnya' => isset($validated['nilai_seharusnya']) ? round((float) $validated['nilai_seharusnya'], 2) : null,
            'keterangan' => trim($validated['keterangan']),
            'status' => StatusLaporanNilai::Menunggu,
        ]);

        $namaMapel = Mapel::where('id', $laporan->mapel_id)->value('nama');
        $this->audit->catat('lapor_nilai', $laporan, null, [
            'nama' => $siswa->nama,
            'nis' => $siswa->nis,
            'semester' => $laporan->semester,
            'mapel' => $namaMapel,
            'nilai_seharusnya' => $laporan->nilai_seharusnya,
        ]);

        return back()->with('sukses', 'Laporan ketidaksesuaian nilai berhasil dikirim ke admin sekolah untuk diperiksa.');
    }
}
