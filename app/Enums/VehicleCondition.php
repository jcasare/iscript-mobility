<?php

namespace App\Enums;

enum VehicleCondition: string
{
    case New = 'new';
    case Used = 'used';
    case CertifiedPreowned = 'certified_preowned';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Brand new',
            self::Used => 'Pre-owned',
            self::CertifiedPreowned => 'Certified pre-owned',
        };
    }
}
