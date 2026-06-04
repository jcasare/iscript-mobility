<?php

namespace App\Enums;

enum LeadType: string
{
    case WorkAndPay = 'work_and_pay';
    case Buyer = 'buyer';
    case Renter = 'renter';
    case FleetCustomer = 'fleet_customer';

    public function label(): string
    {
        return match ($this) {
            self::WorkAndPay => 'Work & Pay',
            self::Buyer => 'Buyer',
            self::Renter => 'Renter',
            self::FleetCustomer => 'Fleet Customer',
        };
    }
}
