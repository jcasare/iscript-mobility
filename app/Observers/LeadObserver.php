<?php

namespace App\Observers;

use App\Models\Lead;
use App\Models\LeadStatusChange;
use Illuminate\Support\Facades\Auth;

class LeadObserver
{
    public function created(Lead $lead): void
    {
        LeadStatusChange::create([
            'lead_id' => $lead->id,
            'from_status' => null,
            'to_status' => $lead->status->value,
            'changed_by_user_id' => Auth::id(),
            'reason' => 'Lead created',
        ]);
    }

    public function updated(Lead $lead): void
    {
        if (! $lead->wasChanged('status')) {
            return;
        }

        LeadStatusChange::create([
            'lead_id' => $lead->id,
            'from_status' => $lead->getOriginal('status'),
            'to_status' => $lead->status->value,
            'changed_by_user_id' => Auth::id(),
            'reason' => $lead->statusChangeReason,
        ]);
    }
}
