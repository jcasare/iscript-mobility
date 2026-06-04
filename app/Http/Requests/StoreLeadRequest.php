<?php

namespace App\Http\Requests;

use App\Enums\LeadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'lead_type' => ['required', Rule::enum(LeadType::class)],
            'source' => ['nullable', 'string', 'max:64'],
            'region' => ['nullable', 'string', 'max:64'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'monthly_income_minor' => ['nullable', 'integer', 'min:0'],
            'monthly_income_currency' => ['nullable', 'string', 'size:3'],
            'vehicle_preference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
