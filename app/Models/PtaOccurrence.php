<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Occurrence d'une activité récurrente qui a été modifiée (statut, bilan ou date). */
class PtaOccurrence extends Model
{
    protected $fillable = ['pta_activity_id', 'date', 'new_date', 'status', 'note'];

    protected function casts(): array
    {
        return ['date' => 'date', 'new_date' => 'date'];
    }

    /**
     * Occurrence existante pour cette date d'origine, ou une nouvelle (non enregistrée).
     * Recherche par whereDate : selon la base, la date peut être stockée avec une heure.
     */
    public static function for(int $activityId, string $date): self
    {
        $date = substr($date, 0, 10);

        return static::where('pta_activity_id', $activityId)->whereDate('date', $date)->first()
            ?? new static(['pta_activity_id' => $activityId, 'date' => $date]);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(PtaActivity::class, 'pta_activity_id');
    }
}
