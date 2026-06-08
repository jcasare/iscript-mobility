<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Http\Requests\ConvertLeadRequest;
use App\Models\Contract;
use App\Models\Lead;
use App\Services\LeadConversionService;
use Illuminate\Http\RedirectResponse;
use Throwable;

class LeadConversionController extends Controller
{
    public function __invoke(ConvertLeadRequest $request, Lead $lead, LeadConversionService $service): RedirectResponse
    {
        if ($lead->status === LeadStatus::Converted) {
            return back()->with('error', 'Lead is already converted.');
        }

        try {
            $result = $service->convert($lead, $request->user(), $request->validated());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($result instanceof Contract) {
            return redirect()->route('contracts.show', $result)->with('success', 'Lead converted. Contract created.');
        }

        return redirect()->route('leads.show', $lead)->with('success', 'Lead converted.');
    }
}
