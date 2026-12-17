<?php

namespace App\Enums;

enum StatusImport: string
{
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
        };
    }
}
