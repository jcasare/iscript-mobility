<?php

namespace App\Http\Requests;

use App\Enums\BugReportStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBugReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(BugReportStatus::class)],
            'triage_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
