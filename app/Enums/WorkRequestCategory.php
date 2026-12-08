<?php

namespace App\Enums;

enum WorkRequestCategory: string
{
    case Plumbing = 'plumbing';
    case Electrical = 'electrical';
    case Lift = 'lift';
    case Garden = 'garden';
    case Parking = 'parking';
    case Cleaning = 'cleaning';
    case Water = 'water';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Plumbing => 'Plumbing',
            self::Electrical => 'Electrical',
            self::Lift => 'Lift',
            self::Garden => 'Garden',
            self::Parking => 'Parking',
            self::Cleaning => 'Cleaning',
            self::Water => 'Water Supply',
            self::Emergency => 'Emergency',
        };
    }
}
