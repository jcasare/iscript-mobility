<?php

namespace App\Http\Requests;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');
        $id = $target?->getKey();

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', 'string', Rule::in(RolesAndPermissionsSeeder::ROLES)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
