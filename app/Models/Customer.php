<?php

namespace App\Models;

use App\Enums\CustomerKind;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $ulid
 * @property int|null $lead_id
 * @property CustomerKind $kind
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $region
 * @property array<string,mixed>|null $metadata
 */
class Customer extends Model
{
    use HasUlid;

    protected $fillable = [
        'lead_id', 'kind', 'name', 'email', 'phone', 'address', 'region', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'kind' => CustomerKind::class,
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return HasMany<Driver, $this> */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    /** @return HasMany<Contract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /** @return HasOne<FleetCustomer, $this> */
    public function fleetProfile(): HasOne
    {
        return $this->hasOne(FleetCustomer::class);
    }
}
