<?php

namespace App\Models;

use App\Enums\ContractFrequency;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int|null $lead_id
 * @property int $vehicle_id
 * @property int $customer_id
 * @property int|null $driver_id
 * @property ContractType $type
 * @property int $total_amount_minor
 * @property int $downpayment_minor
 * @property string $currency_code
 * @property ContractFrequency|null $frequency
 * @property int|null $installments
 * @property int|null $installment_amount_minor
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property ContractStatus $status
 * @property int|null $created_by_user_id
 */
class Contract extends Model
{
    use HasUlid;

    protected $fillable = [
        'reference', 'lead_id', 'vehicle_id', 'customer_id', 'driver_id', 'type',
        'total_amount_minor', 'downpayment_minor', 'currency_code',
        'frequency', 'installments', 'installment_amount_minor',
        'start_date', 'end_date', 'status', 'created_by_user_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => ContractType::class,
            'status' => ContractStatus::class,
            'frequency' => ContractFrequency::class,
            'total_amount_minor' => 'integer',
            'downpayment_minor' => 'integer',
            'installment_amount_minor' => 'integer',
            'installments' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return HasMany<PaymentScheduleItem, $this> */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(PaymentScheduleItem::class)->orderBy('position');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function paidToDateMinor(): int
    {
        return (int) $this->payments()->sum('amount_minor');
    }

    public function outstandingMinor(): int
    {
        return max(0, $this->total_amount_minor - $this->paidToDateMinor());
    }
}
