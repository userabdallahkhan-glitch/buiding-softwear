<?php

namespace App\Enums;

enum WaterSource: string
{
    case Borewell = 'borewell';
    case Municipal = 'municipal';
    case Tanker = 'tanker';

    public function label(): string
    {
        return match ($this) {
            self::Borewell => 'Borewell',
            self::Municipal => 'Municipal',
            self::Tanker => 'Tanker',
        };
    }
}
