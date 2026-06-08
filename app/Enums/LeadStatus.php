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
     * Staff can move a lead between non-terminal statuses freely (reverts
     * captured in the audit trail). Converted is excluded: it is only reached
     * via the lead conversion pipeline so a Contract/Customer/etc. always
     * exists alongside the status change.
     *
     * @return list<self>
     */
    public function nextAllowed(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $s) => $s !== $this && $s !== self::Converted,
        ));
    }
}
