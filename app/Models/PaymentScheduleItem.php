<?php

namespace App\Models;

use App\Enums\PaymentItemStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $contract_id
 * @property int $position
 * @property Carbon $due_date
 * @property int $amount_minor
 * @property int $paid_amount_minor
 * @property string $currency_code
 * @property PaymentItemStatus $status
 */
class PaymentScheduleItem extends Model
{
    use HasUlid;

    protected $fillable = [
        'contract_id', 'position', 'due_date', 'amount_minor', 'paid_amount_minor', 'currency_code', 'status',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'status' => PaymentItemStatus::class,
            'amount_minor' => 'integer',
            'paid_amount_minor' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Contract, $this> */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'schedule_item_id');
    }

    public function recomputeStatus(): void
    {
        if ($this->paid_amount_minor >= $this->amount_minor) {
            $this->status = PaymentItemStatus::Paid;
        } elseif ($this->paid_amount_minor > 0) {
            $this->status = PaymentItemStatus::Partial;
        } elseif ($this->due_date->isPast()) {
            $this->status = PaymentItemStatus::Overdue;
        } else {
            $this->status = PaymentItemStatus::Pending;
        }
        $this->save();
    }
}
