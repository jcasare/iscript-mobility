<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $fileMimes = implode(',', (array) config('uploads.mimes'));
        $maxKb = (int) config('uploads.max_file_kb', 5120);

        return [
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'url' => ['nullable', 'string', 'max:1024'],
            'screenshot' => ['nullable', 'file', "mimes:{$fileMimes}", "max:{$maxKb}"],
        ];
    }
}
