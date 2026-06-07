<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Draft = 'draft';
    case Available = 'available';
    case Reserved = 'reserved';
    case Assigned = 'assigned';
    case Sold = 'sold';
    case Rented = 'rented';
    case Maintenance = 'maintenance';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Available => 'Available',
            self::Reserved => 'Reserved',
            self::Assigned => 'Assigned (W&P)',
            self::Sold => 'Sold',
            self::Rented => 'Rented',
            self::Maintenance => 'In maintenance',
            self::Retired => 'Retired',
        };
    }

    public function isListable(): bool
    {
        return $this === self::Available;
    }

    public function isOwnedByCustomer(): bool
    {
        return in_array($this, [self::Sold, self::Assigned, self::Rented], true);
    }
}
