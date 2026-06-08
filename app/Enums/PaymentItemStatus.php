<?php

namespace App\Enums;

enum PaymentItemStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Partial = 'partial';
    case Overdue = 'overdue';
    case Waived = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Partial => 'Partial',
            self::Overdue => 'Overdue',
            self::Waived => 'Waived',
        };
    }
}
