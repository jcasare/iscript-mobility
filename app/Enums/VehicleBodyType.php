<?php

namespace App\Enums;

enum VehicleBodyType: string
{
    case Sedan = 'sedan';
    case Suv = 'suv';
    case Hatchback = 'hatchback';
    case Crossover = 'crossover';
    case Pickup = 'pickup';
    case Van = 'van';
    case Coupe = 'coupe';
    case Wagon = 'wagon';

    public function label(): string
    {
        return match ($this) {
            self::Sedan => 'Sedan',
            self::Suv => 'SUV',
            self::Hatchback => 'Hatchback',
            self::Crossover => 'Crossover',
            self::Pickup => 'Pickup',
            self::Van => 'Van',
            self::Coupe => 'Coupe',
            self::Wagon => 'Wagon',
        };
    }
}
