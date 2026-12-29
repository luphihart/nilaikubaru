<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusSiswa;
use App\Enums\StatusVerifikasiPrestasi;
use App\Enums\TingkatPrestasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AlasanWajibRequest;
use App\Http\Requests\Admin\GeserUrutanRequest;
use App\Http\Requests\Admin\SnbpBobotPrestasiRequest;
use App\Http\Requests\Admin\SnbpJadwalRequest;
use App\Http\Requests\Admin\SnbpKuotaRequest;
use App\Http\Requests\Admin\SnbpPrioritasRequest;
use App\Http\Requests\Admin\VerifikasiPrestasiRequest;
use App\Models\Jurusan;
use App\Models\Mapel;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpKuota;
use App\Models\SnbpMapelPrioritas;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use App\Services\Ranking\RankingSnbpService;
use App\Services\Snbp\EligibleExportService;
use App\Services\Snbp\FinalisasiService;
use App\Services\Snbp\PendaftaranService;
use App\Services\Snbp\SnbpPengaturanService;
use App\Services\Snbp\StatusEligibleService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SnbpController extends Controller
{
    public function __construct(
        private readonly SnbpPengaturanService $pengaturanService,
        private readonly RankingSnbpService $rankingSnbpService,
        private readonly StatusEligibleService $statusService,
        private readonly FinalisasiService $finalisasiService,
        private readonly EligibleExportService $exportService,
        private readonly PendaftaranService $pendaftaranService,
    ) {}

    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $taTerpilih = $request->integer('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $setting = $taTerpilih ? $this->pengaturanService->buatAtauAmbil($taTerpilih) : null;
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $jurusanTerpilih = $request->integer('jurusan_id') ?: ($jurusans->first()?->id ?? 0);

        $kuotaMap = [];
        $jumlahKelasXiiMap = [];
        $jumlahPendaftarMap = [];
        $prioritasList = collect();
        $mapelTersedia = collect();
        $daftarEligible = collect();
        $calonSiswaManual = collect();
        $jumlahMenungguVerifikasi = 0;

        if ($setting) {
            $kuotaMap = SnbpKuota::where('snbp_setting_id', $setting->id)
                ->pluck('kuota', 'jurusan_id')
                ->all();

            $jumlahKelasXiiMap = RiwayatKelas::where('riwayat_kelas.tahun_ajaran_id', $setting->tahun_ajaran_id)
                ->join('kelas', 'kelas.id', '=', 'riwayat_kelas.kelas_id')
                ->join('siswas', 'siswas.id', '=', 'riwayat_kelas.siswa_id')
                ->where('kelas.tingkat', 12)
                ->where('siswas.status', StatusSiswa::Aktif->value)
                ->selectRaw('kelas.jurusan_id, COUNT(*) as total')
                ->groupBy('kelas.jurusan_id')
                ->pluck('total', 'jurusan_id')
                ->all();

            $jumlahPendaftarMap = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                ->whereNull('dibatalkan_at')
                ->selectRaw('jurusan_id, COUNT(*) as total')
                ->groupBy('jurusan_id')
                ->pluck('total', 'jurusan_id')
                ->all();

            $jumlahMenungguVerifikasi = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                ->whereNull('dibatalkan_at')
                ->where('punya_prestasi', true)
                ->where('prestasi_status', StatusVerifikasiPrestasi::Menunggu->value)
                ->count();

            $prioritasList = SnbpMapelPrioritas::with('mapel')
                ->where('snbp_setting_id', $setting->id)
                ->where('jurusan_id', $jurusanTerpilih)
                ->orderBy('urutan')
                ->get();

            $terpakaiIds = $prioritasList->pluck('mapel_id')->all();
            $mapelTersedia = Mapel::aktif()
                ->whereNotIn('id', $terpakaiIds)
                ->orderBy('kode')
                ->get();

            $daftarEligible = $this->statusService->daftarPerJurusan($setting, $jurusanTerpilih);

            $terdaftarIds = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                ->whereNull('dibatalkan_at')
                ->where('jurusan_id', $jurusanTerpilih)
                ->pluck('siswa_id')
                ->all();

            $riwayatXii = RiwayatKelas::with(['siswa', 'kelas'])
                ->where('riwayat_kelas.tahun_ajaran_id', $setting->tahun_ajaran_id)
                ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12)->where('jurusan_id', $jurusanTerpilih))
                ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif->value))
                ->when($terdaftarIds !== [], fn ($q) => $q->whereNotIn('siswa_id', $terdaftarIds))
                ->get();

            $rankingMap = RankingSnbp::where('tahun_ajaran_id', $setting->tahun_ajaran_id)
                ->whereIn('siswa_id', $riwayatXii->pluck('siswa_id')->all())
                ->get()
                ->keyBy('siswa_id');

            $calonSiswaManual = $riwayatXii
                ->map(function (RiwayatKelas $r) use ($rankingMap) {
                    $rk = $rankingMap->get($r->siswa_id);

                    return [
                        'id' => $r->siswa_id,
                        'nis' => $r->siswa->nis,
                        'nama' => $r->siswa->nama,
                        'kelas' => $r->kelas->nama,
                        'rata_snbp' => $rk?->rata_rata_snbp !== null ? (float) $rk->rata_rata_snbp : null,
                        'is_lengkap' => (bool) ($rk?->is_lengkap ?? false),
                    ];
                })
                ->sortByDesc(fn ($x) => [$x['is_lengkap'] ? 1 : 0, $x['rata_snbp'] ?? -1])
                ->values();
        }

        $tingkatPrestasiList = TingkatPrestasi::cases();

        return view('admin.snbp.index', compact(
            'tahunAjarans',
            'taTerpilih',
            'setting',
            'jurusans',
            'jurusanTerpilih',
            'kuotaMap',
            'jumlahKelasXiiMap',
            'jumlahPendaftarMap',
            'jumlahMenungguVerifikasi',
            'prioritasList',
            'mapelTersedia',
            'daftarEligible',
            'calonSiswaManual',
            'tingkatPrestasiList',
        ));
    }

    public function simpanJadwal(SnbpJadwalRequest $request, SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->perbaruiJadwalDanCatatan($setting, $request->validated());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Jadwal dan catatan SNBP berhasil disimpan.');
    }

    public function toggleAktif(Request $request, SnbpSetting $setting): RedirectResponse
    {
        $aktifkan = $request->boolean('aktifkan');

        try {
            $this->pengaturanService->ubahAktif($setting, $aktifkan);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', $aktifkan ? 'Modul SNBP diaktifkan (visibilitas dibuka untuk siswa & BK).' : 'Modul SNBP dinonaktifkan (disembunyikan dari siswa & BK).');
    }

    public function togglePendaftarSiswa(Request $request, SnbpSetting $setting): RedirectResponse
    {
        $tampilkan = $request->boolean('tampilkan');
        $this->pengaturanService->ubahTampilkanPendaftarSiswa($setting, $tampilkan);

        return back()->with('sukses', $tampilkan
            ? 'Daftar pendaftar jurusan kini ditampilkan di halaman SNBP siswa (tanpa menampilkan nilai).'
            : 'Daftar pendaftar jurusan disembunyikan dari halaman SNBP siswa.');
    }

    public function bukaPeriode(SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->bukaPeriode($setting);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Periode pendaftaran SNBP berhasil dibuka.');
    }

    public function tutupPeriode(SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->tutupPeriode($setting);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Periode pendaftaran SNBP ditutup. Silakan periksa lalu finalisasi.');
    }

    public function bukaDariTutup(SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->bukaPeriodeDariTutup($setting);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Periode pendaftaran SNBP dibuka kembali.');
    }

    public function simpanKuota(SnbpKuotaRequest $request, SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->simpanKuota($setting, $request->validated('kuota'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Kuota SNBP per jurusan berhasil diperbarui.');
    }

    public function simpanBobotPrestasi(SnbpBobotPrestasiRequest $request, SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->pengaturanService->simpanBobotPrestasi($setting, $request->validated());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Poin prestasi per tingkat berhasil diperbarui.');
    }

    public function verifikasiPrestasi(VerifikasiPrestasiRequest $request, SnbpPendaftaran $pendaftaran): RedirectResponse
    {
        $status = StatusVerifikasiPrestasi::from($request->validated('status'));

        try {
            $this->pendaftaranService->verifikasiPrestasi($pendaftaran, $status, $request->validated('catatan'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $nama = $pendaftaran->siswa?->nama ?? 'siswa';
        $label = $status === StatusVerifikasiPrestasi::Disetujui ? 'disetujui' : 'ditolak';

        return back()->with('sukses', "Prestasi milik {$nama} berhasil {$label}.");
    }

    public function tambahPrioritas(SnbpPrioritasRequest $request, SnbpSetting $setting): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->pengaturanService->tambahMapelPrioritas($setting, (int) $data['jurusan_id'], (int) $data['mapel_id']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Mapel prioritas ditambahkan.');
    }

    public function geserPrioritas(GeserUrutanRequest $request, SnbpMapelPrioritas $prioritas): RedirectResponse
    {
        try {
            $this->pengaturanService->geserMapelPrioritas($prioritas, $request->validated('arah'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Urutan mapel prioritas diperbarui.');
    }

    public function hapusPrioritas(SnbpMapelPrioritas $prioritas): RedirectResponse
    {
        try {
            $this->pengaturanService->hapusMapelPrioritas($prioritas);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Mapel prioritas dihapus.');
    }

    public function hitungUlangRanking(SnbpSetting $setting): RedirectResponse
    {
        $jumlah = $this->rankingSnbpService->hitungUlang($setting->tahun_ajaran_id);
        $this->statusService->sinkronkanPenanda($setting);

        return back()->with('sukses', "Ranking SNBP dihitung ulang untuk {$jumlah} siswa kelas XII.");
    }

    public function finalisasi(SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->finalisasiService->finalisasi($setting);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Periode SNBP berhasil difinalisasi. Snapshot status resmi telah disimpan.');
    }

    public function bukaKembali(AlasanWajibRequest $request, SnbpSetting $setting): RedirectResponse
    {
        try {
            $this->finalisasiService->bukaKembali($setting, $request->validated('alasan'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Finalisasi SNBP berhasil dibatalkan. Status kembali ke Ditutup dan tercatat di audit log.');
    }

    public function batalkanPendaftaran(Request $request, SnbpPendaftaran $pendaftaran): RedirectResponse
    {
        $alasan = trim((string) $request->input('alasan', '')) ?: null;

        try {
            $this->pendaftaranService->batalkanOlehAdmin($pendaftaran, $alasan);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $nama = $pendaftaran->siswa?->nama ?? 'siswa';

        return back()->with('sukses', "Pendaftaran eligible SNBP untuk {$nama} berhasil dibatalkan.");
    }

    public function tambahManual(Request $request, SnbpSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswas,id'],
            'punya_prestasi' => ['nullable', 'boolean'],
            'prestasi_nama' => ['nullable', 'required_if:punya_prestasi,1', 'string', 'max:200'],
            'prestasi_tingkat' => ['nullable', 'required_if:punya_prestasi,1', 'in:kota,provinsi,nasional,internasional'],
            'prestasi_keterangan' => ['nullable', 'string', 'max:300'],
            'prestasi_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'langsung_setujui' => ['nullable', 'boolean'],
        ], [
            'siswa_id.required' => 'Pilih siswa yang ingin didaftarkan.',
            'prestasi_nama.required_if' => 'Nama prestasi wajib diisi bila siswa memiliki prestasi.',
            'prestasi_tingkat.required_if' => 'Tingkat prestasi wajib dipilih.',
            'prestasi_bukti.mimes' => 'Bukti prestasi harus berformat JPG, PNG, atau PDF.',
            'prestasi_bukti.max' => 'Ukuran bukti prestasi maksimal 2 MB.',
        ]);

        $siswa = Siswa::findOrFail($validated['siswa_id']);

        try {
            $this->pendaftaranService->daftarkanOlehAdmin(
                $siswa,
                $setting,
                [
                    'punya_prestasi' => $request->boolean('punya_prestasi'),
                    'prestasi_nama' => $validated['prestasi_nama'] ?? null,
                    'prestasi_tingkat' => $validated['prestasi_tingkat'] ?? null,
                    'prestasi_keterangan' => $validated['prestasi_keterangan'] ?? null,
                    'langsung_setujui' => $request->boolean('langsung_setujui', true),
                ],
                $request->file('prestasi_bukti'),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', "{$siswa->nama} berhasil ditambahkan ke daftar pendaftar SNBP.");
    }

    public function eksporExcel(Request $request, SnbpSetting $setting): StreamedResponse
    {
        $jurusanId = $request->integer('jurusan_id') ?: null;
        $hasil = $this->exportService->buatExcel($setting, $jurusanId);

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xlsx($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function eksporPdss(Request $request, SnbpSetting $setting): StreamedResponse
    {
        $jurusanId = $request->integer('jurusan_id') ?: null;
        $hasil = $this->exportService->buatExcelPdss($setting, $jurusanId);

        return response()->streamDownload(function () use ($hasil) {
            $writer = new Xlsx($hasil['spreadsheet']);
            $writer->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
