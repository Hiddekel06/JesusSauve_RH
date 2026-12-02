<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Site extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'country_id',
        'address',
        'is_headquarters',
        'logo_path',
        'latitude',
        'longitude',
        'attendance_radius',
        'attendance_max_accuracy',
        'timezone',
        'attendance_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_headquarters' => 'boolean',
            'attendance_enabled' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'attendance_radius' => 'integer',
            'attendance_max_accuracy' => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function attendanceSchedules(): HasMany
    {
        return $this->hasMany(AttendanceSchedule::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Fuseau horaire du site. */
    public function tz(): string
    {
        return $this->timezone ?: config('attendance.default_timezone');
    }

    public function isLocated(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Jeton secret contenu dans le QR code du site (créé au besoin). */
    public function attendanceToken(): string
    {
        if (! $this->attendance_token) {
            $this->regenerateAttendanceToken();
        }

        return $this->attendance_token;
    }

    public function regenerateAttendanceToken(): void
    {
        $this->forceFill(['attendance_token' => Str::random(40)])->save();
    }

    public function scanUrl(): string
    {
        return route('attendance.scan', $this->attendanceToken());
    }
}
