<?php

namespace App\Http\Requests;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Enums\VehicleTransmission;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin', 'fleet_ops']);
    }

    public function rules(): array
    {
        return [
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:120'],
            'year_made' => ['required', 'integer', 'between:1990,2050'],
            'trim' => ['nullable', 'string', 'max:80'],
            'vin' => ['nullable', 'string', 'max:32', 'unique:vehicles,vin'],
            'registration_number' => ['nullable', 'string', 'max:32', 'unique:vehicles,registration_number'],
            'color' => ['nullable', 'string', 'max:32'],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'condition' => ['required', Rule::enum(VehicleCondition::class)],
            'body_type' => ['nullable', Rule::enum(VehicleBodyType::class)],
            'fuel_type' => ['nullable', Rule::enum(VehicleFuelType::class)],
            'transmission' => ['nullable', Rule::enum(VehicleTransmission::class)],
            'seats' => ['nullable', 'integer', 'min:1', 'max:50'],
            'price_minor' => ['nullable', 'integer', 'min:0'],
            'work_and_pay_price_minor' => ['nullable', 'integer', 'min:0'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:80'],
        ];
    }
}
