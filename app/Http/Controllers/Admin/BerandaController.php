<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KunciSemester;
use App\Models\Mapel;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use App\Services\DashboardStatistikService;
use App\Support\AkademikHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __construct(private readonly DashboardStatistikService $statistikService) {}

    public function index(): View
    {
        $tahunAjaranAktif = TahunAjaran::aktif()->first();

        $ringkasan = [
            'jurusan' => Jurusan::aktif()->count(),
            'kelas' => $tahunAjaranAktif ? Kelas::where('tahun_ajaran_id', $tahunAjaranAktif->id)->count() : 0,
            'siswa' => Siswa::aktif()->count(),
            'siswa_ditempatkan' => $tahunAjaranAktif ? RiwayatKelas::where('tahun_ajaran_id', $tahunAjaranAktif->id)->count() : 0,
            'mapel' => Mapel::aktif()->count(),
        ];

        $snbpSetting = $tahunAjaranAktif
            ? SnbpSetting::where('tahun_ajaran_id', $tahunAjaranAktif->id)->first()
            : null;

        $pendaftarSnbp = $snbpSetting
            ? SnbpPendaftaran::where('snbp_setting_id', $snbpSetting->id)->whereNull('dibatalkan_at')->count()
            : 0;

        $progresNilai = [];
        if ($tahunAjaranAktif) {
            $kelasPerTingkat = Kelas::where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->selectRaw('tingkat, COUNT(*) as jumlah')
                ->groupBy('tingkat')
                ->pluck('jumlah', 'tingkat');

            $kelasTerisiPerSemester = DB::table('nilais')
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->whereNotNull('kelas_id')
                ->whereBetween('semester', [1, 5])
                ->selectRaw('semester, COUNT(DISTINCT kelas_id) as jumlah')
                ->groupBy('semester')
                ->pluck('jumlah', 'semester');

            $kunciPerSemester = KunciSemester::where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->pluck('is_terkunci', 'semester');

            for ($s = 1; $s <= 5; $s++) {
                $tingkat = AkademikHelper::tingkatDariSemester($s);
                $totalKelas = (int) ($kelasPerTingkat[$tingkat] ?? 0);
                $kelasTerisi = min($totalKelas, (int) ($kelasTerisiPerSemester[$s] ?? 0));
                $persen = $totalKelas > 0 ? (int) round(($kelasTerisi / $totalKelas) * 100) : 0;

                $progresNilai[] = [
                    'semester' => $s,
                    'label_tingkat' => match ($tingkat) {
                        10 => 'Kelas X',
                        11 => 'Kelas XI',
                        12 => 'Kelas XII',
                        default => "Tingkat {$tingkat}",
                    },
                    'total_kelas' => $totalKelas,
                    'kelas_terisi' => $kelasTerisi,
                    'persen' => $persen,
                    'terkunci' => (bool) ($kunciPerSemester[$s] ?? false),
                ];
            }
        }

        $statistikJurusan = $this->statistikService->ambilStatistikJurusan(false);

        $aktivitasTerbaru = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.beranda', compact(
            'tahunAjaranAktif',
            'ringkasan',
            'snbpSetting',
            'pendaftarSnbp',
            'progresNilai',
            'statistikJurusan',
            'aktivitasTerbaru',
        ));
    }
}
