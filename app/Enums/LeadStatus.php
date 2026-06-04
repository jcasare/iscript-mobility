<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Interview = 'interview';
    case Qualified = 'qualified';
    case Rejected = 'rejected';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Interview => 'Interview',
            self::Qualified => 'Qualified',
            self::Rejected => 'Rejected',
            self::Converted => 'Converted',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Rejected, self::Converted], true);
    }

    /**
     * @return list<self>
     */
    public function nextAllowed(): array
    {
        return match ($this) {
            self::New => [self::Contacted, self::Rejected],
            self::Contacted => [self::Interview, self::Rejected],
            self::Interview => [self::Qualified, self::Rejected],
            self::Qualified => [self::Converted, self::Rejected],
            self::Rejected, self::Converted => [],
        };
    }
}
