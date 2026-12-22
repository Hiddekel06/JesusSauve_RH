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

    public function activity(): BelongsTo
    {
        return $this->belongsTo(PtaActivity::class, 'pta_activity_id');
    }
}
