<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FleetCustomer extends Model
{
    use HasUlid;

    protected $fillable = [
        'customer_id', 'lead_id', 'account_manager_name', 'account_manager_phone',
        'fleet_size_estimate', 'status',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
