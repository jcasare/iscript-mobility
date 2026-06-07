<?php

namespace App\Enums;

enum VehicleTransmission: string
{
    case Automatic = 'automatic';
    case Manual = 'manual';
    case Cvt = 'cvt';
    case SingleSpeed = 'single_speed';

    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automatic',
            self::Manual => 'Manual',
            self::Cvt => 'CVT',
            self::SingleSpeed => 'Single-speed (EV)',
        };
    }
}
