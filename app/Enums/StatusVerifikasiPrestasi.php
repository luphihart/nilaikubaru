<?php

namespace App\Enums;

enum StatusVerifikasiPrestasi: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    public function badgeStatus(): string
    {
        return match ($this) {
            self::Menunggu => 'peringatan',
            self::Disetujui => 'sukses',
            self::Ditolak => 'gagal',
        };
    }
}
