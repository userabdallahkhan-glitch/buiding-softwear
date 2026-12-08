<?php

namespace App\Enums;

enum RentalListingStatus: string
{
    case Available = 'available';
    case UnderNegotiation = 'under_negotiation';
    case Rented = 'rented';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::UnderNegotiation => 'Under Negotiation',
            self::Rented => 'Rented',
        };
    }
}
