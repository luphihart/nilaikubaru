<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Bk = 'bk';
    case WaliKelas = 'wali_kelas';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Bk => 'Guru BK',
            self::WaliKelas => 'Wali Kelas',
            self::Siswa => 'Siswa',
        };
    }

    public function defaultPassword(): string
    {
        return match ($this) {
            self::Admin => 'admin123',
            self::Bk => 'guru123',
            self::WaliKelas => 'guru123',
            self::Siswa => 'siswa123',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.beranda',
            self::Bk => 'bk.beranda',
            self::WaliKelas => 'wali-kelas.beranda',
            self::Siswa => 'siswa.beranda',
        };
    }
}
