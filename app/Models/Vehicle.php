<?php

namespace App\Models;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Enums\VehicleTransmission;
use App\Models\Concerns\HasUlid;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property string $make
 * @property string $model
 * @property int $year_made
 * @property string|null $trim
 * @property string|null $vin
 * @property string|null $registration_number
 * @property string|null $color
 * @property int $mileage_km
 * @property VehicleCondition $condition
 * @property VehicleBodyType|null $body_type
 * @property VehicleFuelType|null $fuel_type
 * @property VehicleTransmission|null $transmission
 * @property int|null $seats
 * @property int|null $price_minor
 * @property int|null $work_and_pay_price_minor
 * @property string $currency_code
 * @property VehicleStatus $status
 * @property string|null $description
 * @property array<int,string>|null $features
 * @property int|null $created_by_user_id
 * @property Carbon|null $listed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read string $display_name
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'slug',
        'make',
        'model',
        'year_made',
        'trim',
        'vin',
        'registration_number',
        'color',
        'mileage_km',
        'condition',
        'body_type',
        'fuel_type',
        'transmission',
        'seats',
        'price_minor',
        'work_and_pay_price_minor',
        'currency_code',
        'status',
        'description',
        'features',
        'created_by_user_id',
        'listed_at',
    ];

    protected function casts(): array
    {
        return [
            'condition' => VehicleCondition::class,
            'body_type' => VehicleBodyType::class,
            'fuel_type' => VehicleFuelType::class,
            'transmission' => VehicleTransmission::class,
            'status' => VehicleStatus::class,
            'features' => 'array',
            'price_minor' => 'integer',
            'work_and_pay_price_minor' => 'integer',
            'mileage_km' => 'integer',
            'seats' => 'integer',
            'year_made' => 'integer',
            'listed_at' => 'datetime',
        ];
    }

    /** @return HasMany<VehiclePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class)->orderBy('sort_order');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->year_made} {$this->make} {$this->model} ".(string) $this->trim));
    }
}
