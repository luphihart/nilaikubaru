<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\PengaturanSekolah;
use App\Models\RiwayatKelas;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $kelasDiampu = Kelas::with(['jurusan', 'tahunAjaran'])
            ->where('wali_kelas_user_id', $request->user()->id)
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderBy('kelas.tingkat')
            ->orderBy('kelas.nama')
            ->select('kelas.*')
            ->get();

        $kelasIdDiminta = $request->integer('kelas_id');
        if ($kelasIdDiminta > 0 && ! $kelasDiampu->contains('id', $kelasIdDiminta)) {
            abort(403, 'Anda hanya dapat melihat nilai dari kelas yang Anda ampu.');
        }

        $kelasTerpilih = $kelasIdDiminta > 0
            ? $kelasDiampu->firstWhere('id', $kelasIdDiminta)
            : $kelasDiampu->first();

        $semesterTersedia = match ($kelasTerpilih?->tingkat) {
            10 => [1, 2],
            11 => [3, 4],
            12 => [5],
            default => [1, 2, 3, 4, 5],
        };

        $semesterDiminta = $request->integer('semester');
        $semester = in_array($semesterDiminta, $semesterTersedia, true)
            ? $semesterDiminta
            : $semesterTersedia[0];

        $mapelList = collect();
        $peserta = collect();
        $nilaiMatrix = [];
        $jumlahBawahKktp = 0;
        $kktp = (float) PengaturanSekolah::ambil()->kktp;

        if ($kelasTerpilih) {
            $mapelList = MapelKurikulum::with('mapel')
                ->where('jurusan_id', $kelasTerpilih->jurusan_id)
                ->where('tingkat', $kelasTerpilih->tingkat)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get();

            $peserta = RiwayatKelas::with('siswa')
                ->where('kelas_id', $kelasTerpilih->id)
                ->get()
                ->sortBy(fn ($r) => $r->siswa->nama)
                ->values();

            $siswaIds = $peserta->pluck('siswa_id')->all();
            if ($siswaIds !== []) {
                $nilais = Nilai::where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                    ->where('semester', $semester)
                    ->whereIn('siswa_id', $siswaIds)
                    ->get();

                foreach ($nilais as $n) {
                    $nilaiMatrix[$n->siswa_id][$n->mapel_id] = $n->nilai;
                    if ((float) $n->nilai < $kktp) {
                        $jumlahBawahKktp++;
                    }
                }
            }
        }

        return view('wali-kelas.nilai', compact(
            'kelasDiampu',
            'kelasTerpilih',
            'semesterTersedia',
            'semester',
            'mapelList',
            'peserta',
            'nilaiMatrix',
            'jumlahBawahKktp',
        ));
    }

    public function eksporLeger(Request $request): StreamedResponse
    {
        $kelasDiampu = Kelas::with(['jurusan', 'tahunAjaran'])
            ->where('wali_kelas_user_id', $request->user()->id)
            ->get();

        $kelasId = $request->integer('kelas_id') ?: ($kelasDiampu->first()?->id ?? 0);
        $kelasTerpilih = $kelasDiampu->firstWhere('id', $kelasId);

        if (! $kelasTerpilih) {
            abort(403, 'Anda hanya dapat mengekspor leger nilai dari kelas yang Anda ampu.');
        }

        $semesterTersedia = match ($kelasTerpilih->tingkat) {
            10 => [1, 2],
            11 => [3, 4],
            12 => [5],
            default => [1, 2, 3, 4, 5],
        };
        $semester = in_array($request->integer('semester'), $semesterTersedia, true)
            ? $request->integer('semester')
            : $semesterTersedia[0];

        $mapelList = MapelKurikulum::with('mapel')
            ->where('jurusan_id', $kelasTerpilih->jurusan_id)
            ->where('tingkat', $kelasTerpilih->tingkat)
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $peserta = RiwayatKelas::with('siswa')
            ->where('kelas_id', $kelasTerpilih->id)
            ->get()
            ->sortBy(fn ($r) => $r->siswa->nama)
            ->values();

        $siswaIds = $peserta->pluck('siswa_id')->all();
        $nilaiMatrix = [];
        if ($siswaIds !== []) {
            $nilais = Nilai::where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                ->where('semester', $semester)
                ->whereIn('siswa_id', $siswaIds)
                ->get();
            foreach ($nilais as $n) {
                $nilaiMatrix[$n->siswa_id][$n->mapel_id] = (float) $n->nilai;
            }
        }

        $kktp = (float) PengaturanSekolah::ambil()->kktp;
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(Str::limit("Leger {$kelasTerpilih->nama}", 30, ''));

        $headers = ['No', 'NIS', 'Nama Siswa'];
        foreach ($mapelList as $mk) {
            $headers[] = $mk->mapel->nama;
        }
        $headers[] = 'Rata-rata';
        $headers[] = 'Jml < KKTP';

        foreach ($headers as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($peserta as $idx => $r) {
            $baris = $idx + 2;
            $sheet->setCellValue("A{$baris}", $idx + 1);
            $sheet->setCellValueExplicit("B{$baris}", $r->siswa->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("C{$baris}", $r->siswa->nama);

            $sum = 0.0;
            $cnt = 0;
            $bawah = 0;
            foreach ($mapelList as $mIdx => $mk) {
                $col = Coordinate::stringFromColumnIndex(4 + $mIdx);
                $val = $nilaiMatrix[$r->siswa_id][$mk->mapel_id] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue("{$col}{$baris}", round($val, 2));
                    $sum += $val;
                    $cnt++;
                    if ($val < $kktp) {
                        $bawah++;
                    }
                } else {
                    $sheet->setCellValue("{$col}{$baris}", '-');
                }
            }

            $colRata = Coordinate::stringFromColumnIndex(4 + $mapelList->count());
            $colKktp = Coordinate::stringFromColumnIndex(5 + $mapelList->count());
            $sheet->setCellValue("{$colRata}{$baris}", $cnt > 0 ? round($sum / $cnt, 2) : '-');
            $sheet->setCellValue("{$colKktp}{$baris}", $bawah);
        }

        $sheet->freezePane('D2');
        $slug = Str::slug("leger_nilai_{$kelasTerpilih->nama}_sem{$semester}_{$kelasTerpilih->tahunAjaran->nama}", '_');

        $this->audit->catat('ekspor_excel', $kelasTerpilih, null, [
            'jenis' => "Leger nilai {$kelasTerpilih->nama} (Sem {$semester})",
            'nama_file' => "{$slug}.xlsx",
        ]);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, "{$slug}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
