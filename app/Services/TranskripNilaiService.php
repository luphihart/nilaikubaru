<?php

namespace App\Services;

use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\PengaturanSekolah;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TranskripNilaiService
{
    /**
     * Bangun seluruh data transkrip nilai semester 1–6 untuk satu siswa.
     *
     * @return array<string, mixed>
     */
    public function siapkanData(Siswa $siswa): array
    {
        $siswa->loadMissing('jurusan');
        $pengaturan = PengaturanSekolah::ambil();

        // Ambil riwayat kelas siswa urut tahun_mulai ASC
        $riwayatList = RiwayatKelas::with(['kelas', 'tahunAjaran'])
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'riwayat_kelas.tahun_ajaran_id')
            ->where('riwayat_kelas.siswa_id', $siswa->id)
            ->orderBy('tahun_ajarans.tahun_mulai')
            ->orderBy('riwayat_kelas.id')
            ->select('riwayat_kelas.*')
            ->get();

        $riwayatTerakhir = $riwayatList->last();
        $tahunAjaranAktif = TahunAjaran::aktif()->first();
        $tahunAjaranLabel = $riwayatTerakhir?->tahunAjaran?->nama
            ?? $tahunAjaranAktif?->nama
            ?? sprintf('%d/%d', now()->year, now()->year + 1);

        // Ambil nilai terbaru per (semester, mapel) untuk semester 1..6 (kompatibel semua versi MySQL/MariaDB)
        $semuaNilaiSiswa = DB::table('nilais as n')
            ->join('tahun_ajarans as ta', 'ta.id', '=', 'n.tahun_ajaran_id')
            ->where('n.siswa_id', $siswa->id)
            ->whereBetween('n.semester', [1, 6])
            ->orderByDesc('ta.tahun_mulai')
            ->orderByDesc('n.tahun_ajaran_id')
            ->select(['n.semester', 'n.mapel_id', 'n.nilai', 'n.tahun_ajaran_id', 'ta.nama as ta_nama', 'ta.tahun_mulai'])
            ->get();

        $taTerbaruPerSem = []; // [sem => tahun_ajaran_id]
        $nilaiByMapel = [];    // [mapel_id][sem] => float
        $taDariNilai = [];     // [tingkat 10|11|12] => ['nama' => string, 'mulai' => int]
        foreach ($semuaNilaiSiswa as $row) {
            $sem = (int) $row->semester;
            $taId = (int) $row->tahun_ajaran_id;
            if (! isset($taTerbaruPerSem[$sem])) {
                $taTerbaruPerSem[$sem] = $taId;
            }
            if ($taTerbaruPerSem[$sem] !== $taId) {
                continue;
            }

            $mId = (int) $row->mapel_id;
            $nilaiByMapel[$mId][$sem] = (float) $row->nilai;

            $tingkat = $sem <= 2 ? 10 : ($sem <= 4 ? 11 : 12);
            if (! isset($taDariNilai[$tingkat])) {
                $taDariNilai[$tingkat] = [
                    'nama' => (string) $row->ta_nama,
                    'mulai' => (int) $row->tahun_mulai,
                ];
            }
        }

        // Tentukan 3 label Tahun Ajaran untuk kolom (Tingkat 10, 11, 12)
        $taPerTingkat = [];
        foreach ($riwayatList as $rk) {
            $t = (int) ($rk->kelas?->tingkat ?? 0);
            if (in_array($t, [10, 11, 12], true) && $rk->tahunAjaran) {
                $taPerTingkat[$t] = [
                    'nama' => $rk->tahunAjaran->nama,
                    'mulai' => (int) $rk->tahunAjaran->tahun_mulai,
                ];
            }
        }
        foreach ([10, 11, 12] as $t) {
            if (! isset($taPerTingkat[$t]) && isset($taDariNilai[$t])) {
                $taPerTingkat[$t] = $taDariNilai[$t];
            }
        }

        // Tentukan tahun dasar kelas X untuk melengkapi label TA yang belum ditempuh
        $tahunDasarX = null;
        if (isset($taPerTingkat[10])) {
            $tahunDasarX = $taPerTingkat[10]['mulai'];
        } elseif (isset($taPerTingkat[11])) {
            $tahunDasarX = $taPerTingkat[11]['mulai'] - 1;
        } elseif (isset($taPerTingkat[12])) {
            $tahunDasarX = $taPerTingkat[12]['mulai'] - 2;
        } elseif ($siswa->angkatan) {
            $tahunDasarX = (int) $siswa->angkatan;
        } else {
            $tahunDasarX = (int) ($tahunAjaranAktif?->tahun_mulai ?? now()->year);
        }

        $formatTaSpasi = function (string $nama): string {
            return preg_replace('/\s*\/\s*/', ' / ', trim($nama)) ?? $nama;
        };

        $taKolom = [
            1 => isset($taPerTingkat[10])
                ? $formatTaSpasi($taPerTingkat[10]['nama'])
                : sprintf('%d / %d', $tahunDasarX, $tahunDasarX + 1),
            2 => isset($taPerTingkat[11])
                ? $formatTaSpasi($taPerTingkat[11]['nama'])
                : sprintf('%d / %d', $tahunDasarX + 1, $tahunDasarX + 2),
            3 => isset($taPerTingkat[12])
                ? $formatTaSpasi($taPerTingkat[12]['nama'])
                : sprintf('%d / %d', $tahunDasarX + 2, $tahunDasarX + 3),
        ];

        // Kumpulkan urutan mapel dari kurikulum jurusan siswa (tingkat 10, 11, 12) + mapel yang ada nilainya
        $kurikulum = MapelKurikulum::with('mapel')
            ->where('jurusan_id', $siswa->jurusan_id)
            ->where('is_aktif', true)
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->get();

        $urutanMapel = []; // [mapel_id => ['mapel' => Mapel, 'order' => int]]
        $pos = 0;
        foreach ($kurikulum as $mk) {
            if ($mk->mapel && ! isset($urutanMapel[$mk->mapel_id])) {
                $urutanMapel[$mk->mapel_id] = ['mapel' => $mk->mapel, 'order' => $pos++];
            }
        }

        $mapelEkstraIds = array_diff(array_keys($nilaiByMapel), array_keys($urutanMapel));
        if ($mapelEkstraIds !== []) {
            foreach (Mapel::whereIn('id', $mapelEkstraIds)->orderBy('kode')->get() as $m) {
                $urutanMapel[$m->id] = ['mapel' => $m, 'order' => $pos++];
            }
        }

        // Hanya tampilkan mapel yang memiliki minimal 1 nilai (atau semua mapel kurikulum jika siswa belum punya nilai sama sekali)
        $punyaNilai = $nilaiByMapel !== [];
        $kelompokMap = [];

        foreach ($urutanMapel as $mId => $info) {
            $nilaiSem = $nilaiByMapel[$mId] ?? [];
            if ($punyaNilai && $nilaiSem === []) {
                continue;
            }

            /** @var Mapel $mapel */
            $mapel = $info['mapel'];
            $labelKelompok = $this->normalisasiKelompok($mapel->kelompok);

            $nilaiList = array_values($nilaiSem);
            $rata = $nilaiList !== [] ? (array_sum($nilaiList) / count($nilaiList)) : null;

            $kelompokMap[$labelKelompok][] = [
                'mapel' => $mapel->nama,
                'kode' => $mapel->kode,
                'order' => $info['order'],
                'sem' => [
                    1 => $nilaiSem[1] ?? null,
                    2 => $nilaiSem[2] ?? null,
                    3 => $nilaiSem[3] ?? null,
                    4 => $nilaiSem[4] ?? null,
                    5 => $nilaiSem[5] ?? null,
                    6 => $nilaiSem[6] ?? null,
                ],
                'rata' => $rata,
            ];
        }

        // Urutkan kelompok sesuai standar Kurikulum Merdeka SMK
        $prioritasKelompok = [
            'Mata Pelajaran Umum' => 1,
            'Mata Pelajaran Kejuruan' => 2,
            'Mata Pelajaran Pilihan' => 3,
            'Muatan Lokal' => 4,
        ];

        uksort($kelompokMap, function (string $a, string $b) use ($prioritasKelompok) {
            $pa = $prioritasKelompok[$a] ?? 50;
            $pb = $prioritasKelompok[$b] ?? 50;

            return $pa !== $pb ? $pa <=> $pb : strcmp($a, $b);
        });

        // Encode logo kop & TTD kepala sekolah ke Base64 agar 100% aman di DomPDF cPanel
        $kopLogoPath = $pengaturan->kop_logo_path ?: $pengaturan->logo_path;
        $kopLogoBase64 = $this->gambarKeBase64($kopLogoPath);
        $kepsekTtdBase64 = $this->gambarKeBase64($pengaturan->kepsek_ttd_path);

        return [
            'siswa' => $siswa,
            'pengaturan' => $pengaturan,
            'kelasTerakhir' => $riwayatTerakhir?->kelas,
            'tahunAjaranLabel' => $tahunAjaranLabel,
            'taKolom' => $taKolom,
            'kelompokMapel' => $kelompokMap,
            'kopLogoBase64' => $kopLogoBase64,
            'kepsekTtdBase64' => $kepsekTtdBase64,
            'tanggalCetak' => $this->formatTanggalIndonesia(now()),
        ];
    }

    public function unduhPdf(Siswa $siswa, bool $inline = false): Response
    {
        $data = $this->siapkanData($siswa);
        $html = view('pdf.transkrip-nilai', $data)->render();

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }

        $tempDir = storage_path('framework/cache/dompdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $options = new Options;
        $options->set('defaultFont', 'Helvetica');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', base_path());
        if (is_dir($fontDir) && is_writable($fontDir)) {
            $options->set('fontDir', $fontDir);
            $options->set('fontCache', $fontDir);
        }
        if (is_dir($tempDir) && is_writable($tempDir)) {
            $options->set('tempDir', $tempDir);
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        $output = $dompdf->output();
        $filename = Str::slug("transkrip_nilai_{$siswa->nis}_{$siswa->nama}", '_').'.pdf';
        $disposition = $inline ? 'inline' : 'attachment';

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }

    private function normalisasiKelompok(?string $kelompok): string
    {
        $raw = trim((string) $kelompok);
        if ($raw === '') {
            return 'Mata Pelajaran Umum';
        }

        $lower = strtolower($raw);

        return match (true) {
            in_array($lower, ['umum', 'a', 'kelompok a', 'normatif', 'adaptif', 'mata pelajaran umum'], true) => 'Mata Pelajaran Umum',
            in_array($lower, ['kejuruan', 'produktif', 'b', 'kelompok b', 'c', 'mata pelajaran kejuruan'], true) => 'Mata Pelajaran Kejuruan',
            in_array($lower, ['pilihan', 'mapel pilihan', 'mata pelajaran pilihan'], true) => 'Mata Pelajaran Pilihan',
            in_array($lower, ['mulok', 'muatan lokal'], true) => 'Muatan Lokal',
            default => $raw,
        };
    }

    private function gambarKeBase64(?string $relPath): ?string
    {
        if (! $relPath) {
            return null;
        }

        $full = public_path($relPath);
        if (! is_file($full) || ! is_readable($full)) {
            return null;
        }

        $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        $bytes = file_get_contents($full);
        if ($bytes === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function formatTanggalIndonesia(\DateTimeInterface $tanggal): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return sprintf('%d %s %d', (int) $tanggal->format('j'), $bulan[(int) $tanggal->format('n')], (int) $tanggal->format('Y'));
    }
}
