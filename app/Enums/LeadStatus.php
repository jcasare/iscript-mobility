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
     * Staff can move a lead to any status except its current one. Reverting
     * (e.g. contacted -> new) is allowed so mistakes can be undone, with the
     * change captured in the lead_status_changes audit trail.
     *
     * @return list<self>
     */
    public function nextAllowed(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s !== $this));
    }
}
