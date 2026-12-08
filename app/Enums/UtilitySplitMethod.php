<?php

namespace App\Enums;

enum UtilitySplitMethod: string
{
    case Equal = 'equal';
    case ByArea = 'by_area';
    case ByUsage = 'by_usage';

    public function label(): string
    {
        return match ($this) {
            self::Equal => 'Equal Split',
            self::ByArea => 'By Area (sq ft)',
            self::ByUsage => 'Proportional Usage (Sub-Meter)',
        };
    }
}
