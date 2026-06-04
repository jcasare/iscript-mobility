<?php

namespace App\Enums;

enum DocumentKind: string
{
    case Selfie = 'selfie';
    case IdFront = 'id_front';
    case IdBack = 'id_back';
    case LicenseFront = 'license_front';
    case LicenseBack = 'license_back';
    case PoliceClearance = 'police_clearance';
    case ProofOfTenancy = 'proof_of_tenancy';
    case UtilityBill = 'utility_bill';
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
            self::PoliceClearance => 'Police clearance certificate',
            self::ProofOfTenancy => 'Proof of tenancy',
            self::UtilityBill => 'Utility bill (last 3 months)',
            self::BankStatement => 'Bank statement (last 3 months)',
            self::Other => 'Other document',
        };
    }

    /**
     * Documents the applicant (driver) must upload for a Work & Pay onboarding.
     *
     * @return list<self>
     */
    public static function applicantWorkAndPaySet(): array
    {
        return [
            self::Selfie,
            self::IdFront,
            self::IdBack,
            self::LicenseFront,
            self::LicenseBack,
            self::PoliceClearance,
            self::ProofOfTenancy,
            self::UtilityBill,
        ];
    }

    /**
     * Documents each guarantor must upload. Selfie was dropped per ops --
     * guarantor identity is verified via ID + the bank statement, signed off
     * with their typed signature.
     *
     * @return list<self>
     */
    public static function guarantorSet(): array
    {
        return [self::IdFront, self::IdBack, self::BankStatement];
    }
}
