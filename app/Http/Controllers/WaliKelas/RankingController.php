<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\RankingSemester;
use App\Models\RankingSnbp;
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

class RankingController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $kelasDiampu = $this->kelasDiampu($request);
        $kelasTerpilih = $this->resolveKelas($request, $kelasDiampu);

        $semesterTersedia = match ($kelasTerpilih?->tingkat) {
            10 => [1, 2],
            11 => [3, 4],
            12 => [5],
            default => [1, 2, 3, 4, 5],
        };

        $bisaRekap = $kelasTerpilih?->tingkat === 12;
        $rawSem = (string) $request->input('semester', (string) $semesterTersedia[0]);
        $modeRekap = $rawSem === 'rekap' && $bisaRekap;
        $semester = $modeRekap
            ? 'rekap'
            : (in_array((int) $rawSem, $semesterTersedia, true) ? (int) $rawSem : $semesterTersedia[0]);

        $rankings = collect();
        $rekapRankings = collect();

        if ($kelasTerpilih) {
            if ($modeRekap) {
                $siswaIds = RiwayatKelas::where('kelas_id', $kelasTerpilih->id)->pluck('siswa_id')->all();
                if ($siswaIds !== []) {
                    $rekapRankings = RankingSnbp::with('siswa')
                        ->where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                        ->whereIn('siswa_id', $siswaIds)
                        ->orderByRaw('is_lengkap DESC, CASE WHEN rank_jurusan IS NULL THEN 999999 ELSE rank_jurusan END ASC')
                        ->get();
                }
            } else {
                $rankings = RankingSemester::with(['siswa', 'kelas'])
                    ->where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                    ->where('kelas_id', $kelasTerpilih->id)
                    ->where('semester', $semester)
                    ->orderByRaw('is_lengkap DESC, CASE WHEN rank_kelas IS NULL THEN 999999 ELSE rank_kelas END ASC')
                    ->get();
            }
        }

        return view('wali-kelas.ranking', compact(
            'kelasDiampu',
            'kelasTerpilih',
            'semesterTersedia',
            'bisaRekap',
            'modeRekap',
            'semester',
            'rankings',
            'rekapRankings',
        ));
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $kelasDiampu = $this->kelasDiampu($request);
        $kelasTerpilih = $this->resolveKelas($request, $kelasDiampu);

        if (! $kelasTerpilih) {
            abort(404, 'Kelas tidak ditemukan.');
        }

        $bisaRekap = $kelasTerpilih->tingkat === 12;
        $rawSem = (string) $request->input('semester', '1');
        $modeRekap = $rawSem === 'rekap' && $bisaRekap;

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        if ($modeRekap) {
            $sheet->setTitle('Rekap Sem 1-5');
            $headers = ['No', 'NIS', 'Nama Siswa', 'Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Rata-rata 1–5', 'Rank Jurusan 1–5', 'Status'];
            foreach ($headers as $i => $h) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}1", $h);
                $sheet->getStyle("{$col}1")->getFont()->setBold(true);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $siswaIds = RiwayatKelas::where('kelas_id', $kelasTerpilih->id)->pluck('siswa_id')->all();
            $rows = RankingSnbp::with('siswa')
                ->where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                ->whereIn('siswa_id', $siswaIds)
                ->orderByRaw('is_lengkap DESC, CASE WHEN rank_jurusan IS NULL THEN 999999 ELSE rank_jurusan END ASC')
                ->get();

            foreach ($rows as $idx => $r) {
                $baris = $idx + 2;
                $sheet->setCellValue("A{$baris}", $idx + 1);
                $sheet->setCellValueExplicit("B{$baris}", $r->siswa->nis, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", $r->siswa->nama);
                for ($s = 1; $s <= 5; $s++) {
                    $col = Coordinate::stringFromColumnIndex(3 + $s);
                    $v = $r->{'rata_sem'.$s};
                    $sheet->setCellValue("{$col}{$baris}", $v !== null ? round((float) $v, 2) : '-');
                }
                $sheet->setCellValue("I{$baris}", $r->rata_rata_snbp !== null ? round((float) $r->rata_rata_snbp, 2) : '-');
                $sheet->setCellValue("J{$baris}", $r->is_lengkap ? "{$r->rank_jurusan}/{$r->total_jurusan}" : '-');
                $sheet->setCellValue("K{$baris}", $r->is_lengkap ? 'Lengkap' : 'Belum lengkap');
            }

            $slug = Str::slug("peringkat_rekap_1_5_{$kelasTerpilih->nama}_{$kelasTerpilih->tahunAjaran->nama}", '_');
        } else {
            $semester = max(1, min(5, (int) $rawSem));
            $sheet->setTitle("Peringkat Sem {$semester}");
            $headers = ['Rank Kelas', 'NIS', 'Nama Siswa', 'Jumlah Mapel', 'Rata-rata', 'Rank Jurusan', 'Status'];
            foreach ($headers as $i => $h) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}1", $h);
                $sheet->getStyle("{$col}1")->getFont()->setBold(true);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $rows = RankingSemester::with('siswa')
                ->where('tahun_ajaran_id', $kelasTerpilih->tahun_ajaran_id)
                ->where('kelas_id', $kelasTerpilih->id)
                ->where('semester', $semester)
                ->orderByRaw('is_lengkap DESC, CASE WHEN rank_kelas IS NULL THEN 999999 ELSE rank_kelas END ASC')
                ->get();

            foreach ($rows as $idx => $r) {
                $baris = $idx + 2;
                $sheet->setCellValue("A{$baris}", $r->is_lengkap ? $r->rank_kelas : '-');
                $sheet->setCellValueExplicit("B{$baris}", $r->siswa->nis, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", $r->siswa->nama);
                $sheet->setCellValue("D{$baris}", $r->jumlah_mapel);
                $sheet->setCellValue("E{$baris}", $r->rata_rata !== null ? round((float) $r->rata_rata, 2) : '-');
                $sheet->setCellValue("F{$baris}", $r->is_lengkap ? "{$r->rank_jurusan}/{$r->total_jurusan}" : '-');
                $sheet->setCellValue("G{$baris}", $r->is_lengkap ? 'Lengkap' : 'Belum lengkap');
            }

            $slug = Str::slug("peringkat_sem{$semester}_{$kelasTerpilih->nama}_{$kelasTerpilih->tahunAjaran->nama}", '_');
        }

        $this->audit->catat('ekspor_excel', $kelasTerpilih, null, [
            'jenis' => $modeRekap ? "Rekap peringkat 1–5 {$kelasTerpilih->nama}" : "Peringkat {$kelasTerpilih->nama} (Sem {$rawSem})",
            'nama_file' => "{$slug}.xlsx",
        ]);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, "{$slug}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function kelasDiampu(Request $request)
    {
        return Kelas::with(['jurusan', 'tahunAjaran'])
            ->where('wali_kelas_user_id', $request->user()->id)
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderBy('kelas.tingkat')
            ->orderBy('kelas.nama')
            ->select('kelas.*')
            ->get();
    }

    private function resolveKelas(Request $request, $kelasDiampu): ?Kelas
    {
        $kelasId = $request->integer('kelas_id');
        if ($kelasId > 0 && ! $kelasDiampu->contains('id', $kelasId)) {
            abort(403, 'Anda hanya dapat melihat peringkat kelas yang Anda ampu.');
        }

        return $kelasId > 0 ? $kelasDiampu->firstWhere('id', $kelasId) : $kelasDiampu->first();
    }
}
