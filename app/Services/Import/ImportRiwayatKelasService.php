<?php

namespace App\Services\Import;

use App\Enums\StatusSiswa;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ImportRiwayatKelasService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * Membuat template .xls berisi daftar siswa aktif yang belum ditempatkan pada TA terpilih
     * beserta Sheet 2 berisi daftar nama kelas resmi pada TA tersebut.
     *
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplate(int $tahunAjaranId, ?int $jurusanId = null): array
    {
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran tidak ditemukan.');
        }

        $kelasList = Kelas::with('jurusan')
            ->where('tahun_ajaran_id', $ta->id)
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        if ($kelasList->isEmpty()) {
            throw new DomainException("Belum ada kelas pada tahun ajaran {$ta->nama}. Buat kelas terlebih dahulu.");
        }

        $sudahDitempatkan = RiwayatKelas::where('tahun_ajaran_id', $ta->id)
            ->pluck('siswa_id')
            ->all();

        $calonSiswa = Siswa::aktif()
            ->with('jurusan')
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->whereNotIn('id', $sudahDitempatkan)
            ->orderBy('jurusan_id')
            ->orderByDesc('angkatan')
            ->orderBy('nama')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penempatan Kelas');

        $headers = ['NIS', 'Nama Siswa', 'Jurusan', 'Nama Kelas'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($calonSiswa as $idx => $s) {
            $baris = $idx + 2;
            $sheet->setCellValueExplicit("A{$baris}", $s->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$baris}", $s->nama);
            $sheet->setCellValue("C{$baris}", $s->jurusan->kode);
            $sheet->setCellValue("D{$baris}", '');
        }

        // Sheet 2: Referensi nama kelas pada TA ini
        $ref = $spreadsheet->createSheet(1);
        $ref->setTitle('Referensi Kelas');
        $ref->setCellValue('A1', 'Nama Kelas');
        $ref->setCellValue('B1', 'Jurusan');
        $ref->setCellValue('C1', 'Tingkat');
        $ref->getStyle('A1:C1')->getFont()->setBold(true);
        $ref->getColumnDimension('A')->setAutoSize(true);
        $ref->getColumnDimension('B')->setAutoSize(true);
        $ref->getColumnDimension('C')->setAutoSize(true);

        foreach ($kelasList as $idx => $k) {
            $baris = $idx + 2;
            $ref->setCellValue("A{$baris}", $k->nama);
            $ref->setCellValue("B{$baris}", $k->jurusan->kode);
            $ref->setCellValue("C{$baris}", $k->tingkat);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $slug = Str::slug("template_penempatan_kelas_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xls",
        ];
    }

    /**
     * @return array{berhasil: bool, jumlah: int, dilewati: int, errors: array<int, array{baris: int, kolom: string, alasan: string}>}
     */
    public function impor(string $filePath, int $tahunAjaranId): array
    {
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran tidak ditemukan.');
        }

        $kelasByNama = Kelas::where('tahun_ajaran_id', $ta->id)
            ->get()
            ->keyBy(fn ($k) => mb_strtolower(trim($k->nama)));

        $siswaByNis = Siswa::with('jurusan')
            ->get()
            ->keyBy(fn ($s) => trim($s->nis));

        $sudahDitempatkan = RiwayatKelas::where('tahun_ajaran_id', $ta->id)
            ->pluck('siswa_id')
            ->all();

        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);

        $errors = [];
        if ($rows === [] || empty($rows[0])) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'dilewati' => 0,
                'errors' => [['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.']],
            ];
        }

        $header = array_map(fn ($v) => strtoupper(trim((string) ($v ?? ''))), $rows[0]);
        // Dukung format 4 kolom (NIS, Nama Siswa, Jurusan, Nama Kelas) atau 2 kolom ringkas (NIS, Nama Kelas)
        $idxNis = array_search('NIS', $header, true);
        $idxKelas = array_search('NAMA KELAS', $header, true);

        if ($idxNis === false || $idxKelas === false) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'dilewati' => 0,
                'errors' => [['baris' => 1, 'kolom' => 'Header', 'alasan' => 'Baris judul wajib memiliki kolom "NIS" dan "Nama Kelas" (gunakan template resmi).']],
            ];
        }

        $nisTerlihat = [];
        $siapSimpan = [];
        $dilewati = 0;

        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $barisExcel = $r + 1;

            $nis = trim((string) ($row[$idxNis] ?? ''));
            $namaKelas = trim((string) ($row[$idxKelas] ?? ''));

            // Lewati baris yang NIS dan Nama Kelas-nya kosong, atau baris yang Nama Kelas-nya sengaja belum diisi
            if ($nis === '' && $namaKelas === '') {
                continue;
            }
            if ($nis !== '' && $namaKelas === '') {
                $dilewati++;

                continue;
            }

            if ($nis === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => 'NIS kosong.'];

                continue;
            }

            if (isset($nisTerlihat[$nis])) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} ganda (sudah muncul di baris {$nisTerlihat[$nis]})."];

                continue;
            }
            $nisTerlihat[$nis] = $barisExcel;

            $siswa = $siswaByNis[$nis] ?? null;
            if (! $siswa) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} tidak terdaftar di data siswa."];

                continue;
            }

            if ($siswa->status !== StatusSiswa::Aktif) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "Siswa {$siswa->nama} ({$nis}) tidak berstatus aktif."];

                continue;
            }

            $kelas = $kelasByNama[mb_strtolower($namaKelas)] ?? null;
            if (! $kelas) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Kelas', 'alasan' => "Kelas \"{$namaKelas}\" tidak ditemukan pada tahun ajaran {$ta->nama}."];

                continue;
            }

            if ($siswa->jurusan_id !== $kelas->jurusan_id) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Kelas', 'alasan' => "Siswa {$siswa->nama} jurusan {$siswa->jurusan->kode} tidak cocok dengan kelas {$kelas->nama} (R-AKD-05)."];

                continue;
            }

            if (in_array($siswa->id, $sudahDitempatkan, true)) {
                $dilewati++;

                continue;
            }

            $siapSimpan[] = [
                'siswa_id' => $siswa->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $ta->id,
            ];
        }

        if ($errors !== []) {
            return ['berhasil' => false, 'jumlah' => 0, 'dilewati' => $dilewati, 'errors' => $errors];
        }

        if ($siapSimpan === []) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'dilewati' => $dilewati,
                'errors' => [['baris' => 2, 'kolom' => 'Nama Kelas', 'alasan' => 'Tidak ada siswa baru yang ditempatkan (pastikan kolom Nama Kelas sudah diisi).']],
            ];
        }

        DB::transaction(function () use ($ta, $siapSimpan) {
            $now = now();
            $rows = array_map(fn ($item) => array_merge($item, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $siapSimpan);

            foreach (array_chunk($rows, 500) as $chunk) {
                RiwayatKelas::insert($chunk);
            }

            $this->audit->catat('import', RiwayatKelas::class, null, [
                'tipe' => 'penempatan_kelas',
                'tahun_ajaran' => $ta->nama,
                'jumlah_siswa' => count($siapSimpan),
            ]);
        });

        return [
            'berhasil' => true,
            'jumlah' => count($siapSimpan),
            'dilewati' => $dilewati,
            'errors' => [],
        ];
    }
}
