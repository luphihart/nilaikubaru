<?php

namespace App\Enums;

enum StatusEligible: string
{
    case Eligible = 'eligible';
    case Cadangan = 'cadangan';

    public function label(): string
    {
        return match ($this) {
            self::Eligible => 'Eligible',
            self::Cadangan => 'Cadangan',
        };
    }
}
