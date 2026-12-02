<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pointage refusé, conservé pour contrôle par les responsables. */
class AttendanceAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'site_id', 'action', 'reason',
        'latitude', 'longitude', 'accuracy', 'distance', 'ip', 'user_agent',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function reasonLabel(): string
    {
        return config('attendance.attempt_reasons')[$this->reason] ?? $this->reason;
    }
}
