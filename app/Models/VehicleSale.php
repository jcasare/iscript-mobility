<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int|null $lead_id
 * @property int $vehicle_id
 * @property int $customer_id
 * @property Carbon $sold_at
 * @property int $sale_price_minor
 * @property string $currency_code
 * @property PaymentMethod|null $payment_method
 */
class VehicleSale extends Model
{
    use HasUlid;

    protected $fillable = [
        'lead_id', 'vehicle_id', 'customer_id', 'sold_at', 'sale_price_minor',
        'currency_code', 'payment_method', 'recorded_by_user_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'payment_method' => PaymentMethod::class,
            'sale_price_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
