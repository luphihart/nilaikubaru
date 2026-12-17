<?php

namespace App\Enums;

enum TipeImport: string
{
    case Nilai = 'nilai';
    case NilaiPkl = 'nilai_pkl';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Nilai => 'Nilai Mapel',
            self::NilaiPkl => 'Nilai PKL',
            self::Siswa => 'Data Siswa',
        };
    }
}
