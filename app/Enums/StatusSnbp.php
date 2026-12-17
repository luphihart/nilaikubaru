<?php

namespace App\Enums;

enum StatusSnbp: string
{
    case Draft = 'draft';
    case Buka = 'buka';
    case Tutup = 'tutup';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Buka => 'Dibuka',
            self::Tutup => 'Ditutup',
            self::Final => 'Final',
        };
    }
}
