<?php

namespace App\Enums;

enum TingkatPrestasi: string
{
    case KotaKab = 'kota_kab';
    case Provinsi = 'provinsi';
    case Nasional = 'nasional';
    case Internasional = 'internasional';

    public function label(): string
    {
        return match ($this) {
            self::KotaKab => 'Kota / Kabupaten',
            self::Provinsi => 'Provinsi',
            self::Nasional => 'Nasional',
            self::Internasional => 'Internasional',
        };
    }

    public function urutan(): int
    {
        return match ($this) {
            self::KotaKab => 1,
            self::Provinsi => 2,
            self::Nasional => 3,
            self::Internasional => 4,
        };
    }

    public function defaultPoin(): float
    {
        return match ($this) {
            self::KotaKab => 0.50,
            self::Provinsi => 1.00,
            self::Nasional => 2.00,
            self::Internasional => 3.00,
        };
    }
}
