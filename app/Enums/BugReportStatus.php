<?php

namespace App\Enums;

enum BugReportStatus: string
{
    case New = 'new';
    case Triaged = 'triaged';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case WontFix = 'wontfix';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Triaged => 'Triaged',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::WontFix => 'Won\'t fix',
        };
    }
}
