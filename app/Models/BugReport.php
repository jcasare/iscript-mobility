<?php

namespace App\Models;

use App\Enums\BugReportStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BugReport extends Model
{
    use HasUlid;

    protected $fillable = [
        'reporter_id',
        'url',
        'user_agent',
        'description',
        'screenshot_disk',
        'screenshot_path',
        'screenshot_mime',
        'screenshot_size_bytes',
        'status',
        'triage_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => BugReportStatus::class,
            'screenshot_size_bytes' => 'integer',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
