<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteLeadKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $fileMimes = implode(',', (array) config('uploads.mimes'));
        $maxKb = (int) config('uploads.max_file_kb', 5120);
        $fileRule = ['required', 'file', "mimes:{$fileMimes}", "max:{$maxKb}"];
        $optionalFileRule = ['nullable', 'file', "mimes:{$fileMimes}", "max:{$maxKb}"];

        return [
            'occupation' => ['nullable', 'string', 'max:255'],
            'monthly_income_minor' => ['nullable', 'integer', 'min:0'],

            'signature_text' => ['required', 'string', 'max:255'],

            'documents' => ['required', 'array'],
            'documents.selfie' => $fileRule,
            'documents.id_front' => $fileRule,
            'documents.id_back' => $fileRule,
            'documents.license_front' => $fileRule,
            'documents.license_back' => $fileRule,

            'extras' => ['nullable', 'array', 'max:10'],
            'extras.*.label' => ['required_with:extras.*.file', 'string', 'max:128'],
            'extras.*.file' => array_merge(['required_with:extras.*.label'], $optionalFileRule),

            'guarantors' => ['required', 'array', 'size:2'],
            'guarantors.*.name' => ['required', 'string', 'max:255'],
            'guarantors.*.phone' => ['required', 'string', 'min:7', 'max:32'],
            'guarantors.*.email' => ['nullable', 'email', 'max:255'],
            'guarantors.*.address' => ['required', 'string', 'max:500'],
            'guarantors.*.occupation' => ['nullable', 'string', 'max:255'],
            'guarantors.*.relationship' => ['nullable', 'string', 'max:64'],
            'guarantors.*.signature_text' => ['required', 'string', 'max:255'],

            'guarantors.*.documents' => ['required', 'array'],
            'guarantors.*.documents.selfie' => $fileRule,
            'guarantors.*.documents.id_front' => $fileRule,
            'guarantors.*.documents.id_back' => $fileRule,
            'guarantors.*.documents.bank_statement' => $fileRule,

            'guarantors.*.extras' => ['nullable', 'array', 'max:10'],
            'guarantors.*.extras.*.label' => ['required_with:guarantors.*.extras.*.file', 'string', 'max:128'],
            'guarantors.*.extras.*.file' => array_merge(['required_with:guarantors.*.extras.*.label'], $optionalFileRule),
        ];
    }
}
