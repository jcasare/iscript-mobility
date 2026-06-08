<?php

namespace App\Models;

use App\Enums\DocumentKind;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuarantorDocument extends Model
{
    use HasUlid;

    protected $fillable = [
        'guarantor_id',
        'kind',
        'description',
        'disk',
        'path',
        'original_filename',
        'mime',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DocumentKind::class,
            'size_bytes' => 'integer',
        ];
    }

    public function guarantor(): BelongsTo
    {
        return $this->belongsTo(Guarantor::class);
    }
}
