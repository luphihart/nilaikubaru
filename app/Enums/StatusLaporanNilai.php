<?php

namespace App\Enums;

enum StatusLaporanNilai: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu ditinjau',
            self::Disetujui => 'Disetujui / dikoreksi',
            self::Ditolak => 'Ditolak',
        };
    }

    public function badgeStatus(): string
    {
        return match ($this) {
            self::Menunggu => 'peringatan',
            self::Disetujui => 'sukses',
            self::Ditolak => 'bahaya',
        };
    }
}
