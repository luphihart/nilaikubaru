<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengaturanSekolahRequest;
use App\Models\PengaturanSekolah;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class PengaturanSekolahController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(): View
    {
        $pengaturan = PengaturanSekolah::ambil();

        return view('admin.pengaturan.index', compact('pengaturan'));
    }

    public function update(PengaturanSekolahRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanSekolah::ambil();
        $lama = $pengaturan->toArray();
        $data = $request->validated();

        $logoPath = $this->prosesGambar($request, 'logo', 'hapus_logo', $pengaturan->logo_path, 'logo');
        $kopLogoPath = $this->prosesGambar($request, 'kop_logo', 'hapus_kop_logo', $pengaturan->kop_logo_path, 'kop-logo');
        $kepsekTtdPath = $this->prosesGambar($request, 'kepsek_ttd', 'hapus_kepsek_ttd', $pengaturan->kepsek_ttd_path, 'ttd-kepsek');

        $bersih = fn (string $k): ?string => isset($data[$k]) && trim((string) $data[$k]) !== '' ? trim((string) $data[$k]) : null;

        $pengaturan->update([
            'nama_sekolah' => trim($data['nama_sekolah']),
            'npsn' => $bersih('npsn'),
            'alamat' => $bersih('alamat'),
            'kktp' => round((float) $data['kktp'], 2),
            'logo_path' => $logoPath,
            'kop_logo_path' => $kopLogoPath,
            'kop_baris1' => $bersih('kop_baris1'),
            'kop_baris2' => $bersih('kop_baris2'),
            'kop_baris3' => $bersih('kop_baris3'),
            'kop_baris4' => $bersih('kop_baris4'),
            'kop_alamat' => $bersih('kop_alamat'),
            'kop_telp' => $bersih('kop_telp'),
            'kop_email' => $bersih('kop_email'),
            'kop_web' => $bersih('kop_web'),
            'kop_sosmed' => $bersih('kop_sosmed'),
            'kota_ttd' => $bersih('kota_ttd'),
            'kepsek_nama' => $bersih('kepsek_nama'),
            'kepsek_nip' => $bersih('kepsek_nip'),
            'kepsek_ttd_path' => $kepsekTtdPath,
        ]);

        PengaturanSekolah::bersihkanCache();
        $this->audit->catat('update', $pengaturan, $lama, $pengaturan->fresh()->toArray());

        return redirect()->route('admin.pengaturan.index')
            ->with('sukses', 'Pengaturan identitas sekolah, kop transkrip, TTD kepala sekolah, dan KKTP berhasil disimpan.');
    }

    private function prosesGambar(
        PengaturanSekolahRequest $request,
        string $inputFile,
        string $inputHapus,
        ?string $pathLama,
        string $prefix,
    ): ?string {
        $path = $pathLama;

        if ($request->boolean($inputHapus) && $path) {
            $fullLama = public_path($path);
            if (File::exists($fullLama)) {
                File::delete($fullLama);
            }
            $path = null;
        }

        if ($request->hasFile($inputFile)) {
            if ($path) {
                $fullLama = public_path($path);
                if (File::exists($fullLama)) {
                    File::delete($fullLama);
                }
            }

            $dir = public_path('uploads/sekolah');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $ext = strtolower($request->file($inputFile)->getClientOriginalExtension() ?: 'png');
            $namaFile = $prefix.'-'.time().'.'.$ext;
            $request->file($inputFile)->move($dir, $namaFile);
            $path = 'uploads/sekolah/'.$namaFile;
        }

        return $path;
    }
}
