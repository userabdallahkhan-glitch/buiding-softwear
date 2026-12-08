<?php

namespace App\Enums;

enum MeterScope: string
{
    case Common = 'common';
    case Flat = 'flat';

    public function label(): string
    {
        return match ($this) {
            self::Common => 'Common Area',
            self::Flat => 'Flat Sub-Meter',
        };
    }
}
