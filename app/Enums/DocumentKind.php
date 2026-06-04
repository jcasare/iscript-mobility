<?php

namespace App\Enums;

enum DocumentKind: string
{
    case Selfie = 'selfie';
    case IdFront = 'id_front';
    case IdBack = 'id_back';
    case LicenseFront = 'license_front';
    case LicenseBack = 'license_back';
    case BankStatement = 'bank_statement';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Selfie => 'Selfie',
            self::IdFront => 'National ID, front',
            self::IdBack => 'National ID, back',
            self::LicenseFront => "Driver's licence, front",
            self::LicenseBack => "Driver's licence, back",
            self::BankStatement => 'Bank statement (last 3 months)',
            self::Other => 'Other document',
        };
    }

    /** @return list<self> */
    public static function applicantWorkAndPaySet(): array
    {
        return [self::Selfie, self::IdFront, self::IdBack, self::LicenseFront, self::LicenseBack];
    }

    /** @return list<self> */
    public static function guarantorSet(): array
    {
        return [self::Selfie, self::IdFront, self::IdBack, self::BankStatement];
    }
}
