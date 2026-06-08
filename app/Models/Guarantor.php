<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guarantor extends Model
{
    use HasUlid;

    protected $fillable = [
        'lead_id',
        'position',
        'name',
        'phone',
        'email',
        'address',
        'occupation',
        'relationship',
        'signature_text',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'signed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GuarantorDocument::class);
    }
}
