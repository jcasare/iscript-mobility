<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreVehiclePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin', 'fleet_ops']);
    }

    public function rules(): array
    {
        $fileMimes = implode(',', (array) config('uploads.mimes'));
        $maxKb = (int) config('uploads.max_file_kb', 5120);

        return [
            'photos' => ['required', 'array', 'min:1', 'max:12'],
            'photos.*' => ['file', "mimes:{$fileMimes}", "max:{$maxKb}"],
            'alt_text' => ['nullable', 'string', 'max:120'],
        ];
    }
}
