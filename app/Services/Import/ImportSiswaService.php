<?php

namespace App\Services\Import;

use App\Enums\Role;
use App\Enums\StatusImport;
use App\Enums\StatusSiswa;
use App\Enums\TipeImport;
use App\Models\ImportBatch;
use App\Models\Jurusan;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ImportSiswaService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplate(): array
    {
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import Siswa');

        $headers = ['NIS', 'NISN', 'Nama', 'Jenis Kelamin', 'Kode Jurusan', 'Angkatan', 'Status'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $contohKode = $jurusans->first()?->kode ?? 'TKJ';
        $sheet->setCellValueExplicit('A2', '26001', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B2', '0081234567', DataType::TYPE_STRING);
        $sheet->setCellValue('C2', 'Contoh Nama Siswa');
        $sheet->setCellValue('D2', 'L');
        $sheet->setCellValue('E2', $contohKode);
        $sheet->setCellValue('F2', (int) date('Y'));
        $sheet->setCellValue('G2', 'aktif');

        // Sheet 2: Referensi kode jurusan aktif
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

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => 'template_import_siswa.xls',
        ];
    }

    /**
     * @return array{berhasil: bool, jumlah: int, baru: int, diperbarui: int, errors: array<int, array{baris: int, kolom: string, alasan: string}>}
     */
    public function impor(string $filePath, string $namaFileAsli): array
    {
        $jurusanByKode = Jurusan::all()
            ->keyBy(fn ($j) => strtoupper(trim($j->kode)));

        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);

        $errors = [];
        if ($rows === [] || empty($rows[0])) {
            $errors[] = ['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.'];
            $this->catatBatch($namaFileAsli, StatusImport::Gagal, 0, $errors);

            return ['berhasil' => false, 'jumlah' => 0, 'baru' => 0, 'diperbarui' => 0, 'errors' => $errors];
        }

        $header = array_map(fn ($v) => strtoupper(trim((string) ($v ?? ''))), $rows[0]);
        if (
            ($header[0] ?? '') !== 'NIS'
            || ($header[2] ?? '') !== 'NAMA'
            || ($header[4] ?? '') !== 'KODE JURUSAN'
            || ($header[5] ?? '') !== 'ANGKATAN'
        ) {
            $errors[] = [
                'baris' => 1,
                'kolom' => 'Header',
                'alasan' => 'Baris judul harus mengikuti template resmi: NIS, NISN, Nama, Jenis Kelamin, Kode Jurusan, Angkatan, Status.',
            ];
        }

        $userNonSiswaUsernames = User::where('role', '!=', Role::Siswa->value)
            ->pluck('username')
            ->map(fn ($u) => strtolower(trim($u)))
            ->all();

        $siswaEksistingByNis = Siswa::all()->keyBy('nis');
        $siswaEksistingByNisn = Siswa::whereNotNull('nisn')->get()->keyBy('nisn');

        $nisTerlihat = [];
        $nisnTerlihat = [];
        $siapSimpan = [];
        $totalBaris = 0;

        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $barisExcel = $r + 1;

            $semuaKosong = true;
            foreach (array_slice($row, 0, 7) as $cell) {
                if (trim((string) ($cell ?? '')) !== '') {
                    $semuaKosong = false;
                    break;
                }
            }
            if ($semuaKosong) {
                continue;
            }

            $totalBaris++;
            $nis = trim((string) ($row[0] ?? ''));
            $nisn = trim((string) ($row[1] ?? ''));
            $nama = trim((string) ($row[2] ?? ''));
            $jkRaw = strtoupper(trim((string) ($row[3] ?? '')));
            $kodeJurusan = strtoupper(trim((string) ($row[4] ?? '')));
            $angkatanRaw = trim((string) ($row[5] ?? ''));
            $statusRaw = strtolower(trim((string) ($row[6] ?? '')));

            if ($nis === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => 'NIS wajib diisi.'];
            } elseif (mb_strlen($nis) > 20) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => 'NIS maksimal 20 karakter.'];
            } elseif (isset($nisTerlihat[$nis])) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} ganda (sudah muncul di baris {$nisTerlihat[$nis]})."];
            } elseif (in_array(strtolower($nis), $userNonSiswaUsernames, true)) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} bentrok dengan username akun Admin/BK."];
            } else {
                $nisTerlihat[$nis] = $barisExcel;
            }

            if ($nisn !== '') {
                if (mb_strlen($nisn) > 20) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'NISN', 'alasan' => 'NISN maksimal 20 karakter.'];
                } elseif (isset($nisnTerlihat[$nisn])) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'NISN', 'alasan' => "NISN {$nisn} ganda (sudah muncul di baris {$nisnTerlihat[$nisn]})."];
                } else {
                    $pemilikNisn = $siswaEksistingByNisn[$nisn] ?? null;
                    if ($pemilikNisn && $pemilikNisn->nis !== $nis) {
                        $errors[] = ['baris' => $barisExcel, 'kolom' => 'NISN', 'alasan' => "NISN {$nisn} sudah dipakai oleh siswa lain ({$pemilikNisn->nama})."];
                    }
                    $nisnTerlihat[$nisn] = $barisExcel;
                }
            }

            if ($nama === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama', 'alasan' => 'Nama siswa wajib diisi.'];
            } elseif (mb_strlen($nama) > 120) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama', 'alasan' => 'Nama maksimal 120 karakter.'];
            }

            $jk = match ($jkRaw) {
                '' => null,
                'L', 'LAKI-LAKI', 'LAKI' => 'L',
                'P', 'PEREMPUAN' => 'P',
                default => false,
            };
            if ($jk === false) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Jenis Kelamin', 'alasan' => "Jenis kelamin \"{$jkRaw}\" tidak valid (isi L atau P)."];
            }

            $jurusan = $jurusanByKode[$kodeJurusan] ?? null;
            if ($kodeJurusan === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Kode Jurusan', 'alasan' => 'Kode jurusan wajib diisi.'];
            } elseif (! $jurusan) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Kode Jurusan', 'alasan' => "Kode jurusan \"{$kodeJurusan}\" tidak ditemukan di master Jurusan."];
            }

            $angkatan = ctype_digit($angkatanRaw) ? (int) $angkatanRaw : 0;
            if ($angkatan < 2000 || $angkatan > 2100) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Angkatan', 'alasan' => "Angkatan \"{$angkatanRaw}\" tidak valid (contoh: 2025)."];
            }

            $statusVal = $statusRaw === '' ? StatusSiswa::Aktif->value : $statusRaw;
            if (StatusSiswa::tryFrom($statusVal) === null) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Status', 'alasan' => "Status \"{$statusRaw}\" tidak valid (isi: aktif, lulus, pindah, atau keluar)."];
            }

            if ($nis !== '' && $nama !== '' && $jurusan && $jk !== false && $angkatan >= 2000 && $angkatan <= 2100) {
                $siapSimpan[] = [
                    'nis' => $nis,
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'nama' => $nama,
                    'jenis_kelamin' => $jk,
                    'jurusan_id' => $jurusan->id,
                    'angkatan' => $angkatan,
                    'status' => $statusVal,
                ];
            }
        }

        if ($totalBaris === 0 && $errors === []) {
            $errors[] = ['baris' => 2, 'kolom' => 'Data', 'alasan' => 'Tidak ada baris data siswa di dalam file.'];
        }

        if ($errors !== []) {
            $this->catatBatch($namaFileAsli, StatusImport::Gagal, $totalBaris, $errors);

            return ['berhasil' => false, 'jumlah' => 0, 'baru' => 0, 'diperbarui' => 0, 'errors' => $errors];
        }

        // Pre-hash password awal siswa123 satu kali agar import ratusan siswa tetap cepat
        $passwordHashAwal = Hash::make(Role::Siswa->defaultPassword());

        [$baru, $diperbarui] = DB::transaction(function () use ($siapSimpan, $siswaEksistingByNis, $passwordHashAwal, $namaFileAsli, $totalBaris) {
            $baru = 0;
            $diperbarui = 0;

            foreach ($siapSimpan as $item) {
                $ada = $siswaEksistingByNis[$item['nis']] ?? null;

                if ($ada) {
                    $ada->update([
                        'nisn' => $item['nisn'],
                        'nama' => $item['nama'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'jurusan_id' => $item['jurusan_id'],
                        'angkatan' => $item['angkatan'],
                        'status' => $item['status'],
                    ]);
                    if ($ada->user_id) {
                        User::where('id', $ada->user_id)->update([
                            'name' => $item['nama'],
                            'is_active' => $item['status'] === StatusSiswa::Aktif->value,
                        ]);
                    }
                    $diperbarui++;
                } else {
                    $user = User::where('username', $item['nis'])->first();
                    if (! $user) {
                        $user = new User;
                        $user->forceFill([
                            'name' => $item['nama'],
                            'username' => $item['nis'],
                            'password' => $passwordHashAwal,
                            'role' => Role::Siswa,
                            'is_active' => $item['status'] === StatusSiswa::Aktif->value,
                            'must_change_password' => true,
                        ])->save();
                    }

                    Siswa::create([
                        'user_id' => $user->id,
                        'nis' => $item['nis'],
                        'nisn' => $item['nisn'],
                        'nama' => $item['nama'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'jurusan_id' => $item['jurusan_id'],
                        'angkatan' => $item['angkatan'],
                        'status' => $item['status'],
                    ]);
                    $baru++;
                }
            }

            $batch = $this->catatBatch($namaFileAsli, StatusImport::Berhasil, $totalBaris, null);

            $this->audit->catat('import', $batch, null, [
                'tipe' => 'siswa',
                'baru' => $baru,
                'diperbarui' => $diperbarui,
            ]);

            return [$baru, $diperbarui];
        });

        return [
            'berhasil' => true,
            'jumlah' => $baru + $diperbarui,
            'baru' => $baru,
            'diperbarui' => $diperbarui,
            'errors' => [],
        ];
    }

    private function catatBatch(string $namaFile, StatusImport $status, int $totalBaris, ?array $errors): ImportBatch
    {
        return ImportBatch::create([
            'tipe' => TipeImport::Siswa,
            'nama_file' => $namaFile,
            'status' => $status,
            'total_baris' => $totalBaris,
            'total_error' => $errors ? count($errors) : 0,
            'detail_error' => $errors,
            'user_id' => Auth::id(),
        ]);
    }
}
