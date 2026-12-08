<?php

namespace App\Enums;

enum ChargeCalcType: string
{
    case ByBhk = 'by_bhk';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::ByBhk => 'By BHK Type',
            self::Fixed => 'Fixed Per Flat',
        };
    }
}
