<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Observers\LeadObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /** @var list<string> */
    protected $appends = ['vehicle_label'];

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
        'downpayment_minor',
        'downpayment_currency',
        'emergency_contact_name',
        'emergency_contact_phone',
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
            'downpayment_minor' => 'integer',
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

    /**
     * Resolve the human-friendly inventory label from the stored
     * vehicle_preference value (e.g. "changan_eado_ev460" -> "Changan Eado
     * EV460"). Falls back to the raw value if no match is found so old or
     * freetext leads still render something.
     */
    protected function vehicleLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (empty($this->vehicle_preference)) {
                return null;
            }
            $match = collect((array) config('inventory.vehicles', []))
                ->firstWhere('value', $this->vehicle_preference);

            return $match['label'] ?? $this->vehicle_preference;
        });
    }
}
