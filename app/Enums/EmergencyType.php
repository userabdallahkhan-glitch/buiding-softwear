<?php

namespace App\Enums;

enum EmergencyType: string
{
    case Fire = 'fire';
    case LiftStuck = 'lift_stuck';
    case GasLeak = 'gas_leak';
    case PowerFailure = 'power_failure';
    case Flooding = 'flooding';
    case Security = 'security';

    public function label(): string
    {
        return match ($this) {
            self::Fire => 'Fire',
            self::LiftStuck => 'Lift Stuck',
            self::GasLeak => 'Gas Leak',
            self::PowerFailure => 'Power Failure',
            self::Flooding => 'Flooding',
            self::Security => 'Security Alert',
        };
    }
}
