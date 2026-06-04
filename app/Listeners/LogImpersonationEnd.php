<?php

namespace App\Listeners;

use App\Models\ImpersonationLog;
use Lab404\Impersonate\Events\LeaveImpersonation;

class LogImpersonationEnd
{
    public function handle(LeaveImpersonation $event): void
    {
        ImpersonationLog::query()
            ->where('impersonator_id', $event->impersonator->getKey())
            ->where('impersonated_id', $event->impersonated->getKey())
            ->whereNull('ended_at')
            ->orderByDesc('started_at')
            ->limit(1)
            ->update(['ended_at' => now()]);
    }
}
