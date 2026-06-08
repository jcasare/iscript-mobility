<?php

namespace App\Http\Requests;

use App\Enums\ContractFrequency;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->can('leads.convert');
    }

    public function rules(): array
    {
        return [
            'frequency' => ['nullable', Rule::enum(ContractFrequency::class)],
            'installment_amount_major' => ['nullable', 'numeric', 'min:1'],
            'installments' => ['nullable', 'integer', 'min:1', 'max:520'],
            'downpayment_major' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
