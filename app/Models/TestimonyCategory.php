<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestimonyCategory extends Model
{
    public const COLORS = ['emerald', 'indigo', 'amber', 'rose', 'sky', 'violet', 'slate', 'gray'];

    protected $fillable = ['department_id', 'name', 'color', 'position'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function testimonies(): HasMany
    {
        return $this->hasMany(Testimony::class);
    }
}
