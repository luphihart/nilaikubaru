<?php

namespace App\Services\Import;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ImportKelasService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplate(int $tahunAjaranId): array
    {
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran tidak ditemukan.');
        }

        $jurusans = Jurusan::aktif()->orderBy('kode')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import Kelas');

        $headers = ['Kode Jurusan', 'Tingkat', 'Nama Kelas', 'Wali Kelas'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Contoh 1 baris agar format langsung jelas
        $contohKode = $jurusans->first()?->kode ?? 'TKJ';
        $sheet->setCellValue('A2', $contohKode);
        $sheet->setCellValue('B2', 10);
        $sheet->setCellValue('C2', "X {$contohKode} 1");
        $sheet->setCellValue('D2', '');

        // Sheet 2: Daftar kode jurusan aktif sebagai referensi
        $ref = $spreadsheet->createSheet(1);
        $ref->setTitle('Referensi Jurusan');
        $ref->setCellValue('A1', 'Kode Jurusan');
        $ref->setCellValue('B1', 'Nama Jurusan');
        $ref->getStyle('A1:B1')->getFont()->setBold(true);
        $ref->getColumnDimension('A')->setAutoSize(true);
        $ref->getColumnDimension('B')->setAutoSize(true);

        foreach ($jurusans as $idx => $j) {
            $baris = $idx + 2;
            $ref->setCellValue("A{$baris}", $j->kode);
            $ref->setCellValue("B{$baris}", $j->nama);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $slug = Str::slug("template_kelas_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xls",
        ];
    }

    /**
     * @return array{berhasil: bool, jumlah: int, errors: array<int, array{baris: int, kolom: string, alasan: string}>}
     */
    public function impor(string $filePath, int $tahunAjaranId): array
    {
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran tidak ditemukan.');
        }

        $jurusanByKode = Jurusan::all()
            ->keyBy(fn ($j) => strtoupper(trim($j->kode)));

        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);

        $errors = [];
        if ($rows === [] || empty($rows[0])) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'errors' => [['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.']],
            ];
        }

        $header = array_map(fn ($v) => strtoupper(trim((string) ($v ?? ''))), $rows[0]);
        if (($header[0] ?? '') !== 'KODE JURUSAN' || ($header[1] ?? '') !== 'TINGKAT' || ($header[2] ?? '') !== 'NAMA KELAS') {
            $errors[] = [
                'baris' => 1,
                'kolom' => 'Header',
                'alasan' => 'Kolom A–C harus berjudul: Kode Jurusan, Tingkat, Nama Kelas (gunakan template resmi).',
            ];
        }

        $siapSimpan = [];
        $namaTerlihat = [];

        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $barisExcel = $r + 1;

            $semuaKosong = true;
            foreach (array_slice($row, 0, 4) as $cell) {
                if (trim((string) ($cell ?? '')) !== '') {
                    $semuaKosong = false;
                    break;
                }
            }
            if ($semuaKosong) {
                continue;
            }

            $kodeJurusan = strtoupper(trim((string) ($row[0] ?? '')));
            $tingkatRaw = strtoupper(trim((string) ($row[1] ?? '')));
            $namaKelas = trim((string) ($row[2] ?? ''));
            $waliKelas = trim((string) ($row[3] ?? ''));

            $jurusan = $jurusanByKode[$kodeJurusan] ?? null;
            if ($kodeJurusan === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Kode Jurusan', 'alasan' => 'Kode jurusan kosong.'];
            } elseif (! $jurusan) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Kode Jurusan', 'alasan' => "Kode jurusan \"{$kodeJurusan}\" tidak ditemukan di master Jurusan."];
            }

            $tingkat = match ($tingkatRaw) {
                '10', 'X' => 10,
                '11', 'XI' => 11,
                '12', 'XII' => 12,
                default => null,
            };
            if ($tingkat === null) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Tingkat', 'alasan' => "Tingkat \"{$tingkatRaw}\" tidak valid (isi 10, 11, atau 12)."];
            }

            if ($namaKelas === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Kelas', 'alasan' => 'Nama kelas kosong.'];
            } elseif (mb_strlen($namaKelas) > 30) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Kelas', 'alasan' => 'Nama kelas maksimal 30 karakter.'];
            } else {
                $kunciNama = mb_strtolower($namaKelas);
                if (isset($namaTerlihat[$kunciNama])) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Kelas', 'alasan' => "Nama kelas \"{$namaKelas}\" ganda (sudah ada di baris {$namaTerlihat[$kunciNama]})."];
                } else {
                    $namaTerlihat[$kunciNama] = $barisExcel;
                }
            }

            if (mb_strlen($waliKelas) > 120) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Wali Kelas', 'alasan' => 'Nama wali kelas maksimal 120 karakter.'];
            }

            if ($jurusan && $tingkat !== null && $namaKelas !== '') {
                $siapSimpan[] = [
                    'tahun_ajaran_id' => $ta->id,
                    'jurusan_id' => $jurusan->id,
                    'tingkat' => $tingkat,
                    'nama' => $namaKelas,
                    'wali_kelas' => $waliKelas !== '' ? $waliKelas : null,
                ];
            }
        }

        if ($siapSimpan === [] && $errors === []) {
            $errors[] = ['baris' => 2, 'kolom' => 'Data', 'alasan' => 'Tidak ada baris data kelas di dalam file.'];
        }

        if ($errors !== []) {
            return ['berhasil' => false, 'jumlah' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($ta, $siapSimpan) {
            $now = now();
            $rows = array_map(fn ($item) => array_merge($item, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $siapSimpan);

            Kelas::upsert(
                $rows,
                ['tahun_ajaran_id', 'nama'],
                ['jurusan_id', 'tingkat', 'wali_kelas', 'updated_at']
            );

            $this->audit->catat('import', Kelas::class, null, [
                'tipe' => 'kelas',
                'tahun_ajaran' => $ta->nama,
                'jumlah_kelas' => count($siapSimpan),
            ]);
        });

        return ['berhasil' => true, 'jumlah' => count($siapSimpan), 'errors' => []];
    }
}
