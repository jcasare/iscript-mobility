<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Concerns\HasUlid;
use App\Observers\LeadObserver;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string|null $email
 * @property string $phone
 * @property LeadType $lead_type
 * @property LeadStatus $status
 * @property string|null $source
 * @property string|null $region
 * @property string|null $occupation
 * @property int|null $monthly_income_minor
 * @property string|null $monthly_income_currency
 * @property string|null $vehicle_preference
 * @property string|null $vehicle_label
 * @property string|null $notes
 * @property string|null $signature_text
 * @property Carbon|null $signed_at
 * @property int|null $customer_id
 * @property int|null $assigned_to_user_id
 * @property Carbon|null $converted_at
 * @property Carbon|null $rejected_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[ObservedBy([LeadObserver::class])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, HasUlid;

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
        'vehicle_id',
        'customer_id',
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

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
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

    /** @return HasMany<Contract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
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
            if ($this->vehicle) {
                return $this->vehicle->display_name;
            }
            if (empty($this->vehicle_preference)) {
                return null;
            }
            $match = collect((array) config('inventory.vehicles', []))
                ->firstWhere('value', $this->vehicle_preference);

            return $match['label'] ?? $this->vehicle_preference;
        });
    }
}
