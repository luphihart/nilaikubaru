<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\SnbpKuota;
use App\Models\SnbpSetting;
use App\Services\Snbp\StatusEligibleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EligibleController extends Controller
{
    public function __construct(private readonly StatusEligibleService $statusService) {}

    public function index(Request $request): View
    {
        $kelasXiiDiampu = Kelas::with(['jurusan', 'tahunAjaran'])
            ->where('wali_kelas_user_id', $request->user()->id)
            ->where('kelas.tingkat', 12)
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderBy('kelas.nama')
            ->select('kelas.*')
            ->get();

        $kelasIdDiminta = $request->integer('kelas_id');
        if ($kelasIdDiminta > 0 && ! $kelasXiiDiampu->contains('id', $kelasIdDiminta)) {
            abort(403, 'Anda hanya dapat melihat data SNBP dari kelas XII yang Anda ampu.');
        }

        $kelasTerpilih = $kelasIdDiminta > 0
            ? $kelasXiiDiampu->firstWhere('id', $kelasIdDiminta)
            : $kelasXiiDiampu->first();

        $setting = null;
        $dibuka = false;
        $kuotaJurusan = 0;
        $daftarKelas = collect();
        $totalSiswaKelas = 0;

        if ($kelasTerpilih) {
            $siswaIdsKelas = RiwayatKelas::where('kelas_id', $kelasTerpilih->id)->pluck('siswa_id')->all();
            $totalSiswaKelas = count($siswaIdsKelas);

            $setting = SnbpSetting::with('tahunAjaran')
                ->where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                ->first();

            $dibuka = $setting && $setting->isTerbukaUntukSiswa();

            if ($dibuka && $siswaIdsKelas !== []) {
                $kuotaJurusan = (int) (SnbpKuota::where('snbp_setting_id', $setting->id)
                    ->where('jurusan_id', $kelasTerpilih->jurusan_id)
                    ->value('kuota') ?? 0);

                $daftarJurusan = $this->statusService->daftarPerJurusan($setting, $kelasTerpilih->jurusan_id);
                $daftarKelas = $daftarJurusan
                    ->filter(fn (array $row) => in_array($row['siswa_id'], $siswaIdsKelas, true))
                    ->values();
            }
        }

        return view('wali-kelas.eligible', compact(
            'kelasXiiDiampu',
            'kelasTerpilih',
            'setting',
            'dibuka',
            'kuotaJurusan',
            'totalSiswaKelas',
            'daftarKelas',
        ));
    }
}
