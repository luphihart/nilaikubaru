<?php

namespace App\Services\Snbp;

use App\Enums\StatusEligible;
use App\Models\Jurusan;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Siswa;
use App\Models\SnbpSetting;
use App\Support\AkademikHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class EligibleExportService
{
    public function __construct(private readonly StatusEligibleService $statusService) {}

    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatExcel(SnbpSetting $setting, ?int $jurusanId = null): array
    {
        $setting->loadMissing('tahunAjaran');
        $daftar = $this->statusService->daftarPerJurusan($setting, $jurusanId);
        $jurusans = Jurusan::aktif()
            ->when($jurusanId, fn ($q) => $q->where('id', $jurusanId))
            ->orderBy('kode')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheetIdx = 0;

        foreach ($jurusans as $jurusan) {
            $sheet = $sheetIdx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet($sheetIdx);
            $sheet->setTitle(Str::limit($jurusan->kode, 30, ''));
            $sheetIdx++;

            $headers = [
                'Urutan',
                'NIS',
                'Nama Siswa',
                'Kelas',
                'Rata-rata Sem 1–5',
                'Prestasi',
                'Tingkat Prestasi',
                'Status Prestasi',
                'Poin Prestasi',
                'Skor Akhir',
                'Rank Jurusan 1–5',
                'Status',
                'Keterangan',
            ];
            foreach ($headers as $c => $h) {
                $col = Coordinate::stringFromColumnIndex($c + 1);
                $sheet->setCellValue("{$col}1", $h);
                $sheet->getStyle("{$col}1")->getFont()->setBold(true);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $rowsJurusan = $daftar->where('jurusan_id', $jurusan->id)->values();
            foreach ($rowsJurusan as $rIdx => $row) {
                $baris = $rIdx + 2;
                $sheet->setCellValue("A{$baris}", $row['urutan']);
                $sheet->setCellValueExplicit("B{$baris}", $row['nis'], DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", $row['nama']);
                $sheet->setCellValue("D{$baris}", $row['kelas_nama']);
                $sheet->setCellValue("E{$baris}", round($row['rata_rata_snbp'], 2));
                $sheet->setCellValue("F{$baris}", $row['punya_prestasi'] ? ($row['prestasi_nama'] ?? '-') : '-');
                $sheet->setCellValue("G{$baris}", $row['prestasi_tingkat']?->label() ?? '-');
                $sheet->setCellValue("H{$baris}", $row['prestasi_status']?->label() ?? '-');
                $sheet->setCellValue("I{$baris}", round($row['poin_prestasi'], 2));
                $sheet->setCellValue("J{$baris}", round($row['skor_akhir'], 2));
                $sheet->setCellValue("K{$baris}", $row['rank_jurusan'] ?? '-');
                $sheet->setCellValue("L{$baris}", $row['status']->label());
                $sheet->setCellValue("M{$baris}", $row['is_final'] ? 'Final' : 'Dinamis');
            }
        }

        $statusLabel = $setting->status->value;
        $slug = Str::slug("daftar_eligible_snbp_{$setting->tahunAjaran->nama}_{$statusLabel}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xlsx",
        ];
    }

    /**
     * Ekspor format siap input PDSS SNPMB (khusus pendaftar berstatus Eligible),
     * memuat NIS, NISN, Nama, Kelas, dan rincian nilai seluruh mapel Semester 1–5.
     *
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatExcelPdss(SnbpSetting $setting, ?int $jurusanId = null): array
    {
        $setting->loadMissing('tahunAjaran');

        $daftarEligible = $this->statusService->daftarPerJurusan($setting, $jurusanId)
            ->filter(fn (array $r) => $r['status'] === StatusEligible::Eligible)
            ->values();

        $jurusans = Jurusan::aktif()
            ->when($jurusanId, fn ($q) => $q->where('id', $jurusanId))
            ->orderBy('kode')
            ->get();

        $siswaIds = $daftarEligible->pluck('siswa_id')->unique()->values()->all();
        $nisnBySiswa = $siswaIds !== []
            ? Siswa::whereIn('id', $siswaIds)->pluck('nisn', 'id')->all()
            : [];

        // Ambil nilai terbaru per (siswa, semester, mapel) untuk semester 1..5 (kompatibel semua versi MySQL/MariaDB)
        $nilaiMap = [];
        $mapelIdsDariNilai = [];
        if ($siswaIds !== []) {
            $rows = DB::table('nilais as n')
                ->join('tahun_ajarans as ta', 'ta.id', '=', 'n.tahun_ajaran_id')
                ->whereIn('n.siswa_id', $siswaIds)
                ->whereBetween('n.semester', [1, 5])
                ->orderByDesc('ta.tahun_mulai')
                ->orderByDesc('n.tahun_ajaran_id')
                ->select(['n.siswa_id', 'n.semester', 'n.mapel_id', 'n.nilai', 'n.tahun_ajaran_id'])
                ->get();

            $taTerbaruMap = [];
            foreach ($rows as $r) {
                $sId = (int) $r->siswa_id;
                $sem = (int) $r->semester;
                $taId = (int) $r->tahun_ajaran_id;
                if (! isset($taTerbaruMap[$sId][$sem])) {
                    $taTerbaruMap[$sId][$sem] = $taId;
                }
                if ($taTerbaruMap[$sId][$sem] !== $taId) {
                    continue;
                }

                $mId = (int) $r->mapel_id;
                $nilaiMap[$sId][$sem][$mId] = (float) $r->nilai;
                $mapelIdsDariNilai[$sem][$mId] = true;
            }
        }

        $kurikulumAll = MapelKurikulum::with('mapel')
            ->whereIn('jurusan_id', $jurusans->pluck('id')->all())
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get()
            ->groupBy(fn ($mk) => "{$mk->jurusan_id}_{$mk->tingkat}");

        $semuaMapelIds = collect($mapelIdsDariNilai)->flatMap(fn ($arr) => array_keys($arr))->unique()->values()->all();
        $mapelLookup = $semuaMapelIds !== []
            ? Mapel::whereIn('id', $semuaMapelIds)->get()->keyBy('id')
            : collect();

        $spreadsheet = new Spreadsheet;
        $sheetIdx = 0;

        foreach ($jurusans as $jurusan) {
            $sheet = $sheetIdx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet($sheetIdx);
            $sheet->setTitle(Str::limit('PDSS '.$jurusan->kode, 30, ''));
            $sheetIdx++;

            $rowsJurusan = $daftarEligible->where('jurusan_id', $jurusan->id)->values();
            $siswaIdsJur = $rowsJurusan->pluck('siswa_id')->all();

            // Tentukan daftar mapel per semester 1..5 untuk jurusan ini
            $mapelPerSem = [];
            for ($sem = 1; $sem <= 5; $sem++) {
                $tingkat = AkademikHelper::tingkatDariSemester($sem);
                $kur = $kurikulumAll->get("{$jurusan->id}_{$tingkat}", collect());
                $ordered = [];
                foreach ($kur as $mk) {
                    if ($mk->mapel) {
                        $ordered[$mk->mapel_id] = $mk->mapel;
                    }
                }
                // Tambahkan mapel ekstra bila ada nilai siswa jurusan ini di luar kurikulum aktif
                foreach ($siswaIdsJur as $sId) {
                    foreach (array_keys($nilaiMap[$sId][$sem] ?? []) as $mId) {
                        if (! isset($ordered[$mId]) && $mapelLookup->has($mId)) {
                            $ordered[$mId] = $mapelLookup->get($mId);
                        }
                    }
                }
                $mapelPerSem[$sem] = array_values($ordered);
            }

            // Header identitas (kolom A..G)
            $identitasHeaders = ['Urutan', 'NIS', 'NISN', 'Nama Siswa', 'Kelas', 'Rata-rata 1–5', 'Skor Akhir'];
            $sheet->mergeCells('A1:G1');
            $sheet->setCellValue('A1', "DATA SISWA ELIGIBLE PDSS · {$jurusan->kode} ({$setting->tahunAjaran->nama})");
            $sheet->getStyle('A1:G1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0E3B43']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);

            foreach ($identitasHeaders as $i => $h) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}2", $h);
            }

            $colIdx = count($identitasHeaders) + 1;
            $semColors = [1 => 'E8F1F2', 2 => 'F6F2E9', 3 => 'E8F1F2', 4 => 'F6F2E9', 5 => 'E8F1F2'];
            $kolomMapel = []; // [colIndex => [sem, mapel_id]]

            for ($sem = 1; $sem <= 5; $sem++) {
                $mapels = $mapelPerSem[$sem];
                if ($mapels === []) {
                    continue;
                }
                $startCol = Coordinate::stringFromColumnIndex($colIdx);
                foreach ($mapels as $m) {
                    $col = Coordinate::stringFromColumnIndex($colIdx);
                    $sheet->setCellValue("{$col}2", $m->nama);
                    $kolomMapel[$colIdx] = [$sem, $m->id];
                    $colIdx++;
                }
                $endCol = Coordinate::stringFromColumnIndex($colIdx - 1);
                if ($startCol !== $endCol) {
                    $sheet->mergeCells("{$startCol}1:{$endCol}1");
                }
                $sheet->setCellValue("{$startCol}1", "SEMESTER {$sem}");
                $sheet->getStyle("{$startCol}1:{$endCol}2")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $semColors[$sem]]],
                ]);
                $sheet->getStyle("{$startCol}1:{$endCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $lastColLetter = Coordinate::stringFromColumnIndex(max(count($identitasHeaders), $colIdx - 1));
            $sheet->getStyle("A1:{$lastColLetter}2")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A2:G2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');

            // Isi data siswa eligible
            foreach ($rowsJurusan as $rIdx => $row) {
                $baris = $rIdx + 3;
                $sId = $row['siswa_id'];
                $sheet->setCellValue("A{$baris}", $row['urutan']);
                $sheet->setCellValueExplicit("B{$baris}", (string) $row['nis'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$baris}", (string) ($nisnBySiswa[$sId] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$baris}", $row['nama']);
                $sheet->setCellValue("E{$baris}", $row['kelas_nama']);
                $sheet->setCellValue("F{$baris}", round($row['rata_rata_snbp'], 2));
                $sheet->setCellValue("G{$baris}", round($row['skor_akhir'], 2));

                foreach ($kolomMapel as $cIdx => [$sem, $mId]) {
                    $col = Coordinate::stringFromColumnIndex($cIdx);
                    $val = $nilaiMap[$sId][$sem][$mId] ?? null;
                    if ($val !== null) {
                        $sheet->setCellValue("{$col}{$baris}", round($val, 2));
                    } else {
                        $sheet->setCellValue("{$col}{$baris}", '-');
                    }
                }
            }

            // Lebar kolom & freeze panes
            $sheet->freezePane('E3');
            $sheet->getRowDimension(1)->setRowHeight(24);
            $sheet->getRowDimension(2)->setRowHeight(22);
            for ($c = 1; $c < $colIdx; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $statusLabel = $setting->status->value;
        $slug = Str::slug("format_pdss_eligible_{$setting->tahunAjaran->nama}_{$statusLabel}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xlsx",
        ];
    }
}
