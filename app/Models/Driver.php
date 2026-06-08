<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int $customer_id
 * @property int|null $user_id
 * @property int|null $lead_id
 * @property string $full_name
 * @property string|null $license_number
 * @property string $status
 */
class Driver extends Model
{
    use HasUlid;

    protected $fillable = [
        'customer_id', 'user_id', 'lead_id', 'full_name', 'dob', 'license_number',
        'license_expires_at', 'phone', 'emergency_contact_name', 'emergency_contact_phone', 'status',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'license_expires_at' => 'date',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Contract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
