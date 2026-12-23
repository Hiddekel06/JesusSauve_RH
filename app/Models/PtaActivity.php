<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PtaActivity extends Model
{
    public const STATUSES = ['planned', 'done', 'postponed', 'cancelled'];

    protected $fillable = [
        'title', 'description', 'pta_category_id', 'level', 'site_id', 'department_id',
        'start_date', 'end_date', 'start_time', 'end_time', 'location', 'responsible_id',
        'status', 'status_note', 'auto_validate', 'recurrence', 'recurrence_interval', 'recurrence_days',
        'recurrence_nth', 'recurrence_until', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'recurrence_until' => 'immutable_date',
            'recurrence_days' => 'array',
            'auto_validate' => 'boolean',
            'recurrence_interval' => 'integer',
            'recurrence_nth' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PtaCategory::class, 'pta_category_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(PtaOccurrence::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PtaAttachment::class)->orderBy('id');
    }

    /** Suppression : les fichiers joints partent avec l'activité. */
    protected static function booted(): void
    {
        static::deleting(fn (PtaActivity $activity) => $activity->attachments->each->delete());
    }

    public function isRecurring(): bool
    {
        return $this->recurrence !== null;
    }

    public function isAllDay(): bool
    {
        return $this->start_time === null;
    }

    /** Durée en jours (0 = activité sur une seule journée). */
    public function spanDays(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date);
    }

    public function levelLabel(): string
    {
        return match ($this->level) {
            'site' => $this->site?->name ?? 'Site',
            'department' => $this->department ? $this->department->name.($this->department->site ? ' · '.$this->department->site->name : '') : 'Département',
            default => "Toute l'église",
        };
    }

    /** Description lisible de la récurrence, ex. « Chaque semaine le dimanche ». */
    public function recurrenceLabel(): ?string
    {
        if (! $this->isRecurring()) {
            return null;
        }
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $n = max(1, $this->recurrence_interval);

        $label = match ($this->recurrence) {
            'weekly' => ($n > 1 ? "Toutes les {$n} semaines" : 'Chaque semaine').' le '
                .collect($this->recurrence_days ?: [$this->start_date->dayOfWeek])->sort()->map(fn ($d) => $days[$d])->join(', ', ' et '),
            'monthly_day' => ($n > 1 ? "Tous les {$n} mois" : 'Chaque mois').' le '.$this->start_date->day,
            'monthly_nth' => ($n > 1 ? "Tous les {$n} mois" : 'Chaque mois').' le '
                .($this->recurrence_nth === -1 ? 'dernier' : ($this->recurrence_nth === 1 ? '1er' : $this->recurrence_nth.'e'))
                .' '.$days[$this->start_date->dayOfWeek],
            'yearly' => 'Chaque année le '.$this->start_date->locale('fr')->isoFormat('D MMMM'),
            default => null,
        };

        return $label && $this->recurrence_until
            ? $label." jusqu'au ".$this->recurrence_until->locale('fr')->isoFormat('D MMMM YYYY')
            : $label;
    }
}
