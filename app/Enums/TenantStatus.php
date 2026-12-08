<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Active = 'active';
    case MovedOut = 'moved_out';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::MovedOut => 'Moved Out',
        };
    }
}
