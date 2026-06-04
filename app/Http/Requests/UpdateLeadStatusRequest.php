<?php

namespace App\Http\Requests;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLeadStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(LeadStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Lead $lead */
            $lead = $this->route('lead');
            $next = LeadStatus::from($this->input('status'));

            if ($lead->status === $next) {
                return;
            }

            if (! in_array($next, $lead->status->nextAllowed(), true)) {
                $validator->errors()->add(
                    'status',
                    "Cannot transition from {$lead->status->value} to {$next->value}.",
                );
            }
        });
    }
}
