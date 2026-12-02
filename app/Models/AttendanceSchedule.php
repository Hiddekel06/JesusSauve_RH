<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSchedule extends Model
{
    protected $fillable = [
        'site_id', 'department_id', 'label', 'weekday',
        'start_time', 'end_time', 'tolerance_minutes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'tolerance_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function weekdayLabel(): string
    {
        return config('attendance.weekdays')[$this->weekday] ?? '?';
    }

    /** Début de l'horaire pour un jour donné, dans le fuseau du site. */
    public function startsOn(CarbonImmutable $day): CarbonImmutable
    {
        return $day->setTimeFromTimeString($this->start_time);
    }

    public function endsOn(CarbonImmutable $day): CarbonImmutable
    {
        $end = $day->setTimeFromTimeString($this->end_time);

        return $end->lessThanOrEqualTo($this->startsOn($day)) ? $end->addDay() : $end;
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).' – '.substr($this->end_time, 0, 5);
    }

    /** Ouvriers attendus pour cet horaire : ceux du département, ou de tous les départements du site. */
    public function expectedWorkersQuery()
    {
        return User::query()->whereHas('departments', function ($q) {
            $this->department_id
                ? $q->where('departments.id', $this->department_id)
                : $q->where('departments.site_id', $this->site_id);
        });
    }
}
