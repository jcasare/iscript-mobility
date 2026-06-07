<?php

namespace Database\Factories;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Enums\VehicleTransmission;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        $make = $this->faker->randomElement(['Changan', 'Toyota', 'Hyundai', 'Kia', 'Nissan']);
        $model = $this->faker->randomElement(['Eado EV460', 'Corolla', 'Elantra', 'Picanto', 'Sentra']);

        return [
            'slug' => Str::slug("{$make}-{$model}-".$this->faker->unique()->numerify('####')),
            'make' => $make,
            'model' => $model,
            'year_made' => $this->faker->numberBetween(2022, 2026),
            'trim' => null,
            'vin' => strtoupper($this->faker->bothify('?#?#?#?#?#?#?#?#?')),
            'color' => $this->faker->safeColorName(),
            'mileage_km' => $this->faker->numberBetween(0, 50_000),
            'condition' => VehicleCondition::New->value,
            'body_type' => VehicleBodyType::Sedan->value,
            'fuel_type' => VehicleFuelType::Electric->value,
            'transmission' => VehicleTransmission::SingleSpeed->value,
            'seats' => 5,
            'price_minor' => 21_000_000,
            'work_and_pay_price_minor' => 23_600_000,
            'currency_code' => 'GHS',
            'status' => VehicleStatus::Available->value,
            'description' => $this->faker->paragraph(),
            'features' => ['Bluetooth', 'Reverse camera', 'Power windows'],
            'listed_at' => now(),
        ];
    }
}
