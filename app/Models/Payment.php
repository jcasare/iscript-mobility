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
 * @property int $contract_id
 * @property int|null $schedule_item_id
 * @property Carbon $paid_at
 * @property int $amount_minor
 * @property string $currency_code
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property int|null $recorded_by_user_id
 */
class Payment extends Model
{
    use HasUlid;

    protected $fillable = [
        'contract_id', 'schedule_item_id', 'paid_at', 'amount_minor',
        'currency_code', 'method', 'reference', 'recorded_by_user_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'method' => PaymentMethod::class,
            'amount_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Contract, $this> */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /** @return BelongsTo<PaymentScheduleItem, $this> */
    public function scheduleItem(): BelongsTo
    {
        return $this->belongsTo(PaymentScheduleItem::class, 'schedule_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
