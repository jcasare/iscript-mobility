<?php

namespace App\Enums;

enum ContractType: string
{
    case WorkAndPay = 'work_and_pay';
    case Outright = 'outright';
    case Rental = 'rental';

    public function label(): string
    {
        return match ($this) {
            self::WorkAndPay => 'Work & Pay',
            self::Outright => 'Outright purchase',
            self::Rental => 'Rental',
        };
    }
}
