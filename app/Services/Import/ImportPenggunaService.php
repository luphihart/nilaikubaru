<?php

namespace App\Services\Import;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ImportPenggunaService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplate(): array
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import Pengguna');

        $headers = ['Nama Lengkap', 'Username', 'Role', 'Email'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Contoh 1 baris agar format langsung jelas
        $sheet->setCellValue('A2', 'Sari Wulandari, S.Pd');
        $sheet->setCellValueExplicit('B2', 'walas_sari', DataType::TYPE_STRING);
        $sheet->setCellValue('C2', 'wali_kelas');
        $sheet->setCellValue('D2', '');

        // Sheet 2: Referensi Role
        $ref = $spreadsheet->createSheet(1);
        $ref->setTitle('Referensi Role');
        $ref->setCellValue('A1', 'Kode Role');
        $ref->setCellValue('B1', 'Keterangan');
        $ref->setCellValue('C1', 'Kata Sandi Awal');
        $ref->getStyle('A1:C1')->getFont()->setBold(true);

        $daftarRole = [
            ['wali_kelas', 'Wali Kelas (hanya baca nilai kelas ampu)', Role::WaliKelas->defaultPassword()],
            ['bk', 'Guru BK (hanya baca nilai, peringkat, & eligible)', Role::Bk->defaultPassword()],
            ['admin', 'Admin (akses penuh sistem)', Role::Admin->defaultPassword()],
        ];

        foreach ($daftarRole as $idx => $item) {
            $baris = $idx + 2;
            $ref->setCellValue("A{$baris}", $item[0]);
            $ref->setCellValue("B{$baris}", $item[1]);
            $ref->setCellValue("C{$baris}", $item[2]);
        }

        $ref->setCellValue('A6', 'Catatan: Akun siswa dibuat otomatis melalui menu Siswa (Import Siswa).');
        foreach (['A', 'B', 'C'] as $col) {
            $ref->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => 'template_import_pengguna.xls',
        ];
    }

    /**
     * @return array{berhasil: bool, jumlah: int, errors: array<int, array{baris: int, kolom: string, alasan: string}>}
     */
    public function impor(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);

        if ($rows === [] || empty($rows[0])) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'errors' => [['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.']],
            ];
        }

        $errors = [];
        $header = array_map(fn ($v) => strtoupper(trim((string) ($v ?? ''))), $rows[0]);
        if (
            ($header[0] ?? '') !== 'NAMA LENGKAP'
            || ($header[1] ?? '') !== 'USERNAME'
            || ($header[2] ?? '') !== 'ROLE'
        ) {
            $errors[] = [
                'baris' => 1,
                'kolom' => 'Header',
                'alasan' => 'Kolom A–C harus berjudul: Nama Lengkap, Username, Role (gunakan template resmi).',
            ];
        }

        $usernameAda = User::pluck('username')->map(fn ($u) => strtolower(trim((string) $u)))->flip()->all();
        $emailAda = User::whereNotNull('email')->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->flip()->all();

        $usernameDiFile = [];
        $emailDiFile = [];
        $siapSimpan = [];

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

            $nama = trim((string) ($row[0] ?? ''));
            $username = trim((string) ($row[1] ?? ''));
            $roleRaw = strtolower(trim((string) ($row[2] ?? '')));
            $email = trim((string) ($row[3] ?? ''));

            if ($nama === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Lengkap', 'alasan' => 'Nama lengkap wajib diisi.'];
            } elseif (mb_strlen($nama) > 120) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nama Lengkap', 'alasan' => 'Maksimal 120 karakter.'];
            }

            if ($username === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Username', 'alasan' => 'Username wajib diisi.'];
            } elseif (mb_strlen($username) > 50) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Username', 'alasan' => 'Username maksimal 50 karakter.'];
            } else {
                $usernameKey = strtolower($username);
                if (isset($usernameAda[$usernameKey])) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'Username', 'alasan' => "Username '{$username}' sudah terdaftar di sistem."];
                } elseif (isset($usernameDiFile[$usernameKey])) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'Username', 'alasan' => "Username '{$username}' duplikat dengan baris {$usernameDiFile[$usernameKey]}."];
                } else {
                    $usernameDiFile[$usernameKey] = $barisExcel;
                }
            }

            $role = $this->parseRole($roleRaw);
            if ($role === null) {
                $alasanRole = $roleRaw === 'siswa'
                    ? 'Akun siswa tidak diimpor di sini; gunakan menu Siswa → Import Siswa.'
                    : "Role '{$roleRaw}' tidak valid. Gunakan: wali_kelas, bk, atau admin.";
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Role', 'alasan' => $alasanRole];
            }

            if ($email !== '') {
                if (mb_strlen($email) > 150 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = ['baris' => $barisExcel, 'kolom' => 'Email', 'alasan' => "Format email '{$email}' tidak valid."];
                } else {
                    $emailKey = strtolower($email);
                    if (isset($emailAda[$emailKey])) {
                        $errors[] = ['baris' => $barisExcel, 'kolom' => 'Email', 'alasan' => "Email '{$email}' sudah digunakan akun lain."];
                    } elseif (isset($emailDiFile[$emailKey])) {
                        $errors[] = ['baris' => $barisExcel, 'kolom' => 'Email', 'alasan' => "Email '{$email}' duplikat dengan baris {$emailDiFile[$emailKey]}."];
                    } else {
                        $emailDiFile[$emailKey] = $barisExcel;
                    }
                }
            }

            if ($role !== null) {
                $siapSimpan[] = [
                    'name' => $nama,
                    'username' => $username,
                    'email' => $email !== '' ? $email : null,
                    'role' => $role,
                ];
            }
        }

        if ($siapSimpan === [] && $errors === []) {
            $errors[] = ['baris' => 2, 'kolom' => 'Data', 'alasan' => 'Tidak ada baris pengguna yang dapat diimpor.'];
        }

        if ($errors !== []) {
            return [
                'berhasil' => false,
                'jumlah' => 0,
                'errors' => $errors,
            ];
        }

        DB::transaction(function () use ($siapSimpan) {
            foreach ($siapSimpan as $item) {
                User::create([
                    'name' => $item['name'],
                    'username' => $item['username'],
                    'email' => $item['email'],
                    'password' => $item['role']->defaultPassword(),
                    'role' => $item['role'],
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
            }

            $this->audit->catat('import', User::class, null, [
                'jumlah' => count($siapSimpan),
            ]);
        });

        return [
            'berhasil' => true,
            'jumlah' => count($siapSimpan),
            'errors' => [],
        ];
    }

    private function parseRole(string $nilai): ?Role
    {
        return match ($nilai) {
            'wali_kelas', 'wali kelas', 'walas' => Role::WaliKelas,
            'bk', 'guru bk', 'guru_bk' => Role::Bk,
            'admin', 'administrator' => Role::Admin,
            default => null,
        };
    }
}
