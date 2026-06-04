<?php

namespace App\Listeners;

use App\Models\ImpersonationLog;
use Illuminate\Support\Facades\Request;
use Lab404\Impersonate\Events\TakeImpersonation;

class LogImpersonationStart
{
    public function handle(TakeImpersonation $event): void
    {
        ImpersonationLog::create([
            'impersonator_id' => $event->impersonator->getKey(),
            'impersonated_id' => $event->impersonated->getKey(),
            'started_at' => now(),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
        ]);
    }
}
