<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Observers\LeadObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([LeadObserver::class])]
class Lead extends Model
{
    /** @use HasFactory<\Database\Factories\LeadFactory> */
    use HasFactory;

    /** In-memory only; consumed by LeadObserver when status changes. */
    public ?string $statusChangeReason = null;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'lead_type',
        'status',
        'source',
        'region',
        'occupation',
        'monthly_income_minor',
        'monthly_income_currency',
        'vehicle_preference',
        'notes',
        'signature_text',
        'signed_at',
        'assigned_to_user_id',
        'converted_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'lead_type' => LeadType::class,
            'status' => LeadStatus::class,
            'monthly_income_minor' => 'integer',
            'signed_at' => 'datetime',
            'converted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(LeadStatusChange::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LeadDocument::class);
    }

    public function guarantors(): HasMany
    {
        return $this->hasMany(Guarantor::class);
    }
}
