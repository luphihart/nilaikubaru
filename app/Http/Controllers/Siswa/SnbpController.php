<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\TingkatPrestasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\DaftarSnbpRequest;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\SnbpKuota;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use App\Services\Snbp\PendaftaranService;
use App\Services\Snbp\StatusEligibleService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SnbpController extends Controller
{
    public function __construct(
        private readonly PendaftaranService $pendaftaranService,
        private readonly StatusEligibleService $statusService,
    ) {}

    public function index(Request $request): View
    {
        $siswa = $request->user()->siswa()->with('jurusan')->firstOrFail();
        Gate::authorize('view', $siswa);

        $taAktif = TahunAjaran::aktif()->first();
        $setting = $taAktif
            ? SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->first()
            : null;

        $dibuka = $setting && $setting->isTerbukaUntukSiswa();

        $diKelasXii = false;
        $rankingSnbp = null;
        $kuotaJurusan = 0;
        $jumlahPendaftar = 0;
        $pendaftaran = null;
        $statusSaya = null;
        $daftarPendaftarPublik = collect();

        if ($dibuka) {
            $diKelasXii = RiwayatKelas::where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
                ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12))
                ->exists();

            if ($diKelasXii) {
                $rankingSnbp = RankingSnbp::where('siswa_id', $siswa->id)
                    ->where('tahun_ajaran_id', $setting->tahun_ajaran_id)
                    ->first();

                $kuotaJurusan = (int) (SnbpKuota::where('snbp_setting_id', $setting->id)
                    ->where('jurusan_id', $siswa->jurusan_id)
                    ->value('kuota') ?? 0);

                $daftarJurusan = $this->statusService->daftarPerJurusan($setting, $siswa->jurusan_id);
                $jumlahPendaftar = $daftarJurusan->count();

                $pendaftaran = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                    ->where('siswa_id', $siswa->id)
                    ->first();

                if ($pendaftaran && $pendaftaran->dibatalkan_at === null) {
                    $statusSaya = $daftarJurusan->firstWhere('siswa_id', $siswa->id);
                }

                if ($setting->tampilkan_pendaftar_siswa) {
                    $daftarPendaftarPublik = $daftarJurusan->map(fn (array $row) => [
                        'urutan' => $row['urutan'],
                        'nama' => $row['nama'],
                        'kelas_nama' => $row['kelas_nama'],
                        'status' => $row['status'],
                        'is_saya' => $row['siswa_id'] === $siswa->id,
                    ])->values();
                }
            }
        }

        $tingkatPrestasiList = TingkatPrestasi::cases();

        return view('siswa.snbp', compact(
            'siswa',
            'setting',
            'dibuka',
            'diKelasXii',
            'rankingSnbp',
            'kuotaJurusan',
            'jumlahPendaftar',
            'pendaftaran',
            'statusSaya',
            'daftarPendaftarPublik',
            'tingkatPrestasiList',
        ));
    }

    public function daftar(DaftarSnbpRequest $request): RedirectResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();
        $taAktif = TahunAjaran::aktif()->firstOrFail();
        $setting = SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->firstOrFail();

        try {
            $this->pendaftaranService->daftar(
                $siswa,
                $setting,
                [
                    'punya_prestasi' => $request->boolean('punya_prestasi'),
                    'prestasi_nama' => $request->validated('prestasi_nama'),
                    'prestasi_tingkat' => $request->validated('prestasi_tingkat'),
                    'prestasi_keterangan' => $request->validated('prestasi_keterangan'),
                ],
                $request->file('prestasi_bukti'),
            );
        } catch (DomainException $e) {
            return redirect()->route('siswa.snbp.index')->with('error', $e->getMessage());
        }

        $pesan = $request->boolean('punya_prestasi')
            ? 'Pendaftaran berhasil. Bukti prestasi Anda telah dikirim dan menunggu verifikasi admin.'
            : 'Pendaftaran berhasil.';

        return redirect()->route('siswa.snbp.index')->with('sukses', $pesan);
    }

    public function batalkan(Request $request): RedirectResponse
    {
        $siswa = $request->user()->siswa()->firstOrFail();
        $taAktif = TahunAjaran::aktif()->firstOrFail();
        $setting = SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->firstOrFail();

        try {
            $this->pendaftaranService->batalkan($siswa, $setting);
        } catch (DomainException $e) {
            return redirect()->route('siswa.snbp.index')->with('error', $e->getMessage());
        }

        return redirect()->route('siswa.snbp.index')->with('sukses', 'Pendaftaran telah dibatalkan.');
    }
}
