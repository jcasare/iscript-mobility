<?php

namespace App\Http\Requests;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInternalLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin', 'manager', 'agent']);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'lead_type' => ['required', Rule::enum(LeadType::class)],
            'status' => ['nullable', Rule::in([
                LeadStatus::New->value,
                LeadStatus::Contacted->value,
                LeadStatus::Interview->value,
            ])],
            'source' => ['nullable', 'string', 'max:64'],
            'region' => ['nullable', 'string', 'max:64'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'monthly_income_minor' => ['nullable', 'integer', 'min:0'],
            'monthly_income_currency' => ['nullable', 'string', 'size:3'],
            'downpayment_minor' => ['nullable', 'integer', 'min:0'],
            'downpayment_currency' => ['nullable', 'string', 'size:3'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'min:7', 'max:32'],
            'vehicle_preference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
