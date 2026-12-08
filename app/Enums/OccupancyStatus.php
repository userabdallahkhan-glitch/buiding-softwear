<?php

namespace App\Enums;

enum OccupancyStatus: string
{
    case OwnerOccupied = 'owner_occupied';
    case TenantOccupied = 'tenant_occupied';
    case Vacant = 'vacant';

    public function label(): string
    {
        return match ($this) {
            self::OwnerOccupied => 'Owner Occupied',
            self::TenantOccupied => 'Tenant Occupied',
            self::Vacant => 'Vacant',
        };
    }
}
