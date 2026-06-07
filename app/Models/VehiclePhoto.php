<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $vehicle_id
 * @property string $disk
 * @property string $path
 * @property string|null $mime
 * @property int|null $size_bytes
 * @property string|null $alt_text
 * @property int $sort_order
 * @property bool $is_primary
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class VehiclePhoto extends Model
{
    use HasUlid;

    protected $fillable = [
        'vehicle_id',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'alt_text',
        'sort_order',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
