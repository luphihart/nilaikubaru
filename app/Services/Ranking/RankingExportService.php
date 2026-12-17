<?php

namespace App\Services\Ranking;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\RankingSemester;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class RankingExportService
{
    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatExcel(int $tahunAjaranId, int $semester, ?int $jurusanId = null, ?int $kelasId = null): array
    {
        $ta = TahunAjaran::findOrFail($tahunAjaranId);
        $jurusan = $jurusanId ? Jurusan::find($jurusanId) : null;
        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        $rankings = RankingSemester::with(['siswa', 'kelas', 'jurusan'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $semester)
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->orderByDesc('is_lengkap')
            ->orderBy($kelasId ? 'rank_kelas' : 'rank_jurusan')
            ->orderByDesc('rata_rata')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("Ranking Sem {$semester}");

        $headers = ['Rank Kelas', 'Rank Jurusan', 'NIS', 'Nama Siswa', 'Kelas', 'Jurusan', 'Jumlah Mapel', 'Rata-rata', 'Status'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($rankings as $rIdx => $r) {
            $baris = $rIdx + 2;
            $sheet->setCellValue("A{$baris}", $r->is_lengkap ? $r->rank_kelas : '-');
            $sheet->setCellValue("B{$baris}", $r->is_lengkap ? $r->rank_jurusan : '-');
            $sheet->setCellValueExplicit("C{$baris}", $r->siswa->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("D{$baris}", $r->siswa->nama);
            $sheet->setCellValue("E{$baris}", $r->kelas->nama);
            $sheet->setCellValue("F{$baris}", $r->jurusan->kode);
            $sheet->setCellValue("G{$baris}", $r->jumlah_mapel);
            $sheet->setCellValue("H{$baris}", $r->rata_rata !== null ? round((float) $r->rata_rata, 2) : '-');
            $sheet->setCellValue("I{$baris}", $r->is_lengkap ? 'Lengkap' : 'Belum lengkap');
        }

        $cakupan = $kelas ? $kelas->nama : ($jurusan ? $jurusan->kode : 'semua');
        $slug = Str::slug("ranking_sem{$semester}_{$cakupan}_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xlsx",
        ];
    }

    /**
     * Ekspor rekap rata-rata & peringkat semester 1–5 (kelas XII).
     *
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatExcelRekapSnbp(int $tahunAjaranId, ?int $jurusanId = null, ?int $kelasId = null): array
    {
        $ta = TahunAjaran::findOrFail($tahunAjaranId);
        $jurusan = $jurusanId ? Jurusan::find($jurusanId) : null;
        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        $riwayatQuery = RiwayatKelas::with('kelas')
            ->where('tahun_ajaran_id', $ta->id)
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', 12));

        if ($kelasId) {
            $riwayatQuery->where('kelas_id', $kelasId);
        } elseif ($jurusanId) {
            $riwayatQuery->whereHas('kelas', fn ($q) => $q->where('jurusan_id', $jurusanId));
        }

        $kelasBySiswa = $riwayatQuery->get()->mapWithKeys(fn ($r) => [$r->siswa_id => $r->kelas->nama])->all();

        $rankings = RankingSnbp::with(['siswa', 'jurusan'])
            ->where('tahun_ajaran_id', $ta->id)
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->when($kelasId, fn ($q) => $q->whereIn('siswa_id', array_keys($kelasBySiswa) ?: [-1]))
            ->orderByDesc('is_lengkap')
            ->orderBy('rank_jurusan')
            ->orderByDesc('rata_rata_snbp')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Sem 1-5');

        $headers = [
            'Rank Jurusan 1–5',
            'NIS',
            'Nama Siswa',
            'Kelas XII',
            'Jurusan',
            'Sem 1',
            'Sem 2',
            'Sem 3',
            'Sem 4',
            'Sem 5',
            'Total Mapel',
            'Rata-rata 1–5',
            'Status',
        ];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($rankings as $rIdx => $r) {
            $baris = $rIdx + 2;
            $sheet->setCellValue("A{$baris}", $r->is_lengkap ? $r->rank_jurusan : '-');
            $sheet->setCellValueExplicit("B{$baris}", $r->siswa->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("C{$baris}", $r->siswa->nama);
            $sheet->setCellValue("D{$baris}", $kelasBySiswa[$r->siswa_id] ?? '-');
            $sheet->setCellValue("E{$baris}", $r->jurusan->kode);
            $sheet->setCellValue("F{$baris}", $r->rata_sem1 !== null ? round((float) $r->rata_sem1, 2) : '-');
            $sheet->setCellValue("G{$baris}", $r->rata_sem2 !== null ? round((float) $r->rata_sem2, 2) : '-');
            $sheet->setCellValue("H{$baris}", $r->rata_sem3 !== null ? round((float) $r->rata_sem3, 2) : '-');
            $sheet->setCellValue("I{$baris}", $r->rata_sem4 !== null ? round((float) $r->rata_sem4, 2) : '-');
            $sheet->setCellValue("J{$baris}", $r->rata_sem5 !== null ? round((float) $r->rata_sem5, 2) : '-');
            $sheet->setCellValue("K{$baris}", $r->jumlah_mapel_total ?? '-');
            $sheet->setCellValue("L{$baris}", $r->rata_rata_snbp !== null ? round((float) $r->rata_rata_snbp, 2) : '-');
            $sheet->setCellValue("M{$baris}", $r->is_lengkap ? 'Lengkap' : 'Belum lengkap');
        }

        $cakupan = $kelas ? $kelas->nama : ($jurusan ? $jurusan->kode : 'semua');
        $slug = Str::slug("rekap_peringkat_sem1_5_{$cakupan}_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xlsx",
        ];
    }
}
