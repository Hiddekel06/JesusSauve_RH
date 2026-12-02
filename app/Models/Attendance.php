<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const OUT_SCANNED = 'scanned';
    public const OUT_FORGOTTEN = 'forgotten';
    public const OUT_CORRECTED = 'corrected';

    protected $fillable = [
        'user_id', 'site_id', 'date', 'attendance_schedule_id',
        'check_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_accuracy', 'check_in_distance',
        'check_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_accuracy', 'check_out_distance',
        'check_out_status', 'late_minutes', 'corrected_by', 'corrected_at', 'correction_note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'corrected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AttendanceSchedule::class, 'attendance_schedule_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('check_out_status');
    }

    public function isOpen(): bool
    {
        return $this->check_out_status === null;
    }

    public function isLate(): bool
    {
        return (int) $this->late_minutes > 0;
    }

    /** Durée de présence en minutes (null si la sortie est inconnue). */
    public function durationMinutes(): ?int
    {
        if (! $this->check_out_at) {
            return null;
        }

        return (int) max(0, $this->check_in_at->diffInMinutes($this->check_out_at));
    }

    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        return sprintf('%dh%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function durationLabel(): string
    {
        return self::formatMinutes($this->durationMinutes());
    }

    /** Heure locale du site. */
    public function localTime(?\Carbon\CarbonInterface $at): string
    {
        return $at ? $at->copy()->timezone($this->site->tz())->format('H:i') : '—';
    }

    public function checkOutLabel(): string
    {
        return config('attendance.checkout_statuses')[$this->check_out_status] ?? 'Présent';
    }
}
